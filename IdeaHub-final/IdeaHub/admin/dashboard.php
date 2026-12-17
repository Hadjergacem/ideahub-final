<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_role('admin');

$counts = query('SELECT status, COUNT(*) FROM ideas GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$totalUsers = (int) query('SELECT COUNT(*) FROM users')->fetchColumn();

render_header('Admin Dashboard', 'admin/dashboard.php');
?>
<div class="page-head">
    <h1>Welcome, <?= e($user['username']) ?>!</h1>
    <p class="muted">Manage users, review ideas, and help build a creative community.</p>
</div>

<div class="stats">
    <div class="stat">Registered users <strong><?= $totalUsers ?></strong></div>
    <div class="stat">Waiting for review <strong><?= (int) ($counts['pending'] ?? 0) ?></strong></div>
    <div class="stat">Published ideas <strong><?= (int) ($counts['approved'] ?? 0) ?></strong></div>
    <div class="stat">Rejected ideas <strong><?= (int) ($counts['rejected'] ?? 0) ?></strong></div>
</div>

<div class="grid compact">
    <section class="panel">
        <h2>Manage Ideas</h2>
        <p class="muted">Review, publish, unpublish or delete ideas.</p>
        <div class="button-row"><a class="btn" href="ideas.php?status=pending">Review Ideas</a></div>
    </section>
    <section class="panel">
        <h2>Manage Users</h2>
        <p class="muted">Change roles or remove accounts.</p>
        <div class="button-row"><a class="btn" href="users.php">Manage Users</a></div>
    </section>
</div>
<?php
render_footer();
