<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_role('member');

$ideas = query(
    'SELECT id, title, description, category, status, rejection_reason, created_at, published_at
     FROM ideas WHERE user_id = ? ORDER BY created_at DESC, id DESC',
    [$user['id']]
)->fetchAll();

render_header('My Ideas', 'member/my-ideas.php');
?>
<div class="page-head">
    <h1>My Ideas</h1>
    <p class="muted">Total ideas: <?= count($ideas) ?></p>
    <div class="button-row"><a class="btn" href="add-idea.php">+ Add New Idea</a></div>
</div>

<?php if (!$ideas): ?>
    <div class="panel">
        <h2>No ideas yet</h2>
        <p class="muted">You haven't shared any ideas yet. Start by submitting your first idea!</p>
    </div>
<?php endif; ?>

<?php foreach ($ideas as $idea): ?>
    <article class="panel idea">
        <?= status_badge($idea['status']) ?>
        <h2 dir="auto"><?= e($idea['title']) ?></h2>
        <p class="text" dir="auto"><?= e($idea['description']) ?></p>

        <div class="meta">
            <span>Category: <?= e($idea['category']) ?></span>
            <span>Submitted: <?= e(format_date($idea['created_at'])) ?></span>
            <?php if ($idea['status'] === 'approved' && $idea['published_at']): ?>
                <span>Published: <?= e(format_date($idea['published_at'])) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($idea['status'] === 'pending'): ?>
            <div class="alert info">Your idea is waiting for admin review.</div>
        <?php elseif ($idea['status'] === 'approved'): ?>
            <div class="alert success">
                Your idea has been approved and published.
                <a href="../explore.php#idea-<?= (int) $idea['id'] ?>">View it &rarr;</a>
            </div>
        <?php elseif ($idea['status'] === 'rejected'): ?>
            <div class="alert error">
                Your idea was not approved.
                <?php if ($idea['rejection_reason']): ?>
                    <br>Reason: <span dir="auto"><?= e($idea['rejection_reason']) ?></span>
                <?php endif; ?>
            </div>
            <a class="btn small" href="edit-idea.php?id=<?= (int) $idea['id'] ?>">Edit &amp; Resubmit</a>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<?php
render_footer();
