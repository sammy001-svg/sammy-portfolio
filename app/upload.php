<?php
/**
 * Store an uploaded file under a random name. Images are re-encoded, which strips
 * location data from phone photos and anything hidden in the file.
 * Returns the stored file name, or throws RuntimeException with a message for the user.
 */
function store_upload(array $f, bool $private, bool $allowPdf = false): string
{
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'That file is larger than the server allows (' . ini_get('upload_max_filesize') . ').' : 'The upload did not finish. Try again.');
    }
    if (!is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Invalid upload.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $dir = ROOT . ($private ? '/storage/private/' : '/uploads/');
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(16));
    if ($mime === 'application/pdf' && $allowPdf) {
        if (!move_uploaded_file($f['tmp_name'], $dir . "$name.pdf")) throw new RuntimeException('The file could not be saved. Check folder permissions.');
        return "$name.pdf";
    }
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Use a JPG, PNG or WebP image' . ($allowPdf ? ', or a PDF.' : '.'));
    $size = @getimagesize($f['tmp_name']);
    if (!$size || $size[0] * $size[1] > 50_000_000) throw new RuntimeException('That image is damaged or too large.');
    if (!function_exists('imagecreatetruecolor')) throw new RuntimeException('Turn on the PHP "gd" extension in cPanel to upload images.');
    @ini_set('memory_limit', '384M');
    $img = match ($ext) { 'jpg' => @imagecreatefromjpeg($f['tmp_name']), 'png' => @imagecreatefrompng($f['tmp_name']), 'webp' => @imagecreatefromwebp($f['tmp_name']) };
    if (!$img) throw new RuntimeException('That image could not be read.');
    if ($ext === 'jpg' && function_exists('exif_read_data')) {
        $o = @exif_read_data($f['tmp_name'])['Orientation'] ?? 1;
        if ($deg = [3 => 180, 6 => 270, 8 => 90][$o] ?? 0) $img = imagerotate($img, $deg, 0);
    }
    [$w, $h] = [imagesx($img), imagesy($img)];
    if (max($w, $h) > 2000) {
        $s = 2000 / max($w, $h);
        $img = imagescale($img, (int) round($w * $s), (int) round($h * $s));
    }
    if ($ext !== 'jpg') { imagepalettetotruecolor($img); imagealphablending($img, false); imagesavealpha($img, true); }
    $ok = match ($ext) { 'jpg' => imagejpeg($img, $dir . "$name.jpg", 86), 'png' => imagepng($img, $dir . "$name.png", 7), 'webp' => imagewebp($img, $dir . "$name.webp", 86) };
    if (!$ok) throw new RuntimeException('The file could not be saved. Check folder permissions.');
    return "$name.$ext";
}

function delete_upload(?string $name, bool $private): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $name)) @unlink(ROOT . ($private ? '/storage/private/' : '/uploads/') . $name);
}

/** Did the browser send a file in this field? */
function has_file(string $key): bool { return is_array($_FILES[$key] ?? null) && is_int($_FILES[$key]['error'] ?? null) && $_FILES[$key]['error'] !== UPLOAD_ERR_NO_FILE; }
