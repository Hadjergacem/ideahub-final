<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect(home_path($user));
}

$values = ['full_name' => '', 'username' => '', 'email' => ''];
$errors = [];

if (is_post()) {
    foreach ($values as $field => $unused) {
        $values[$field] = post_text($field);
    }
    $password = post_raw('password');

    $errors = array_merge(account_errors($values, true), password_errors($password));

    if (!$errors && ($taken = taken_message($values['username'], $values['email']))) {
        $errors[] = $taken;
    }

    if (!$errors) {
        try {
            query(
                "INSERT INTO users (username, email, password_hash, full_name, role)
                 VALUES (?, ?, ?, ?, 'member')",
                [$values['username'], $values['email'], password_hash($password, PASSWORD_DEFAULT), $values['full_name']]
            );
            flash('success', 'Account created! You can now log in.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            // Someone registered the same value a moment ago.
            $errors[] = 'That username or email is already taken.';
        }
    }
}

render_header('Sign Up', '', 'card');
?>
<h1>Create Account</h1>
<p class="muted">Share your ideas. Build the future.</p>

<form method="post">
    <?= csrf_field() ?>
    <?php render_errors($errors); ?>

    <label for="full_name">Full Name</label>
    <input type="text" id="full_name" name="full_name" dir="auto" maxlength="100"
           value="<?= e($values['full_name']) ?>" required>

    <label for="username">Username</label>
    <input type="text" id="username" name="username" dir="auto" minlength="2" maxlength="50"
           value="<?= e($values['username']) ?>" required>

    <label for="email">Email Address</label>
    <input type="email" id="email" name="email" maxlength="100" value="<?= e($values['email']) ?>" required>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" minlength="<?= PASSWORD_MIN ?>"
           autocomplete="new-password" placeholder="At least <?= PASSWORD_MIN ?> characters" required>

    <button type="submit" class="btn full">Create Account</button>
</form>

<p class="muted">Already have an account? <a href="login.php">Login</a></p>
<p><a href="index.php">&larr; Back to Home</a></p>
<?php
render_footer('card');
