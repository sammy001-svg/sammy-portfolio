<?php
/** Marketplace, requests from visitors, and payments by M-Pesa or bank. */

const PROPOSAL_TYPES = ['Website', 'Software or app', 'Design and branding', 'Business partnership', 'Community or charity', 'Training', 'Other'];

/** "KES 1,500", "From KES 1,500" or an invitation to ask. */
function price_text(array $x): string
{
    if ((float) ($x['price'] ?? 0) <= 0) return 'Ask for a price';
    return (!empty($x['price_from']) ? 'From ' : '') . money($x['price'], $x['currency']);
}
/** Every picture of an item, the main one first. */
function item_pics(array $x): array { return array_values(array_unique(array_filter([$x['image'] ?? '', ...lines($x['gallery'] ?? '')]))); }

// ---------- Payments ----------

function mpesa_ready(): bool { return setting('pay_short') !== '' && setting('pay_key') !== '' && unseal(setting('pay_secret')) !== '' && unseal(setting('pay_pass')) !== ''; }
function bank_ready(): bool { return setting('bank_name') !== '' && setting('bank_account') !== ''; }
function pay_hook(): string { return substr(hash_hmac('sha256', 'payment-callback', (string) config('cron_key')), 0, 40); }

/** Ask Safaricom's Daraja service. @return array{http:int,body:array,error:string} */
function daraja(string $path, ?array $json, string $auth): array
{
    $base = config('pay_url') ?? (setting('pay_env') === 'sandbox' ? 'https://sandbox.safaricom.co.ke' : 'https://api.safaricom.co.ke');
    $c = curl_init(rtrim((string) $base, '/') . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => ['Content-Type: application/json', "Authorization: $auth"]]);
    if ($json !== null) curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($json, JSON_UNESCAPED_SLASHES)]);
    $b = curl_exec($c);
    $r = ['http' => (int) curl_getinfo($c, CURLINFO_HTTP_CODE), 'body' => is_string($b) && is_array($j = json_decode($b, true)) ? $j : [], 'error' => $b === false ? curl_error($c) : ''];
    if ($r['error'] || $r['http'] >= 400) error_log("M-Pesa $path: HTTP {$r['http']} {$r['error']} " . ($r['body']['errorMessage'] ?? ''));
    return $r;
}
/** Sign in to Daraja. The pass lasts an hour and is kept, sealed, until then. */
function daraja_token(bool $fresh = false): string
{
    [$till, $t] = array_pad(explode('|', unseal(setting('pay_token')), 2), 2, '');
    if (!$fresh && $t !== '' && (int) $till > time()) return $t;
    $r = daraja('/oauth/v1/generate?grant_type=client_credentials', null, 'Basic ' . base64_encode(setting('pay_key') . ':' . unseal(setting('pay_secret'))));
    $t = is_string($r['body']['access_token'] ?? null) ? $r['body']['access_token'] : '';
    set_setting('pay_token', $t === '' ? '' : seal((time() + max(60, (int) ($r['body']['expires_in'] ?? 3599) - 120)) . "|$t"));
    return $t;
}
function daraja_sign(): array
{
    $at = (new DateTimeImmutable('now', new DateTimeZone('Africa/Nairobi')))->format('YmdHis');
    return ['BusinessShortCode' => setting('pay_short'), 'Password' => base64_encode(setting('pay_short') . unseal(setting('pay_pass')) . $at), 'Timestamp' => $at];
}
/** Puts the PIN request on the phone. @return array{0:string,1:string} checkout code, or '' and the problem */
function stk_push(string $phone, int $amount, string $ref): array
{
    $t = daraja_token();
    if ($t === '') return ['', 'M-Pesa is not available right now. Please try again later.'];
    $till = setting('pay_kind') === 'till';
    $r = daraja('/mpesa/stkpush/v1/processrequest', daraja_sign() + ['TransactionType' => $till ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline', 'Amount' => $amount, 'PartyA' => $phone, 'PartyB' => $till ? (setting('pay_till') ?: setting('pay_short')) : setting('pay_short'),
        'PhoneNumber' => $phone, 'CallBackURL' => base_url() . '/pay-done.php?k=' . pay_hook(), 'AccountReference' => substr($ref, 0, 12), 'TransactionDesc' => 'Soda'], "Bearer $t");
    if (($r['body']['ResponseCode'] ?? '') === '0' && !empty($r['body']['CheckoutRequestID'])) return [(string) $r['body']['CheckoutRequestID'], ''];
    if ($r['http'] === 401 || $r['http'] === 404) set_setting('pay_token', '');
    return ['', $r['http'] === 0 ? 'M-Pesa did not answer. If a request appears on your phone you can still pay it.' : 'M-Pesa could not start the payment. Check the number and try again.'];
}
/** Ask what happened to a payment, in case Safaricom's message did not arrive. */
function stk_check(array $g): void
{
    if (($t = daraja_token()) === '') return;
    $r = daraja('/mpesa/stkpushquery/v1/query', daraja_sign() + ['CheckoutRequestID' => $g['checkout_id']], "Bearer $t")['body'];
    $code = (string) ($r['ResultCode'] ?? '');
    if ($code !== '' && $code !== '4999' && ($r['ResponseCode'] ?? '') === '0') settle_gift($g, $code, (string) ($r['ResultDesc'] ?? '')); // 4999: the person has not typed their PIN yet
}
/** Records the answer once. Paid stays paid. */
function settle_gift(array $g, string $code, string $why, string $receipt = '', ?float $paid = null): void
{
    if ($code === '0') {
        $set = 'status=\'paid\', problem=\'\'' . ($receipt !== '' ? ', reference=?' : '') . ($paid !== null && $paid > 0 ? ', amount=?' : '');
        $n = q("UPDATE {gifts} SET $set WHERE id=? AND status<>'paid'", [...($receipt !== '' ? [mb_substr($receipt, 0, 60)] : []), ...($paid !== null && $paid > 0 ? [$paid] : []), $g['id']])->rowCount();
        if (!$n && $receipt !== '') q("UPDATE {gifts} SET reference=? WHERE id=? AND reference=''", [mb_substr($receipt, 0, 60), $g['id']]);
        if ($n && ($g = row('SELECT * FROM {gifts} WHERE id=?', [$g['id']]))) { soda_told($g); status_notice('gifts', $g, 'paid'); send_soon(); }
        return;
    }
    $say = ['1032' => 'The request was cancelled on the phone.', '1037' => 'The phone did not answer in time.', '1' => 'There was not enough money in the M-Pesa account.', '2001' => 'The PIN was not right.', '1025' => 'M-Pesa could not reach the phone.', '1019' => 'The request ran out of time.'][$code] ?? 'The payment was not completed.';
    q("UPDATE {gifts} SET status='failed', problem=? WHERE id=? AND status='pending'", [$say, $g['id']]);
}

/** Tell me that a soda arrived, or is on its way to my bank. */
function soda_told(array $g): void
{
    $bank = $g['method'] === 'bank'; $sum = money($g['amount'], $g['currency']);
    notice('soda_new', ['person' => $g['name'] ?: 'Someone', 'amount' => $sum, 'method' => $bank ? 'bank transfer' : 'M-Pesa', 'check' => $bank ? 'Check that it reached your bank account.' : ''], "gifts:{$g['id']}", null,
        ['rows' => ['Amount' => $sum, 'Reference' => $g['reference'], 'Phone' => $g['phone']], 'quote' => $g['message'], 'button' => ['See it in my office', office_link("?p=gifts&a=view&id={$g['id']}")]]);
}

// ---------- Pieces of the public pages ----------

/** The main picture of an item, or a drawing that suits it. */
function item_pic(array $x, string $kind, bool $lazy = false): string
{
    if (!empty($x['image'])) return '<img src="uploads/' . e($x['image']) . '" alt=""' . ($lazy ? ' loading="lazy"' : '') . '>';
    return art($kind === 'service' ? $x['icon'] : ($kind === 'project' ? $x['category'] : 'megaphone'));
}
/** One card in a catalogue. */
function ware(string $kind, array $x, bool $hide = false): string
{
    $u = page_link($kind, $x['slug']); $cat = ($x['category'] ?? '') ?: 'Other'; $n = count(item_pics($x)); $sell = $kind !== 'project';
    return '<article class="ware" data-cat="' . e(slugify($cat)) . '" data-text="' . e(mb_strtolower("{$x['title']} $cat {$x['summary']}" . (lang() === 'en' ? '' : ' ' . tt($x['title']) . ' ' . tt($cat) . ' ' . tt($x['summary'])))) . '"' . ($hide ? ' hidden' : '') . '><a class="shot" href="' . e($u) . '" tabindex="-1" aria-hidden="true">' . item_pic($x, $kind, true) . ($n > 1 ? '<span class="tagx">' . icon('images') . $n . '</span>' : '') . '</a>'
        . '<div><p class="cat">' . e($cat) . '</p><h3><a href="' . e($u) . '">' . e($x['title']) . '</a></h3><p class="sum">' . e(snippet(tt($x['summary']) ?: own_lines($x['body']), 135)) . '</p>'
        . ($sell ? '<p class="cost">' . e(price_text($x)) . (!empty($x['price_note']) && (float) $x['price'] > 0 ? '<small>' . e($x['price_note']) . '</small>' : '') . '</p>' : '')
        . '<p class="does"><a class="btn" href="' . e($u) . '" aria-label="Read more about ' . e($x['title']) . '">Read more</a>' . ($sell ? '<a class="btn fill" href="' . e($u) . '#quote" data-open="quote" data-item="' . e($x['slug']) . '" data-title="' . e($x['title']) . '" data-price="' . e(price_text($x)) . '" aria-label="Get a quote for ' . e($x['title']) . '">Get a quote</a>' : '') . '</p></div></article>';
}
