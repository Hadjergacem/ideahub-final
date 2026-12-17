<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/uploads.php';

$admin = require_role('admin');

if (is_post()) {
    $userId = int_param($_POST, 'user_id');
    $action = post_text('action');
    $target = query('SELECT id, username, email, avatar_url FROM users WHERE id = ?', [$userId])->fetch();

    if (!$target) {
        flash('error', 'User not found.');
    } elseif ((int) $target['id'] === (int) $admin['id']) {
        // This also guarantees there is always at least one admin.
        flash('error', 'You cannot change or delete your own account here.');
    } elseif ($action === 'make_admin' || $action === 'make_member') {
        query('UPDATE users SET role = ? WHERE id = ?', [$action === 'make_admin' ? 'admin' : 'member', $userId]);
        flash('success', 'Role updated for ' . $target['username'] . '.');
    } elseif ($action === 'delete') {
        db()->beginTransaction();
        query(
            'DELETE FROM idea_comments WHERE user_id = ? OR idea_id IN (SELECT id FROM ideas WHERE user_id = ?)',
            [$userId, $userId]
        );
        query(
            'DELETE FROM idea_reactions WHERE user_id = ? OR idea_id IN (SELECT id FROM ideas WHERE user_id = ?)',
            [$userId, $userId]
        );
        query('DELETE FROM ideas WHERE user_id = ?', [$userId]);
        query('DELETE FROM users WHERE id = ?', [$userId]);
        db()->commit();

        delete_avatar($target['avatar_url']);
        flash('success', 'User ' . $target['username'] . ' deleted.');
    } else {
        flash('error', 'Invalid request.');
    }

    redirect('admin/users.php');
}

$users = query(
    'SELECT u.id, u.username, u.email, u.role, u.created_at,
            (SELECT COUNT(*) FROM ideas i WHERE i.user_id = u.id) AS ideas_count
     FROM users u ORDER BY u.id DESC'
)->fetchAll();

render_header('Manage Users', 'admin/users.php');
?>
<div class="page-head">
    <h1>Manage Users</h1>
    <p class="muted">Total users: <?= count($users) ?></p>
</div>

<section class="panel table-wrap">
    <table>
        <thead>
            <tr><th>Username</th><th>Email</th><th>Role</th><th>Ideas</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $row): ?>
            <tr>
                <td dir="auto"><?= e($row['username']) ?></td>
                <td><?= e($row['email']) ?></td>
                <td><span class="badge <?= $row['role'] === 'member' ? 'member' : '' ?>"><?= e(ucfirst($row['role'])) ?></span></td>
                <td><?= (int) $row['ideas_count'] ?></td>
                <td><?= e(format_date($row['created_at'])) ?></td>
                <td>
                    <?php if ((int) $row['id'] === (int) $admin['id']): ?>
                        <span class="muted">You</span>
                    <?php else: ?>
                        <div class="button-row">
                            <form method="post" data-confirm="Change the role of this user?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="action"
                                       value="<?= $row['role'] === 'admin' ? 'make_member' : 'make_admin' ?>">
                                <button type="submit" class="btn small secondary">
                                    <?= $row['role'] === 'admin' ? 'Make member' : 'Make admin' ?>
                                </button>
                            </form>
                            <form method="post"
                                  data-confirm="Delete this user with all their ideas and comments? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn small danger">Delete</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
render_footer();
