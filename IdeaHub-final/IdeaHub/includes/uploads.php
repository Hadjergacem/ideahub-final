<?php
// Avatar upload checks.

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;

/**
 * Validate and store an uploaded avatar.
 * Returns [file name or null, error message or null].
 */
function save_avatar($file)
{
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    $error = $file['error'] ?? null;

    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || ($error === UPLOAD_ERR_OK && $file['size'] > AVATAR_MAX_BYTES)) {
        return [null, 'Image size must not exceed 2 MB.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return [null, 'Image upload failed.'];
    }

    // Trust the file content, not the name or type sent by the browser.
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = @getimagesize($file['tmp_name']);

    if (!isset($types[$mime]) || !$info || $info['mime'] !== $mime) {
        return [null, 'Only JPG, PNG and WEBP images are allowed.'];
    }

    if (!is_dir(AVATAR_DIR)) {
        mkdir(AVATAR_DIR, 0755, true);
    }

    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];

    if (!move_uploaded_file($file['tmp_name'], AVATAR_DIR . '/' . $name)) {
        return [null, 'Could not save the uploaded image.'];
    }

    return [$name, null];
}

function delete_avatar($stored)
{
    if (!$stored) {
        return;
    }

    $path = AVATAR_DIR . '/' . basename($stored);

    if (is_file($path)) {
        unlink($path);
    }
}
