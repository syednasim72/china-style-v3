<?php
/**
 * Secure image uploads. Every image is checked (size, MIME type, real image data) and then
 * re-encoded with GD, which strips any hidden payload. Files get random names and are stored under /uploads.
 */
declare(strict_types=1);

const UPLOAD_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const UPLOAD_MAX_PIXELS = 40000000;        // ~40 megapixels
const UPLOAD_ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

function upload_error_message(int $code): string
{
    return [
        UPLOAD_ERR_INI_SIZE => 'The file is larger than the server allows.',
        UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
        UPLOAD_ERR_PARTIAL => 'The file was only partly uploaded. Please try again.',
        UPLOAD_ERR_NO_FILE => 'No file was selected.',
        UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder.',
        UPLOAD_ERR_CANT_WRITE => 'Server could not save the file.',
        UPLOAD_ERR_EXTENSION => 'Upload blocked by a server extension.',
    ][$code] ?? 'Upload failed.';
}

/** Turn $_FILES['x'] with multiple files into a list of single-file arrays. */
function upload_files_list(?array $files): array
{
    if (!$files || !isset($files['name'])) {
        return [];
    }
    if (!is_array($files['name'])) {
        return ($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$files];
    }
    $out = [];
    foreach ($files['name'] as $i => $name) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name' => $name,
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$i] ?? 0,
        ];
    }
    return $out;
}

/**
 * Validate and store an uploaded image. $folder is 'products' or 'site'.
 * Returns ['ok'=>true,'path'=>'uploads/products/2026/12/abc.jpg'] or ['ok'=>false,'error'=>...]
 */
function upload_image(array $file, string $folder = 'products', int $maxWidth = 1600): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
    }
    if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }
    if ((int)$file['size'] <= 0 || (int)$file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Images must be smaller than 5 MB.'];
    }
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG and WEBP images are allowed.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($file['tmp_name']);
    if (!isset(UPLOAD_ALLOWED[$mime])) {
        return ['ok' => false, 'error' => 'This file is not a valid JPG, PNG or WEBP image.'];
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0] < 1 || $info[1] < 1 || ($info['mime'] ?? '') !== $mime) {
        return ['ok' => false, 'error' => 'The image appears to be damaged.'];
    }
    if ($info[0] * $info[1] > UPLOAD_MAX_PIXELS) {
        return ['ok' => false, 'error' => 'The image dimensions are too large.'];
    }

    $src = null;
    if ($mime === 'image/jpeg') {
        $src = @imagecreatefromjpeg($file['tmp_name']);
    } elseif ($mime === 'image/png') {
        $src = @imagecreatefrompng($file['tmp_name']);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $src = @imagecreatefromwebp($file['tmp_name']);
    }
    if (!$src) {
        return ['ok' => false, 'error' => 'The image could not be processed.'];
    }
    if ($mime === 'image/jpeg') {
        $src = image_fix_orientation($src, $file['tmp_name']);
    }

    $outExt = UPLOAD_ALLOWED[$mime];
    $sub = $folder . '/' . date('Y/m');
    $dir = APP_ROOT . '/uploads/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        imagedestroy($src);
        return ['ok' => false, 'error' => 'Upload folder is not writable. Check permissions of /uploads.'];
    }
    $name = bin2hex(random_bytes(12));
    $rel = 'uploads/' . $sub . '/' . $name . '.' . $outExt;
    $relSm = 'uploads/' . $sub . '/' . $name . '-sm.' . $outExt;

    $ok = image_save_resized($src, APP_ROOT . '/' . $rel, $outExt, $maxWidth)
        && image_save_resized($src, APP_ROOT . '/' . $relSm, $outExt, 480);
    imagedestroy($src);
    if (!$ok) {
        @unlink(APP_ROOT . '/' . $rel);
        @unlink(APP_ROOT . '/' . $relSm);
        return ['ok' => false, 'error' => 'The image could not be saved.'];
    }
    return ['ok' => true, 'path' => $rel];
}

function image_fix_orientation($img, string $file)
{
    if (!function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($file);
    $o = (int)($exif['Orientation'] ?? 1);
    $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($angle) {
        $rot = imagerotate($img, $angle, 0);
        if ($rot) {
            imagedestroy($img);
            return $rot;
        }
    }
    return $img;
}

function image_save_resized($src, string $dest, string $ext, int $maxWidth): bool
{
    $w = imagesx($src);
    $h = imagesy($src);
    $nw = min($w, $maxWidth);
    $nh = (int)max(1, round($h * ($nw / $w)));
    $dst = imagecreatetruecolor($nw, $nh);
    if ($ext === 'png' || $ext === 'webp') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    } else {
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = false;
    if ($ext === 'jpg') {
        imageinterlace($dst, true);
        $ok = imagejpeg($dst, $dest, 84);
    } elseif ($ext === 'png') {
        $ok = imagepng($dst, $dest, 7);
    } elseif ($ext === 'webp') {
        $ok = imagewebp($dst, $dest, 84);
    }
    imagedestroy($dst);
    return (bool)$ok;
}

/** Delete an uploaded image and its small version. Ignores external (sample) URLs. */
function upload_delete(?string $path): void
{
    if (!$path || preg_match('#^https?://#i', $path) || strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) {
        return;
    }
    @unlink(APP_ROOT . '/' . $path);
    $sm = preg_replace('/(\.[a-z0-9]+)$/i', '-sm$1', $path);
    if ($sm) {
        @unlink(APP_ROOT . '/' . $sm);
    }
}
