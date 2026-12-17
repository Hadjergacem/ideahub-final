<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_role('member');

$counts = query(
    'SELECT status, COUNT(*) FROM ideas WHERE user_id = ? GROUP BY status',
    [$user['id']]
)->fetchAll(PDO::FETCH_KEY_PAIR);

render_header('Dashboard', 'member/dashboard.php');
?>
<div class="page-head">
    <h1>Welcome, <?= e($user['username']) ?>!</h1>
    <p class="muted">Share your creativity, discover new ideas, and collaborate with the community.</p>
</div>

<div class="stats">
    <div class="stat">Pending ideas <strong><?= (int) ($counts['pending'] ?? 0) ?></strong></div>
    <div class="stat">Approved ideas <strong><?= (int) ($counts['approved'] ?? 0) ?></strong></div>
    <div class="stat">Rejected ideas <strong><?= (int) ($counts['rejected'] ?? 0) ?></strong></div>
</div>

<div class="grid compact">
    <section class="panel">
        <h2>Explore Ideas</h2>
        <p class="muted">Discover ideas shared by other members and interact with the community.</p>
        <div class="button-row"><a class="btn" href="../explore.php">Explore Now</a></div>
    </section>
    <section class="panel">
        <h2>My Ideas</h2>
        <p class="muted">Manage and follow your submitted ideas.</p>
        <div class="button-row"><a class="btn" href="my-ideas.php">View My Ideas</a></div>
    </section>
    <section class="panel">
        <h2>Submit an Idea</h2>
        <p class="muted">Share your creativity with the community.</p>
        <div class="button-row"><a class="btn" href="add-idea.php">Add New Idea</a></div>
    </section>
</div>
<?php
render_footer();
