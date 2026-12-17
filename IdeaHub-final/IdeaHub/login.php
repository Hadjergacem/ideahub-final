<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect(home_path($user));
}

$email = '';
$errors = [];

if (is_post()) {
    $email = post_text('email');
    $password = post_raw('password');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    if (too_many_attempts($email, $ip)) {
        $errors[] = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $user = query('SELECT id, password_hash, role FROM users WHERE email = ?', [$email])->fetch();

        if ($user
            && password_verify($password, $user['password_hash'])
            && in_array($user['role'], ['member', 'admin'], true)) {
            clear_attempts($email, $ip);
            login_user($user);
            redirect(home_path($user));
        }

        record_attempt($email, $ip);
        $errors[] = 'Email or password is incorrect. Please try again.';
    }
}

render_header('Login', '', 'card');
?>
<h1>Welcome Back!</h1>
<p class="muted">Login to continue sharing your ideas.</p>

<form method="post">
    <?= csrf_field() ?>
    <?php render_errors($errors); ?>

    <label for="email">Email Address</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" autocomplete="current-password" required>

    <button type="submit" class="btn full">Login</button>
</form>

<p class="muted">Don't have an account? <a href="register.php">Create Account</a></p>
<p><a href="index.php">&larr; Back to Home</a></p>
<?php
render_footer('card');
