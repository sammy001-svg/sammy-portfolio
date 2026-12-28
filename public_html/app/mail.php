<?php
/** How emails look. Tables and inline styles, because that is what mail apps understand. */

/** My photo, or the logo, small enough to travel inside the email. @return array{0:string,1:string} type and bytes */
function mail_logo(): array
{
    static $l = null;
    if ($l) return $l;
    $f = setting('photo') !== '' ? ROOT . '/uploads/' . basename(setting('photo')) : '';
    if ($f && ($im = @imagecreatefromstring((string) @file_get_contents($f)))) {
        $w = min(imagesx($im), imagesy($im)); $o = imagecreatetruecolor(112, 112);
        imagecopyresampled($o, $im, 0, 0, intdiv(imagesx($im) - $w, 2), intdiv(imagesy($im) - $w, 4), 112, 112, $w, $w);
        ob_start(); imagejpeg($o, null, 86);
        return $l = ['image/jpeg', (string) ob_get_clean()];
    }
    return $l = ['image/png', (string) file_get_contents(ROOT . '/assets/icons/site-180.png')];
}

/** @param array $x what notice() keeps beside a message: k, rows, quote, button, stop */
function mail_html(string $subject, string $body, array $x, string $logo): string
{
    $d = notices()[$x['k'] ?? ''] ?? ['c' => ['#c01f55', '#7a1fa8'], 'title' => $x['kicker'] ?? '', 'why' => '', 'for' => 'them'];
    [$a, $b] = $d['c']; $font = "font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $me = setting('name'); $role = implode(', ', array_filter([lines(setting('roles'))[0] ?? '', setting('company')])); $site = base_url(); $them = $d['for'] !== 'me';
    $text = strtr(rich($body), ['<p>' => '<p style="margin:0 0 16px">', '<h3>' => "<h2 style=\"margin:24px 0 8px;font-size:17px;line-height:1.35;color:#151824;$font\">", '</h3>' => '</h2>', '<ul>' => '<ul style="margin:0 0 16px;padding-left:20px">', '<li>' => '<li style="margin:0 0 6px">', '<a ' => "<a style=\"color:$a\" ", '<strong>' => '<strong style="color:#151824">']);
    $rows = '';
    foreach ($x['rows'] ?? [] as $k => $v) $rows .= "<tr><td style=\"padding:11px 16px;border-top:1px solid #e3e6ee;color:#5a6178;font-size:14px;width:38%;vertical-align:top;$font\">" . e($k) . "</td><td style=\"padding:11px 16px;border-top:1px solid #e3e6ee;color:#151824;font-size:15px;font-weight:600;vertical-align:top;word-break:break-word;$font\">" . e($v) . '</td></tr>';
    if ($rows) $rows = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 22px;background:#f6f7fb;border:1px solid #e3e6ee;border-top:0;border-radius:12px;border-collapse:separate;overflow:hidden">' . $rows . '</table>';
    $quote = ($x['quote'] ?? '') !== '' ? "<table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:0 0 22px\"><tr><td style=\"padding:16px 18px;background:#f6f7fb;border-radius:12px;font-size:15px;line-height:1.65;color:#3a4157;word-break:break-word;$font\">" . nl2br(e($x['quote'])) . '</td></tr></table>' : '';
    $go = !empty($x['button'][1]) ? "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:4px 0 10px\"><tr><td bgcolor=\"$a\" style=\"border-radius:10px;background:$a\"><a href=\"" . e($x['button'][1]) . "\" style=\"display:inline-block;padding:14px 26px;font-size:16px;font-weight:600;line-height:1.2;color:#ffffff;text-decoration:none;$font\">" . e($x['button'][0]) . '</a></td></tr></table>' : '';
    $tel = '';
    if ($them) foreach ([1, 2] as $i) if (($p = setting("phone$i")) !== '') $tel .= ($tel ? ' &nbsp; ' : '') . '<a href="' . e(wa($p)) . '" style="color:#3a4157;text-decoration:none;white-space:nowrap">' . e($p) . '</a>';
    $foot = $them ? '<strong style="color:#151824">' . e($me) . '</strong>' . (setting('company') !== '' ? '<br>' . e(setting('company')) : '') . ($tel ? "<br>WhatsApp: $tel" : '') . '<br><a href="' . e($site) . '/" style="color:#3a4157">' . e(preg_replace('~^https?://~', '', $site)) . '</a>'
        : 'Sent by your private office. <a href="' . e(office_link('?p=notices')) . '" style="color:#3a4157">Choose what you receive</a>';
    $why = $them && $d['why'] !== '' ? '<p style="margin:14px 0 0">' . e('You received this because: ' . lcfirst($d['why'])) . '</p>' : '';
    if (!empty($x['stop'])) $why = '<p style="margin:14px 0 0">You asked for my updates. <a href="' . e($x['stop']) . '" style="color:#3a4157">Stop these emails</a></p>';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . e($subject) . '</title><style>@media(max-width:480px){.px{padding-left:20px!important;padding-right:20px!important}.h1{font-size:22px!important}}</style></head>'
        . '<body style="margin:0;padding:0;background:#e9ebf2"><div style="display:none;max-height:0;overflow:hidden;opacity:0">' . e(snippet($body, 110)) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#e9ebf2"><tr><td align="center" style="padding:28px 12px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden">'
        . "<tr><td class=\"px\" bgcolor=\"#15161d\" style=\"padding:20px 32px;background:#15161d\"><table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\"><tr><td style=\"padding-right:14px\"><img src=\"$logo\" width=\"50\" height=\"50\" alt=\"\" style=\"display:block;border-radius:12px\"></td><td style=\"$font\"><div style=\"font-size:17px;font-weight:700;line-height:1.35;color:#ffffff\">" . e($me) . '</div>' . ($role ? '<div style="font-size:14px;line-height:1.4;color:#c3c7d4">' . e($role) . '</div>' : '') . '</td></tr></table></td></tr>'
        . "<tr><td class=\"px\" bgcolor=\"$a\" style=\"padding:30px 32px 32px;background:$a;background:linear-gradient(120deg,$a,$b)\">" . ($d['title'] !== '' ? "<div style=\"margin:0 0 8px;font-size:14px;font-weight:600;color:#ffffff;$font\">" . e($d['title']) . '</div>' : '') . "<h1 class=\"h1\" style=\"margin:0;font-size:26px;line-height:1.25;font-weight:700;color:#ffffff;word-break:break-word;$font\">" . e($subject) . '</h1></td></tr>'
        . "<tr><td class=\"px\" style=\"padding:30px 32px 26px;font-size:16px;line-height:1.65;color:#3a4157;word-break:break-word;$font\">$text$rows$quote$go</td></tr>"
        . "<tr><td class=\"px\" bgcolor=\"#f6f7fb\" style=\"padding:22px 32px 26px;background:#f6f7fb;border-top:1px solid #e3e6ee;font-size:14px;line-height:1.65;color:#5a6178;$font\">$foot$why</td></tr></table></td></tr></table></body></html>";
}

/** The same email for people who read plain text. */
function mail_plain(string $body, array $x): string
{
    $t = trim(preg_replace(['/\*\*(.+?)\*\*/s', '/^## /m', '~\[([^\]\n]+)\]\((https?://[^\s)]+)\)~'], ['$1', '', '$1: $2'], $body)) . "\n";
    if (!empty($x['rows'])) { $t .= "\n"; foreach ($x['rows'] as $k => $v) $t .= "$k: $v\n"; }
    if (($x['quote'] ?? '') !== '') $t .= "\n{$x['quote']}\n";
    if (!empty($x['button'][1])) $t .= "\n{$x['button'][0]}: {$x['button'][1]}\n";
    $t .= "\n" . setting('name') . (setting('company') ? "\n" . setting('company') : '') . "\n";
    return $t . (!empty($x['stop']) ? "\nStop these emails: {$x['stop']}\n" : '');
}
