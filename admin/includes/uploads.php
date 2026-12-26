<?php
/**
 * SOUND Admin — secure file uploads.
 *
 * Files are validated by size and detected MIME type, renamed to a random
 * name with an allowlisted extension and stored outside the PHP-executable
 * code paths (directories also ship with hardened .htaccess files).
 */
declare(strict_types=1);

/** @return array<string, array{mimes: string[], exts: string[], max: int}> */
function admin_upload_rules(): array
{
    return [
        'image' => [
            'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'exts'  => ['jpg', 'png', 'webp'],
            'max'   => 5 * 1024 * 1024,
        ],
        'audio' => [
            'mimes' => ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'audio/mp4', 'audio/x-m4a', 'video/mp4'],
            'exts'  => ['mp3', 'wav', 'ogg', 'm4a'],
            'max'   => 40 * 1024 * 1024,
        ],
        'video' => [
            'mimes' => ['video/mp4', 'video/webm'],
            'exts'  => ['mp4', 'webm'],
            'max'   => 200 * 1024 * 1024,
        ],
    ];
}

function admin_mime_extension(string $kind, string $mime): ?string
{
    $map = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav',
        'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a',
        'video/mp4' => 'mp4', 'video/webm' => 'webm',
    ];
    $ext = $map[$mime] ?? null;
    if ($ext === null) {
        return null;
    }
    if ($kind === 'audio' && $mime === 'video/mp4') {
        return 'm4a';
    }
    if (!in_array($ext, admin_upload_rules()[$kind]['exts'] ?? [], true)) {
        return null;
    }

    return $ext;
}

/**
 * Validate and store one uploaded file.
 *
 * $kind: image | audio | video
 * $context: covers | artists | albums | videos | site | library  (image / library media)
 *
 * @return array{ok:bool, path?:string, file_name?:string, public_path?:string, mime?:string, size?:int, error?:string}
 */
function admin_store_upload(array $file, string $kind, string $context, ?int $adminId = null): array
{
    $rules = admin_upload_rules()[$kind] ?? null;
    if (!$rules) {
        return ['ok' => false, 'error' => 'Unknown upload type.'];
    }

    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE || empty($file['name'])) {
        return ['ok' => false, 'error' => 'No file was selected.'];
    }
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['ok' => false, 'error' => 'The file is larger than the server allows. Limit: ' . admin_format_bytes($rules['max']) . '.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'The upload did not finish. Please try again.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'The upload could not be verified.'];
    }
    if ($size <= 0 || $size > $rules['max']) {
        return ['ok' => false, 'error' => 'File size must be between 1 byte and ' . admin_format_bytes($rules['max']) . '.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $ext = admin_mime_extension($kind, $mime);
    if ($ext === null) {
        $readable = $kind === 'image' ? 'JPG, PNG or WebP image' : ($kind === 'audio' ? 'MP3, WAV, OGG or M4A audio file' : 'MP4 or WebM video file');
        return ['ok' => false, 'error' => 'Unsupported file. Choose a valid ' . $readable . '.'];
    }
    if ($kind === 'image' && @getimagesize($tmp) === false) {
        return ['ok' => false, 'error' => 'The image file could not be read. Try exporting it again.'];
    }

    if ($kind === 'audio') {
        $targetDir = APP_ROOT . '/assets/media/audio';
        $relativeDir = 'media/audio';
    } elseif ($kind === 'video') {
        $targetDir = APP_ROOT . '/assets/media/video';
        $relativeDir = 'media/video';
    } else {
        $contexts = ['covers', 'artists', 'albums', 'videos', 'site', 'library'];
        $context = in_array($context, $contexts, true) ? $context : 'library';
        $targetDir = APP_ROOT . '/assets/uploads/' . $context;
        $relativeDir = 'uploads/' . $context;
    }
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => 'The upload folder could not be created.'];
    }
    if (!is_writable($targetDir)) {
        return ['ok' => false, 'error' => 'The upload folder is not writable.'];
    }

    $stored = bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $targetDir . '/' . $stored;
    if (!move_uploaded_file($tmp, $destination)) {
        return ['ok' => false, 'error' => 'The file could not be saved on the server.'];
    }
    @chmod($destination, 0644);

    $original = trim(basename((string) $file['name']));
    $original = preg_replace('/[^\w.\- ()\[\]]+/u', '_', $original) ?? 'upload';
    $original = substr($original, 0, 180);
    $relativePath = $relativeDir . '/' . $stored;

    $stmt = db()->prepare('INSERT INTO media_uploads (file_name, original_name, file_path, mime_type, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$stored, $original, $relativePath, $mime, $kind, $size, $adminId]);

    return [
        'ok'          => true,
        'path'        => $relativePath,
        'file_name'   => $stored,
        'public_path' => asset($relativePath),
        'mime'        => $mime,
        'size'        => $size,
    ];
}

/** Optional single upload field from a form. Returns stored info or null when no file was chosen. */
function admin_optional_upload(string $field, string $kind, string $context, ?int $adminId, array &$errors): ?array
{
    if (empty($_FILES[$field]['name'])) {
        return null;
    }
    $result = admin_store_upload($_FILES[$field], $kind, $context, $adminId);
    if (!$result['ok']) {
        $errors[] = $result['error'];
        return null;
    }

    return $result;
}

/** Check whether a stored media path/name is still used by catalogue records or settings. */
function admin_media_in_use(string $filePath, string $fileName): bool
{
    $pdo = db();
    $relativeStored = str_starts_with($filePath, 'uploads/') ? $filePath : $fileName;
    $name = basename($fileName);

    $checks = [
        ['SELECT COUNT(*) FROM songs WHERE audio = ? OR cover = ? OR cover LIKE ?', [$name, $relativeStored, '%/' . $name]],
        ['SELECT COUNT(*) FROM videos WHERE video_file = ? OR thumbnail = ? OR thumbnail LIKE ?', [$name, $relativeStored, '%/' . $name]],
        ['SELECT COUNT(*) FROM artists WHERE image = ? OR image LIKE ?', [$relativeStored, '%/' . $name]],
        ['SELECT COUNT(*) FROM albums WHERE cover = ? OR cover LIKE ?', [$relativeStored, '%/' . $name]],
        ['SELECT COUNT(*) FROM website_settings WHERE setting_key = ? AND setting_value LIKE ?', ['site_logo', '%' . $filePath]],
    ];
    foreach ($checks as [$sql, $params]) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }
    }

    return false;
}

/** Delete a file only if it sits inside the project's assets directory. */
function admin_delete_asset_file(string $filePath): bool
{
    $clean = ltrim(str_replace('\\', '/', $filePath), '/');
    if ($clean === '' || str_contains($clean, '..') || !str_starts_with($clean, 'assets/')) {
        return false;
    }
    $full = realpath(APP_ROOT . '/' . $clean);
    $assets = realpath(APP_ROOT . '/assets');
    if ($full === false || $assets === false || !str_starts_with(str_replace('\\', '/', $full), str_replace('\\', '/', $assets) . '/')) {
        return false;
    }
    if (!is_file($full)) {
        return false;
    }

    return @unlink($full);
}
