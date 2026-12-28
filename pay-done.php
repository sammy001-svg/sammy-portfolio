<?php
/** Safaricom reports each payment here. The address holds a secret, so nobody else can. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
header('Content-Type: application/json'); header('X-Robots-Tag: noindex');
if (!is_string($_GET['k'] ?? null) || !hash_equals(pay_hook(), $_GET['k'])) { http_response_code(404); exit('{}'); }
$c = json_decode((string) file_get_contents('php://input', false, null, 0, 20000), true)['Body']['stkCallback'] ?? null;
if (is_array($c) && is_string($c['CheckoutRequestID'] ?? null) && $c['CheckoutRequestID'] !== '' && is_scalar($c['ResultCode'] ?? null)) {
    $m = [];
    foreach (is_array($c['CallbackMetadata']['Item'] ?? null) ? $c['CallbackMetadata']['Item'] : [] as $i) if (is_scalar($i['Value'] ?? null)) $m[(string) ($i['Name'] ?? '')] = (string) $i['Value'];
    // the message can arrive a moment before the payment's code has been saved
    for ($i = 0; $i < 4 && !($g = row('SELECT * FROM {gifts} WHERE checkout_id=?', [$c['CheckoutRequestID']])); $i++) usleep(500000);
    if ($g) settle_gift($g, (string) $c['ResultCode'], (string) ($c['ResultDesc'] ?? ''), $m['MpesaReceiptNumber'] ?? '', isset($m['Amount']) ? (float) $m['Amount'] : null);
}
echo '{"ResultCode":0,"ResultDesc":"Accepted"}';
