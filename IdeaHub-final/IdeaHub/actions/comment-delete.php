<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$commentId = int_param($_POST, 'comment_id');

if (!is_post() || !$commentId) {
    redirect('explore.php');
}

$comment = query('SELECT idea_id, user_id FROM idea_comments WHERE id = ?', [$commentId])->fetch();

if (!$comment) {
    redirect('explore.php');
}

if ($user['role'] !== 'admin' && (int) $comment['user_id'] !== (int) $user['id']) {
    abort(403, 'You are not allowed to delete this comment.');
}

query('DELETE FROM idea_comments WHERE id = ?', [$commentId]);

redirect('explore.php#idea-' . (int) $comment['idea_id']);
