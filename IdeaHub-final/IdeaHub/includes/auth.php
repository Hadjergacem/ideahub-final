<?php
// Login state, permissions, account validation and login rate limiting.

const PASSWORD_MIN = 8;
const PASSWORD_MAX_BYTES = 72; // bcrypt ignores anything longer
const MAX_LOGIN_ATTEMPTS = 5;

/**
 * The logged-in user, read from the database on every request,
 * so a deleted user or a changed role takes effect immediately.
 */
function current_user()
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    $user = null;

    if (!empty($_SESSION['user_id'])) {
        $row = query(
            'SELECT id, username, email, full_name, bio, avatar_url, role, created_at
             FROM users WHERE id = ?',
            [$_SESSION['user_id']]
        )->fetch();

        if ($row && in_array($row['role'], ['member', 'admin'], true)) {
            $user = $row;
        } else {
            unset($_SESSION['user_id']);
        }
    }

    return $user;
}

function home_path(array $user)
{
    return $user['role'] === 'admin' ? 'admin/dashboard.php' : 'member/dashboard.php';
}

function require_login()
{
    $user = current_user();

    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }

    return $user;
}

function require_role($role)
{
    $user = require_login();

    if ($user['role'] !== $role) {
        flash('error', 'You do not have permission to open that page.');
        redirect(home_path($user));
    }

    return $user;
}

function login_user(array $user)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf_token']);
}

function logout_user()
{
    $_SESSION = [];

    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);

    session_destroy();
}

/* ---------- Account validation ---------- */

function account_errors(array $values, $requireFullName = false)
{
    $errors = [];
    $usernameLength = mb_strlen($values['username']);

    if ($requireFullName && $values['full_name'] === '') {
        $errors[] = 'Please enter your full name.';
    }
    if (mb_strlen($values['full_name']) > 100) {
        $errors[] = 'Full name must not exceed 100 characters.';
    }
    if ($usernameLength < 2 || $usernameLength > 50) {
        $errors[] = 'Username must be between 2 and 50 characters.';
    }
    if (mb_strlen($values['email']) > 100 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    return $errors;
}

function password_errors($password)
{
    if (mb_strlen($password) < PASSWORD_MIN) {
        return ['Password must contain at least ' . PASSWORD_MIN . ' characters.'];
    }
    if (strlen($password) > PASSWORD_MAX_BYTES) {
        return ['Password is too long (72 English or 36 Arabic characters at most).'];
    }

    return [];
}

/** Message explaining which value is already used by another account, or null. */
function taken_message($username, $email, $exceptId = 0)
{
    if (query('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $exceptId])->fetchColumn()) {
        return 'This email is already registered.';
    }
    if (query('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $exceptId])->fetchColumn()) {
        return 'This username is already taken.';
    }

    return null;
}

/* ---------- Login rate limiting: 5 failures per email and IP in 15 minutes ---------- */

function attempt_key($email)
{
    return mb_strtolower(mb_substr($email, 0, 100));
}

function too_many_attempts($email, $ip)
{
    $count = query(
        'SELECT COUNT(*) FROM login_attempts
         WHERE email = ? AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE',
        [attempt_key($email), $ip]
    )->fetchColumn();

    return $count >= MAX_LOGIN_ATTEMPTS;
}

function record_attempt($email, $ip)
{
    query('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    query('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [attempt_key($email), $ip]);
}

function clear_attempts($email, $ip)
{
    query('DELETE FROM login_attempts WHERE email = ? AND ip = ?', [attempt_key($email), $ip]);
}
