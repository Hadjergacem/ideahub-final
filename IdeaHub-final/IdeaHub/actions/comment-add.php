<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$ideaId = int_param($_POST, 'idea_id');
$comment = post_text('comment');

if (!is_post() || !$ideaId || !approved_idea_exists($ideaId)) {
    redirect('explore.php');
}

if ($comment === '' || mb_strlen($comment) > COMMENT_MAX) {
    $_SESSION['comment_draft'] = [
        'idea_id' => $ideaId,
        'text'    => $comment,
        'error'   => $comment === ''
            ? 'Please write a comment first.'
            : 'Comments must not exceed ' . COMMENT_MAX . ' characters.',
    ];
} else {
    query(
        'INSERT INTO idea_comments (idea_id, user_id, comment) VALUES (?, ?, ?)',
        [$ideaId, $user['id'], $comment]
    );
}

redirect('explore.php#idea-' . $ideaId);
