<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('admin');

$filters = ['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
$filter = is_string($_GET['status'] ?? null) && isset($filters[$_GET['status']]) ? $_GET['status'] : 'all';

if (is_post()) {
    $ideaId = int_param($_POST, 'idea_id');
    $action = post_text('action');
    $reason = post_text('rejection_reason');

    // "reject" applies to pending ideas, "unpublish" to already published ones.
    $rejectFrom = ['reject' => 'pending', 'unpublish' => 'approved'];

    if ($ideaId && $action === 'approve') {
        $changed = query(
            "UPDATE ideas SET status = 'approved', published_at = NOW(), rejection_reason = NULL, updated_at = NOW()
             WHERE id = ? AND status = 'pending'",
            [$ideaId]
        )->rowCount();
        flash($changed ? 'success' : 'error', $changed ? 'Idea approved and published.' : 'This idea was already reviewed.');
    } elseif ($ideaId && isset($rejectFrom[$action])) {
        if ($reason === '' || mb_strlen($reason) > REASON_MAX) {
            flash('error', 'Please write a reason (up to ' . REASON_MAX . ' characters).');
        } else {
            $changed = query(
                "UPDATE ideas SET status = 'rejected', rejection_reason = ?, published_at = NULL, updated_at = NOW()
                 WHERE id = ? AND status = ?",
                [$reason, $ideaId, $rejectFrom[$action]]
            )->rowCount();
            flash($changed ? 'success' : 'error', $changed ? 'Idea rejected. The member can see the reason.' : 'This idea was already reviewed.');
        }
    } elseif ($ideaId && $action === 'delete') {
        delete_idea($ideaId);
        flash('success', 'Idea deleted.');
    } else {
        flash('error', 'Invalid request.');
    }

    redirect('admin/ideas.php?status=' . $filter);
}

$sql = 'SELECT i.id, i.title, i.description, i.category, i.status, i.rejection_reason, i.created_at, u.username
        FROM ideas i LEFT JOIN users u ON u.id = i.user_id';
$params = [];

if ($filter !== 'all') {
    $sql .= ' WHERE i.status = ?';
    $params[] = $filter;
}

$sql .= " ORDER BY CASE WHEN i.status = 'pending' THEN 0 ELSE 1 END, i.created_at DESC, i.id DESC";
$ideas = query($sql, $params)->fetchAll();

render_header('Manage Ideas', 'admin/ideas.php');
?>
<div class="page-head">
    <h1>Manage Ideas</h1>
    <p class="muted">Showing <?= count($ideas) ?> <?= count($ideas) === 1 ? 'idea' : 'ideas' ?>.</p>
</div>

<div class="tabs">
    <?php foreach ($filters as $key => $label): ?>
        <a href="ideas.php?status=<?= $key ?>" class="<?= $filter === $key ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$ideas): ?>
    <div class="panel"><p class="muted">No ideas here.</p></div>
<?php endif; ?>

<?php foreach ($ideas as $idea): ?>
    <?php $ideaId = (int) $idea['id']; ?>
    <article class="panel idea" id="idea-<?= $ideaId ?>">
        <?= status_badge($idea['status']) ?>
        <h2 dir="auto"><?= e($idea['title']) ?></h2>
        <div class="meta">
            <span>By: <?= e($idea['username'] ?? 'Unknown') ?></span>
            <span>Category: <?= e($idea['category']) ?></span>
            <span><?= e(format_date($idea['created_at'])) ?></span>
        </div>
        <p class="text" dir="auto"><?= e($idea['description']) ?></p>

        <?php if ($idea['rejection_reason']): ?>
            <div class="button-row">
                <div class="alert error">Reason: <span dir="auto"><?= e($idea['rejection_reason']) ?></span></div>
            </div>
        <?php endif; ?>

        <?php if ($idea['status'] !== 'rejected'): ?>
            <?php $rejectAction = $idea['status'] === 'pending' ? 'reject' : 'unpublish'; ?>
            <form method="post" action="ideas.php?status=<?= $filter ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="idea_id" value="<?= $ideaId ?>">
                <input type="hidden" name="action" value="<?= $rejectAction ?>">

                <label for="reason-<?= $ideaId ?>">Reason (required to <?= $rejectAction ?>)</label>
                <textarea id="reason-<?= $ideaId ?>" name="rejection_reason" dir="auto" rows="2"
                          maxlength="<?= REASON_MAX ?>" required></textarea>

                <div class="button-row">
                    <button type="submit" class="btn small secondary"><?= ucfirst($rejectAction) ?></button>
                </div>
            </form>
        <?php endif; ?>

        <div class="button-row">
            <?php if ($idea['status'] === 'pending'): ?>
                <form method="post" action="ideas.php?status=<?= $filter ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="idea_id" value="<?= $ideaId ?>">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn small success">Approve</button>
                </form>
            <?php endif; ?>

            <form method="post" action="ideas.php?status=<?= $filter ?>"
                  data-confirm="Delete this idea with its comments and reactions? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="idea_id" value="<?= $ideaId ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn small danger">Delete</button>
            </form>
        </div>
    </article>
<?php endforeach; ?>
<?php
render_footer();
