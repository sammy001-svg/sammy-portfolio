<?php
/** Documents shared by link. Files keep their own bytes, get a random name without an ending, and only leave through PHP. */
const SHARED = ROOT . '/storage/shared/';
const FILE_TYPES = [ // look => [icon, label, endings]
    'pdf' => ['file-text', 'PDF', 'pdf'], 'doc' => ['file-text', 'Document', 'doc docx odt rtf pages'], 'xls' => ['file-spreadsheet', 'Spreadsheet', 'xls xlsx ods numbers csv tsv'], 'ppt' => ['presentation', 'Presentation', 'ppt pptx odp key'],
    'img' => ['file-image', 'Image', 'jpg jpeg png gif webp svg bmp tif tiff heic psd ai eps'], 'vid' => ['film', 'Video', 'mp4 webm mov avi mkv m4v'], 'aud' => ['headphones', 'Audio', 'mp3 m4a wav ogg aac'], 'zip' => ['file-archive', 'Archive', 'zip rar 7z tar gz'], 'txt' => ['file-text', 'Text', 'txt md log json xml'],
];

function file_ext(string $name): string { return strtolower(pathinfo($name, PATHINFO_EXTENSION)); }
/** @return array{0:string,1:string,2:string} look, icon, label */
function file_look(string $name): array
{
    $x = file_ext($name);
    foreach (FILE_TYPES as $k => [$i, $l, $all]) if ($x !== '' && in_array($x, explode(' ', $all), true)) return [$k, $i, $l];
    return ['any', 'file', 'File'];
}
/** ending => [look, icon], for the upload list in the browser */
function file_types(): array { $r = []; foreach (FILE_TYPES as $k => [$i, , $all]) foreach (explode(' ', $all) as $x) $r[$x] = [$k, $i]; return $r; }
function file_size_text(float $b): string
{
    foreach (['bytes', 'KB', 'MB', 'GB'] as $i => $u) { if ($b < 1000 || $u === 'GB') return round($b, $i > 1 && $b < 10 ? 1 : 0) . " $u"; $b /= 1024; }
    return '';
}

/** How a file can be shown on the page, judged by its content and not only its name. Anything else is download only. */
function preview_kind(string $path, string $name): array
{
    $mime = (string) @(new finfo(FILEINFO_MIME_TYPE))->file($path); $x = file_ext($name);
    if ($mime === 'application/pdf') return ['pdf', $mime];
    if (in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true) && @getimagesize($path)) return ['image', $mime];
    if (in_array($mime, ['video/mp4', 'video/webm'], true)) return ['video', $mime];
    if (in_array($mime, ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/wav', 'audio/x-wav', 'audio/ogg'], true)) return ['audio', $mime];
    if (str_starts_with($mime, 'text/') || $mime === 'application/csv') { if (in_array($x, ['csv', 'tsv'], true)) return ['table', $mime]; if (in_array($x, ['txt', 'md', 'log'], true)) return ['text', $mime]; }
    return ['', 'application/octet-stream'];
}

function clean_name(string $n): string
{
    $n = trim(preg_replace('/[\x00-\x1F\x7F<>:"\/\\\\|?*\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', mb_scrub($n)), " .");
    if (mb_strlen($n) > 180) { $x = file_ext($n); $n = mb_substr($n, 0, 170) . ($x !== '' ? '.' . mb_substr($x, 0, 9) : ''); }
    return $n !== '' ? $n : 'file';
}

function doc_files(int $id): array { return rows('SELECT * FROM {doc_files} WHERE doc_id=? ORDER BY id', [$id]); }

/** One piece of an upload. Big files arrive in many small pieces, so the hosting limit does not matter. */
function take_chunk(): void
{
    session_write_close(); // a long upload must not hold up the rest of the office
    header('Content-Type: application/json');
    $no = function (string $m): never { http_response_code(422); exit(json_encode(['problem' => $m])); };
    if (!is_dir(SHARED) && !@mkdir(SHARED, 0755, true)) $no('The folder storage/shared could not be created. Check folder permissions.');
    $up = is_string($_POST['up'] ?? null) ? $_POST['up'] : ''; $at = (int) ($_POST['at'] ?? 0); $size = (float) ($_POST['size'] ?? 0);
    if ($up === '') {
        foreach (glob(SHARED . 'tmp-*') ?: [] as $f) if (filemtime($f) < time() - 86400) @unlink($f); // uploads that were never saved
        if ($size > 1073741824) $no('Files can be up to 1 GB.');
        $free = @disk_free_space(SHARED); if ($free !== false && $free < $size + 52428800) $no('There is not enough space left on the server.');
        $up = bin2hex(random_bytes(16)); touch(SHARED . "tmp-$up");
    }
    if (!preg_match('/^[a-f0-9]{32}$/', $up) || !is_file($p = SHARED . "tmp-$up")) $no('The upload was interrupted. Remove the file and add it again.');
    if (!has_file('part')) { if ($size == 0) exit(json_encode(['up' => $up])); $no('A piece of the file did not arrive.'); }
    if ($_FILES['part']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['part']['tmp_name'])) $no('A piece of the file did not arrive. Try again.');
    clearstatcache(); $have = filesize($p);
    if ($have === $at + $_FILES['part']['size']) exit(json_encode(['up' => $up])); // the same piece sent twice
    if ($have !== $at || $have > 1073741824) $no('The upload was interrupted. Remove the file and add it again.');
    $in = fopen($_FILES['part']['tmp_name'], 'rb'); $out = fopen($p, 'ab');
    $n = $in && $out ? stream_copy_to_stream($in, $out) : false;
    if ($out) fclose($out);
    if ($n !== $_FILES['part']['size']) $no('The file could not be stored. The server may be out of space.');
    exit(json_encode(['up' => $up]));
}

/** Finished uploads named in the form: [code, file name, size]. */
function pending_files(): array
{
    $r = [];
    foreach (is_array($_POST['up'] ?? null) ? $_POST['up'] : [] as $i => $u) if (is_string($u) && preg_match('/^[a-f0-9]{32}$/', $u) && is_file(SHARED . "tmp-$u")) $r[$u] = [$u, clean_name(is_string($_POST['upn'][$i] ?? null) ? $_POST['upn'][$i] : ''), filesize(SHARED . "tmp-$u")];
    return array_values($r);
}
function attach_files(int $id): void
{
    foreach (is_array($_POST['drop_file'] ?? null) ? $_POST['drop_file'] : [] as $f) if ($r = row('SELECT * FROM {doc_files} WHERE id=? AND doc_id=?', [(int) $f, $id])) { q('DELETE FROM {doc_files} WHERE id=?', [$r['id']]); @unlink(SHARED . $r['path']); }
    foreach (pending_files() as [$u, $n, $s]) {
        if (!rename(SHARED . "tmp-$u", SHARED . $u)) { flash("$n could not be stored.", 'bad'); continue; }
        [$k, $m] = preview_kind(SHARED . $u, $n);
        insert('doc_files', ['doc_id' => $id, 'name' => $n, 'path' => $u, 'size' => $s, 'kind' => $k, 'mime' => $m]);
    }
}
function delete_files(int $id): void { foreach (doc_files($id) as $f) @unlink(SHARED . $f['path']); }
function new_token(): string { return bin2hex(random_bytes(14)); }

/** Is the link working today? */
function doc_open(array $d): bool { return $d['live'] && (!$d['expires_on'] || $d['expires_on'] >= date('Y-m-d')); }

function disposition(string $how, string $name): string
{
    return "Content-Disposition: $how; filename=\"" . preg_replace('/[^\x20-\x7E]|["\\\\%]/', '_', $name) . "\"; filename*=UTF-8''" . rawurlencode($name);
}

/** Send a file, or the part of it that a video player or a resumed download asks for. */
function send_file(array $f, bool $download): never
{
    $p = SHARED . $f['path'];
    if (!preg_match('/^[a-f0-9]{32}$/', $f['path']) || !is_file($p)) { http_response_code(404); exit('This file is not available.'); }
    $size = filesize($p); $from = 0; $to = $size - 1;
    if ($size && preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $r) && $r[1] . $r[2] !== '') {
        if ($r[1] === '') $from = max(0, $size - (int) $r[2]); else { $from = (int) $r[1]; if ($r[2] !== '') $to = min($to, (int) $r[2]); }
        if ($from > $to) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206); header("Content-Range: bytes $from-$to/$size");
    }
    header('Content-Type: ' . ($download || $f['kind'] === '' ? 'application/octet-stream' : $f['mime']));
    header(disposition($download || $f['kind'] === '' ? 'attachment' : 'inline', $f['name']));
    header('Accept-Ranges: bytes'); header('Content-Length: ' . ($to - $from + 1)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store'); header('X-Robots-Tag: noindex, nofollow');
    header($f['kind'] === 'pdf' ? "Content-Security-Policy: frame-ancestors 'self'" : "Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'");
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') exit;
    while (ob_get_level()) ob_end_clean();
    @set_time_limit(0); ignore_user_abort(false);
    $h = fopen($p, 'rb'); fseek($h, $from); $left = $to - $from + 1;
    while ($left > 0 && !feof($h) && !connection_aborted()) { $b = fread($h, (int) min(262144, $left)); if ($b === false || $b === '') break; echo $b; flush(); $left -= strlen($b); }
    exit;
}

/** All files as one zip, written straight to the visitor without a temporary copy. */
function send_zip(array $files, string $name): never
{
    $list = []; $len = 22; $seen = [];
    foreach ($files as $f) {
        $p = SHARED . $f['path']; if (!is_file($p)) continue;
        $n = $f['name']; $x = file_ext($n); $stem = $x === '' ? $n : mb_substr($n, 0, -mb_strlen($x) - 1);
        for ($i = 2; isset($seen[mb_strtolower($n)]); $i++) $n = "$stem ($i)" . ($x === '' ? '' : ".$x");
        $seen[mb_strtolower($n)] = 1; $s = filesize($p); $list[] = [$p, $n, $s, hexdec(hash_file('crc32b', $p)), strtotime($f['created_at'])]; $len += 76 + 2 * strlen($n) + $s;
    }
    while (ob_get_level()) ob_end_clean();
    @set_time_limit(0);
    header('Content-Type: application/zip'); header(disposition('attachment', clean_name($name) . '.zip')); header("Content-Length: $len"); header('Cache-Control: private, no-store'); header('X-Robots-Tag: noindex, nofollow');
    $at = 0; $dir = '';
    foreach ($list as [$p, $n, $s, $crc, $t]) {
        $d = getdate($t); $core = pack('vvvvVVVvv', 0x0800, 0, $d['hours'] << 11 | $d['minutes'] << 5 | $d['seconds'] >> 1, max(0, $d['year'] - 1980) << 9 | $d['mon'] << 5 | $d['mday'], $crc, $s, $s, strlen($n), 0);
        echo pack('Vv', 0x04034b50, 20) . $core . $n; readfile($p); flush();
        $dir .= pack('Vvv', 0x02014b50, 20, 20) . $core . pack('vvvVV', 0, 0, 0, 0, $at) . $n; $at += 30 + strlen($n) + $s;
    }
    echo $dir . pack('VvvvvVVv', 0x06054b50, 0, 0, count($list), count($list), strlen($dir), $at, 0);
    exit;
}

function utf8(string $s): string { $s = preg_replace('/^\xEF\xBB\xBF/', '', $s); return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252'); }

/** The start of a text file or a CSV, as HTML. */
function preview_html(array $f): string
{
    $p = SHARED . $f['path'];
    if ($f['kind'] === 'text') { $t = (string) file_get_contents($p, false, null, 0, 200000); return '<pre class="doc-text">' . e(utf8($t)) . ($f['size'] > 200000 ? "\n…" : '') . '</pre>'; }
    $h = @fopen($p, 'rb'); if (!$h) return '';
    $line = (string) fgets($h); rewind($h);
    $sep = ','; foreach ([',', ';', "\t"] as $c) if (substr_count($line, $c) > substr_count($line, $sep)) $sep = $c;
    $isNum = fn($v) => (bool) preg_match('/^-?[\d,. ]*\d%?$/', trim((string) $v));
    fgetcsv($h, 0, $sep, '"', ''); $first = fgetcsv($h, 0, $sep, '"', '') ?: []; rewind($h); // number columns get their heading on the right too
    $o = '<div class="doc-table"><table>'; $n = 0; $cut = false;
    while (($r = fgetcsv($h, 0, $sep, '"', '')) !== false) {
        if ($n >= 500) { $cut = true; break; }
        if ($r === [null]) continue;
        $c = $n ? 'td' : 'th'; $o .= $n === 0 ? '<thead><tr>' : ($n === 1 ? '<tbody><tr>' : '<tr>');
        foreach (array_slice($r, 0, 60) as $i => $v) { $v = utf8((string) $v); $o .= "<$c" . ($isNum($n ? $v : ($first[$i] ?? '')) ? ' class="num"' : '') . '>' . e(mb_strimwidth($v, 0, 300, '…')) . "</$c>"; }
        $o .= $n === 0 ? '</tr></thead>' : '</tr>'; $n++;
    }
    fclose($h);
    return $o . ($n > 1 ? '</tbody>' : '') . '</table></div>' . ($cut ? '<p class="doc-cut">Showing the first 500 rows. Download the file to see the rest.</p>' : '');
}
