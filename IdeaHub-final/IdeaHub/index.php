<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();

render_header('Home', '', 'card');
?>
<h1>Ideas start here.</h1>
<p class="muted">A place to share, explore and develop ideas.</p>

<a class="btn full" href="explore.php">Explore Ideas</a>

<?php if ($user): ?>
    <a class="btn secondary full" href="<?= e(home_path($user)) ?>">Go to Dashboard</a>
<?php else: ?>
    <a class="btn secondary full" href="login.php">Login</a>
    <a class="btn secondary full" href="register.php">Create an account</a>
<?php endif; ?>
<?php
render_footer('card');
