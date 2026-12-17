<?php
/**
 * Loaded first by every page: settings, helpers, secure session,
 * security headers and CSRF protection for every POST request.
 */

require_once __DIR__ . '/../config/config.php';

ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');

define('APP_ROOT', dirname(__DIR__));
define('AVATAR_DIR', APP_ROOT . '/uploads/avatars');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/ideas.php';

// Never show stack traces or file paths to visitors.
set_exception_handler(function ($exception) {
    error_log('IdeaHub: ' . $exception);
    abort(500, APP_DEBUG ? $exception->getMessage() : 'Something went wrong. Please try again.');
});

ini_set('session.use_strict_mode', '1');
session_name('ideahub_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

if (is_post()) {
    verify_csrf();
}
