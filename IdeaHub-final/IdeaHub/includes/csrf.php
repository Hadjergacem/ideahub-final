<?php
// Protection against forged form submissions (CSRF).

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Every <form method="post"> must include this. */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    // PHP empties $_POST when the upload is bigger than post_max_size.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        abort(413, 'The upload is too large. Choose an image smaller than 2 MB.');
    }

    $sent = $_POST['csrf_token'] ?? '';

    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'Your session expired or the request was invalid. Go back, refresh the page and try again.');
    }
}
