<?php
// Image uploads: decode -> validate -> fix orientation -> resize -> re-encode -> save to disk.
// Only the relative path (e.g. "uploads/avatars/2026/12/<32 hex>.jpg") is stored in the database;
// media.php streams the file back with access checks.
// Uses GD when available, otherwise Imagick.
require_once dirname(__DIR__) . '/config/app.php';

const BC_UPLOAD_KINDS = ['avatars', 'covers', 'posts', 'chat', 'hospitals'];
const BC_UPLOAD_PATH_RE = '#^uploads/(avatars|covers|posts|chat|hospitals)/\d{4}/\d{2}/[a-f0-9]{32}\.(jpg|png)$#';

/** Is this a value produced by bc_store_image()? */
function bc_is_upload_path(?string $p): bool {
    return is_string($p) && preg_match(BC_UPLOAD_PATH_RE, $p) === 1;
}

/** Absolute filesystem path of a stored upload. */
function bc_upload_abs(string $relPath): string {
    return rtrim(UPLOAD_DIR, '/\\') . '/' . substr($relPath, strlen('uploads/'));
}

/**
 * URL a browser can load for a stored image value.
 * - stored uploads      -> media.php?f=...
 * - legacy static paths -> unchanged (images/user.png, samples/x.jpg)
 * - leftover base64     -> unchanged (until install.php migrates it)
 */
function bc_media_url(?string $value, string $fallback = '', string $base = ''): string {
    if ($value === null || $value === '') return $fallback;
    if (bc_is_upload_path($value)) return $base . 'media.php?f=' . rawurlencode(substr($value, strlen('uploads/')));
    return $value;
}

function bc_image_backend(): ?string {
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) return 'gd';
    if (class_exists('Imagick')) return 'imagick';
    return null;
}

/** Decode a "data:image/...;base64,..." URL. @return string|null raw bytes */
function bc_decode_data_url(string $value): ?string {
    if (!preg_match('#^data:image/(png|jpe?g|gif|webp|bmp);base64,#i', substr($value, 0, 40), $m)) return null;
    $comma = strpos($value, ',');
    $raw = base64_decode(substr($value, $comma + 1), true);
    return ($raw === false || $raw === '') ? null : $raw;
}

/**
 * Validate, resize and save one image.
 * @return array{0:bool,1:string} [ok, relative path | error message]
 */
function bc_store_image(string $bytes, string $kind): array {
    if (!in_array($kind, BC_UPLOAD_KINDS, true)) return [false, 'Unknown upload type.'];
    if ($bytes === '')                          return [false, 'The file is empty.'];
    if (strlen($bytes) > UPLOAD_MAX_BYTES)      return [false, 'Image is too large (max ' . round(UPLOAD_MAX_BYTES / 1048576) . ' MB).'];

    $info = @getimagesizefromstring($bytes);
    $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, IMAGETYPE_BMP];
    if (!$info || !in_array($info[2], $allowed, true)) return [false, 'Only JPG, PNG, GIF, WebP or BMP images are allowed.'];
    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > UPLOAD_MAX_PIXELS) return [false, 'Image dimensions are not allowed.'];

    $maxSide = (int)(UPLOAD_SIZES[$kind] ?? 1280);
    $backend = bc_image_backend();
    if ($backend === null) return [false, 'The server has neither GD nor Imagick enabled.'];

    try {
        $out = $backend === 'gd'
            ? bc_resize_gd($bytes, $info, $maxSide)
            : bc_resize_imagick($bytes, $maxSide);
    } catch (Throwable $e) {
        error_log('[BloodConnect] image processing failed: ' . $e->getMessage());
        return [false, 'The image could not be processed.'];
    }
    if ($out === null) return [false, 'The image could not be processed.'];
    [$data, $ext] = $out;

    $rel = 'uploads/' . $kind . '/' . date('Y') . '/' . date('m') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    $abs = bc_upload_abs($rel);
    $dir = dirname($abs);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) return [false, 'Upload folder is not writable.'];

    $tmp = $abs . '.tmp';
    if (@file_put_contents($tmp, $data, LOCK_EX) === false || !@rename($tmp, $abs)) {
        @unlink($tmp);
        return [false, 'Could not save the image.'];
    }
    @chmod($abs, 0644);
    return [true, $rel];
}

/** GD pipeline. @return array{0:string,1:string}|null [bytes, ext] */
function bc_resize_gd(string $bytes, array $info, int $maxSide): ?array {
    $src = @imagecreatefromstring($bytes);
    if (!$src) return null;

    // honour the camera's EXIF orientation (phone photos)
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        $o = (int)($exif['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) { $r = imagerotate($src, $rot, 0); if ($r) { imagedestroy($src); $src = $r; } }
    }

    $w = imagesx($src); $h = imagesy($src);
    $scale = min(1, $maxSide / max($w, $h));
    $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));

    // keep PNG only when the image really uses transparency; everything else becomes JPEG
    $keepAlpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true) && bc_gd_has_alpha($src);

    $dst = imagecreatetruecolor($nw, $nh);
    if ($keepAlpha) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    } else {
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // flatten onto white
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($src);

    ob_start();
    if ($keepAlpha) {
        imagepng($dst, null, 7);
    } else {
        imageinterlace($dst, true);                     // progressive JPEG
        imagejpeg($dst, null, UPLOAD_JPEG_QUALITY);     // re-encoding also drops EXIF/GPS data
    }
    $data = ob_get_clean();
    imagedestroy($dst);
    return $data ? [$data, $keepAlpha ? 'png' : 'jpg'] : null;
}

/** Cheap transparency probe on a downscaled sample. */
function bc_gd_has_alpha($img): bool {
    $w = imagesx($img); $h = imagesy($img);
    $stepX = max(1, intdiv($w, 48)); $stepY = max(1, intdiv($h, 48));
    for ($y = 0; $y < $h; $y += $stepY) {
        for ($x = 0; $x < $w; $x += $stepX) {
            if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) return true;
        }
    }
    return false;
}

/** Imagick pipeline. @return array{0:string,1:string}|null */
function bc_resize_imagick(string $bytes, int $maxSide): ?array {
    $im = new Imagick();
    $im->readImageBlob($bytes);
    $im = $im->coalesceImages()->getImage();       // first frame of GIF/WebP animations
    if (method_exists($im, 'autoOrient')) $im->autoOrient();
    $hasAlpha = $im->getImageAlphaChannel() && $im->getImageFormat() !== 'JPEG';
    if (max($im->getImageWidth(), $im->getImageHeight()) > $maxSide) {
        $im->thumbnailImage($maxSide, $maxSide, true);
    }
    $im->stripImage();                              // drop EXIF (incl. GPS location)
    if ($hasAlpha) {
        $im->setImageFormat('png');
        $ext = 'png';
    } else {
        $im->setImageBackgroundColor('white');
        $im = $im->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
        $im->setImageFormat('jpeg');
        $im->setImageCompressionQuality(UPLOAD_JPEG_QUALITY);
        $im->setInterlaceScheme(Imagick::INTERLACE_PLANE);
        $ext = 'jpg';
    }
    $data = $im->getImagesBlob();
    $im->clear();
    return $data ? [$data, $ext] : null;
}

/**
 * Read an image from the current request: a multipart file upload ($_FILES[$field])
 * or, for older pages, a base64 data URL in $_POST[$field]. Any other value
 * (e.g. the URL of the current photo sent back unchanged) means "no new image".
 *
 * @return array{0:bool,1:?string} [ok, path|null|error]  ok=true + null => nothing uploaded
 */
function bc_image_from_request(string $field, string $kind): array {
    if (!empty($_FILES[$field]) && is_array($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES[$field];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return [false, in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Image is too large.' : 'Upload failed, please try again.'];
        }
        if (!is_uploaded_file($f['tmp_name']) && PHP_SAPI !== 'cli') return [false, 'Upload failed.'];
        if ($f['size'] > UPLOAD_MAX_BYTES) return [false, 'Image is too large.'];
        return bc_store_image((string)file_get_contents($f['tmp_name']), $kind);
    }

    $v = $_POST[$field] ?? '';
    if (is_string($v) && strncmp($v, 'data:', 5) === 0) {
        $raw = bc_decode_data_url($v);
        if ($raw === null) return [false, 'Unsupported image data.'];
        return bc_store_image($raw, $kind);
    }
    return [true, null];
}

/** Delete a previously stored upload (ignores static/legacy values). */
function bc_delete_upload(?string $relPath): void {
    if (bc_is_upload_path($relPath)) {
        $abs = bc_upload_abs($relPath);
        if (is_file($abs)) @unlink($abs);
    }
}

/**
 * One-time data migration used by install.php: moves base64 images that older
 * versions stored inside the database into files, replacing them with the path.
 * Works in batches and stops at $deadline (unix time) so it fits shared-host time limits.
 *
 * @return int how many base64 values are still left (0 = done)
 */
function bc_migrate_legacy_images(mysqli $conn, callable $note, float $deadline): int {
    $targets = [
        ['users',    'photo',       'avatars', 'images/user.png'],
        ['users',    'cover_image', 'covers',  null],
        ['posts',    'image',       'posts',   null],
        ['messages', 'image',       'chat',    null],
    ];
    $left = 0;
    foreach ($targets as [$table, $col, $kind, $fallback]) {
        $moved = 0; $bad = 0; $kept = 0; $why = ''; $lastId = 0;
        while (microtime(true) < $deadline) {
            $rows = $conn->query("SELECT id, `$col` AS v FROM `$table` WHERE `$col` LIKE 'data:%' AND id > $lastId ORDER BY id LIMIT 25");
            if (!$rows || $rows->num_rows === 0) break;
            while ($r = $rows->fetch_assoc()) {
                $lastId = (int)$r['id'];
                $raw = bc_decode_data_url($r['v']);
                if ($raw === null || !@getimagesizefromstring($raw)) {
                    $new = $fallback; $bad++;               // not an image at all
                } else {
                    [$ok, $res] = bc_store_image($raw, $kind);
                    // a real image that could not be saved (folder not writable, no GD, too large)
                    // stays in the database: never throw away the only copy
                    if (!$ok) { $kept++; $why = $res; continue; }
                    $new = $res; $moved++;
                }
                $u = $conn->prepare("UPDATE `$table` SET `$col` = ? WHERE id = ?");
                $u->bind_param('si', $new, $r['id']);
                $u->execute();
                $u->close();
                if (microtime(true) >= $deadline) break;
            }
        }
        if ($moved) $note('fix', "Moved $moved base64 image(s) from `$table`.`$col` to files.");
        if ($bad)   $note('warn', "$bad unreadable base64 value(s) in `$table`.`$col` were cleared.");
        if ($kept)  $note('warn', "$kept image(s) in `$table`.`$col` could not be saved and were left in the database: $why");
        $c = $conn->query("SELECT COUNT(*) FROM `$table` WHERE `$col` LIKE 'data:%'");
        $remaining = $c ? (int)$c->fetch_row()[0] : 0;
        if ($remaining) $note('warn', "$remaining base64 image(s) still in `$table`.`$col` - run install.php again to continue.");
        $left += $remaining;
    }
    return $left;
}

/**
 * Turn stored image values into browser URLs in API result rows.
 * @param array $rows   list of assoc rows (modified in place)
 * @param array $fields field => fallback ('' for none)
 */
function bc_media_rows(array &$rows, array $fields): void {
    foreach ($rows as &$r) {
        foreach ($fields as $f => $fallback) {
            if (array_key_exists($f, $r)) $r[$f] = bc_media_url($r[$f], $fallback);
        }
    }
    unset($r);
}
