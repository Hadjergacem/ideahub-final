<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$userId = $user ? (int) $user['id'] : 0;

$ideas = query(
    "SELECT i.id, i.title, i.description, i.category, i.published_at, i.created_at, u.username,
            (SELECT COUNT(*) FROM idea_reactions r WHERE r.idea_id = i.id AND r.reaction = 'like') AS likes,
            (SELECT COUNT(*) FROM idea_reactions r WHERE r.idea_id = i.id AND r.reaction = 'dislike') AS dislikes,
            (SELECT r.reaction FROM idea_reactions r WHERE r.idea_id = i.id AND r.user_id = ?) AS my_reaction
     FROM ideas i
     LEFT JOIN users u ON u.id = i.user_id
     WHERE i.status = 'approved'
     ORDER BY COALESCE(i.published_at, i.created_at) DESC, i.id DESC",
    [$userId]
)->fetchAll();

$comments = [];
$rows = query(
    "SELECT c.id, c.idea_id, c.user_id, c.comment, c.created_at, u.username
     FROM idea_comments c
     INNER JOIN ideas i ON i.id = c.idea_id
     LEFT JOIN users u ON u.id = c.user_id
     WHERE i.status = 'approved'
     ORDER BY c.created_at DESC, c.id DESC"
)->fetchAll();

foreach ($rows as $row) {
    $comments[$row['idea_id']][] = $row;
}

// A comment that could not be posted is kept so the text is not lost.
$draft = $_SESSION['comment_draft'] ?? null;
unset($_SESSION['comment_draft']);

render_header('Explore Ideas', 'explore.php');
?>
<div class="page-head">
    <h1>Explore Ideas</h1>
    <p class="muted">
        Discover creative ideas shared by our community.
        <?= count($ideas) ?> <?= count($ideas) === 1 ? 'idea' : 'ideas' ?> published.
    </p>
</div>

<?php if (!$ideas): ?>
    <div class="panel">
        <h2>No published ideas yet</h2>
        <p class="muted">There are no approved ideas at the moment. Come back later!</p>
    </div>
<?php endif; ?>

<div class="grid">
<?php foreach ($ideas as $idea): ?>
    <?php
    $ideaId = (int) $idea['id'];
    $ideaComments = $comments[$ideaId] ?? [];
    $ideaDraft = $draft && $draft['idea_id'] === $ideaId ? $draft : null;
    ?>
    <article class="panel idea" id="idea-<?= $ideaId ?>">
        <span class="badge"><?= e($idea['category']) ?></span>
        <h2 dir="auto"><?= e($idea['title']) ?></h2>
        <p class="text" dir="auto"><?= e($idea['description']) ?></p>

        <div class="meta">
            <span>By: <?= e($idea['username'] ?? 'Unknown') ?></span>
            <span><?= e(format_date($idea['published_at'] ?: $idea['created_at'])) ?></span>
        </div>

        <div class="reactions">
            <?php foreach (['like' => '👍', 'dislike' => '👎'] as $type => $icon): ?>
                <?php $total = (int) $idea[$type . 's']; ?>
                <?php if ($user): ?>
                    <form method="post" action="actions/react.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="idea_id" value="<?= $ideaId ?>">
                        <input type="hidden" name="reaction" value="<?= $type ?>">
                        <button type="submit" class="reaction <?= $type ?> <?= $idea['my_reaction'] === $type ? 'on' : '' ?>">
                            <?= $icon ?> <?= ucfirst($type) ?> <?= $total ?>
                        </button>
                    </form>
                <?php else: ?>
                    <span class="reaction"><?= $icon ?> <?= $total ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <h3>💬 Comments (<?= count($ideaComments) ?>)</h3>

        <?php if (!$ideaComments): ?>
            <p class="muted">No comments yet. Be the first to comment!</p>
        <?php endif; ?>

        <?php foreach ($ideaComments as $comment): ?>
            <div class="comment">
                <header>
                    <strong><?= e($comment['username'] ?? 'Unknown') ?></strong>
                    <span><?= e(format_date($comment['created_at'], 'M d, Y H:i')) ?></span>
                </header>
                <p class="text" dir="auto"><?= e($comment['comment']) ?></p>

                <?php if ($user && ($user['role'] === 'admin' || $userId === (int) $comment['user_id'])): ?>
                    <form method="post" action="actions/comment-delete.php" data-confirm="Delete this comment?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                        <button type="submit" class="link-btn">Delete comment</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($user): ?>
            <form method="post" action="actions/comment-add.php">
                <?= csrf_field() ?>
                <input type="hidden" name="idea_id" value="<?= $ideaId ?>">

                <?php if ($ideaDraft): ?>
                    <div class="alert error" role="alert"><?= e($ideaDraft['error']) ?></div>
                <?php endif; ?>

                <label for="comment-<?= $ideaId ?>">Your comment</label>
                <textarea id="comment-<?= $ideaId ?>" name="comment" dir="auto" rows="3"
                          maxlength="<?= COMMENT_MAX ?>" required><?= e($ideaDraft['text'] ?? '') ?></textarea>

                <div class="button-row">
                    <button type="submit" class="btn small">Post Comment</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted"><a href="login.php">Login</a> to like, dislike and comment.</p>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</div>
<?php
render_footer();
