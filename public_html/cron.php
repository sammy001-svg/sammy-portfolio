<?php
// Sends reminders by email and SMS. Run by cPanel > Cron Jobs every 5 minutes.
declare(strict_types=1);
chdir(__DIR__);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/modules.php';
require __DIR__ . '/app/schema.php';
require __DIR__ . '/app/data.php';
require __DIR__ . '/app/due.php';
require __DIR__ . '/app/report.php';
boot();
if (PHP_SAPI !== 'cli' && !hash_equals((string) config('cron_key'), is_string($_GET['key'] ?? null) ? $_GET['key'] : '')) { http_response_code(404); exit('Not found.'); }
upgrade();
set_setting('cron_last', date('Y-m-d H:i:s'));
watch_units();
$n = run_reminders();
sms_reports();
q("DELETE FROM {subscribers} WHERE email_on=0 AND sms_on=0 AND ip<>'' AND created_at<?", [date('Y-m-d H:i:s', strtotime('-7 day'))]); // never confirmed, or stopped
q('DELETE FROM {seen} WHERE day<?', [date('Y-m-d', strtotime('-1 day'))]);
q('DELETE FROM {outbox} WHERE created_at<?', [date('Y-m-d H:i:s', strtotime('-1 year'))]);
echo "$n message(s) sent.\n";
