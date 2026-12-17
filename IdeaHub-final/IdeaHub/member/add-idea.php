<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_role('member');
$idea = ['title' => '', 'description' => '', 'category' => ''];
$errors = [];

if (is_post()) {
    $idea = idea_input();
    $errors = idea_errors($idea);

    if (!$errors) {
        query(
            "INSERT INTO ideas (user_id, title, description, category, status)
             VALUES (?, ?, ?, ?, 'pending')",
            [$user['id'], $idea['title'], $idea['description'], $idea['category']]
        );
        flash('success', 'Your idea was submitted and is waiting for admin review.');
        redirect('member/my-ideas.php');
    }
}

render_header('Add New Idea', 'member/add-idea.php');
?>
<div class="page-head">
    <h1>Share a New Idea</h1>
    <p class="muted">Fill in the information below.</p>
</div>

<section class="panel narrow">
    <?php
    render_errors($errors);
    render_idea_form($idea, 'Submit Idea');
    ?>
</section>
<?php
render_footer();
