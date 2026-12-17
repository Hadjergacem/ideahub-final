<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$ideaId = int_param($_POST, 'idea_id');
$reaction = post_text('reaction');

if (!is_post() || !$ideaId || !in_array($reaction, ['like', 'dislike'], true) || !approved_idea_exists($ideaId)) {
    redirect('explore.php');
}

$current = query(
    'SELECT reaction FROM idea_reactions WHERE idea_id = ? AND user_id = ?',
    [$ideaId, $user['id']]
)->fetchColumn();

if ($current === $reaction) {
    // Clicking the same button again removes the reaction.
    query('DELETE FROM idea_reactions WHERE idea_id = ? AND user_id = ?', [$ideaId, $user['id']]);
} else {
    query(
        'INSERT INTO idea_reactions (idea_id, user_id, reaction) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE reaction = ?',
        [$ideaId, $user['id'], $reaction, $reaction]
    );
}

redirect('explore.php#idea-' . $ideaId);
