<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_role('member');
$ideaId = int_param($_GET, 'id');

// The user_id condition makes sure members can only open their own ideas.
$stored = query(
    'SELECT id, title, description, category, status, rejection_reason
     FROM ideas WHERE id = ? AND user_id = ?',
    [$ideaId, $user['id']]
)->fetch();

if (!$stored) {
    abort(404, 'Idea not found.');
}

if ($stored['status'] !== 'rejected') {
    flash('error', 'Only rejected ideas can be edited.');
    redirect('member/my-ideas.php');
}

$idea = $stored;
$errors = [];

if (is_post()) {
    $idea = idea_input();
    $errors = idea_errors($idea);

    if (!$errors) {
        query(
            "UPDATE ideas
             SET title = ?, description = ?, category = ?, status = 'pending',
                 rejection_reason = NULL, published_at = NULL, updated_at = NOW()
             WHERE id = ? AND user_id = ? AND status = 'rejected'",
            [$idea['title'], $idea['description'], $idea['category'], $ideaId, $user['id']]
        );
        flash('success', 'Your idea was updated and resubmitted for review.');
        redirect('member/my-ideas.php');
    }
}

render_header('Edit Idea', 'member/my-ideas.php');
?>
<div class="page-head">
    <h1>Edit Your Idea</h1>
    <p class="muted">Improve your idea, then submit it again for review.</p>
</div>

<section class="panel narrow">
    <?php if ($stored['rejection_reason']): ?>
        <div class="alert info">Admin feedback: <span dir="auto"><?= e($stored['rejection_reason']) ?></span></div>
    <?php endif; ?>

    <?php
    render_errors($errors);
    render_idea_form($idea, 'Resubmit Idea');
    ?>
</section>
<?php
render_footer();
