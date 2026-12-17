<?php
// Account page shared by members and admins.
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/uploads.php';

$user = require_login();

$values = [
    'username'  => $user['username'],
    'email'     => $user['email'],
    'full_name' => (string) $user['full_name'],
    'bio'       => (string) $user['bio'],
];
$profileErrors = [];
$passwordErrors = [];

if (is_post() && post_text('form') === 'password') {
    $current = post_raw('current_password');
    $new = post_raw('new_password');

    $hash = query('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();

    if (!password_verify($current, $hash)) {
        $passwordErrors[] = 'Your current password is incorrect.';
    } else {
        $passwordErrors = password_errors($new);

        if ($new !== post_raw('confirm_password')) {
            $passwordErrors[] = 'The new passwords do not match.';
        }
    }

    if (!$passwordErrors) {
        query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        flash('success', 'Password changed successfully.');
        redirect('profile.php');
    }
} elseif (is_post()) {
    foreach ($values as $field => $unused) {
        $values[$field] = post_text($field);
    }

    $profileErrors = account_errors($values);

    if (mb_strlen($values['bio']) > 1000) {
        $profileErrors[] = 'Bio must not exceed 1000 characters.';
    }
    if (!$profileErrors && ($taken = taken_message($values['username'], $values['email'], $user['id']))) {
        $profileErrors[] = $taken;
    }

    $newAvatar = null;

    if (!$profileErrors) {
        [$newAvatar, $uploadError] = save_avatar($_FILES['avatar'] ?? null);

        if ($uploadError) {
            $profileErrors[] = $uploadError;
        }
    }

    if (!$profileErrors) {
        try {
            query(
                'UPDATE users SET username = ?, email = ?, full_name = ?, bio = ?, avatar_url = ? WHERE id = ?',
                [
                    $values['username'],
                    $values['email'],
                    $values['full_name'],
                    $values['bio'],
                    $newAvatar ?? $user['avatar_url'],
                    $user['id'],
                ]
            );
        } catch (PDOException $exception) {
            delete_avatar($newAvatar);
            throw $exception;
        }

        if ($newAvatar) {
            delete_avatar($user['avatar_url']);
        }

        flash('success', 'Profile updated successfully!');
        redirect('profile.php');
    }
}

render_header('My Account', 'profile.php');
?>
<div class="page-head">
    <h1>My Account</h1>
    <p class="muted">Manage your personal information and password.</p>
</div>

<section class="panel narrow profile-head">
    <?php render_avatar($user, 'avatar large'); ?>
    <div>
        <h2 dir="auto"><?= e($user['username']) ?></h2>
        <p class="muted">
            <?= $user['role'] === 'admin' ? 'Administrator' : 'Member' ?>
            &middot; since <?= e(format_date($user['created_at'])) ?>
        </p>
    </div>
</section>

<section class="panel narrow">
    <h2>Personal Information</h2>
    <?php render_errors($profileErrors); ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="profile">

        <label for="avatar">Profile Picture (JPG, PNG or WEBP, max 2 MB)</label>
        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">

        <label for="username">Username</label>
        <input type="text" id="username" name="username" dir="auto" maxlength="50"
               value="<?= e($values['username']) ?>" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" maxlength="100" value="<?= e($values['email']) ?>" required>

        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" dir="auto" maxlength="100"
               value="<?= e($values['full_name']) ?>">

        <label for="bio">Bio</label>
        <textarea id="bio" name="bio" dir="auto" rows="4" maxlength="1000"><?= e($values['bio']) ?></textarea>

        <div class="button-row"><button type="submit" class="btn">Save Changes</button></div>
    </form>
</section>

<section class="panel narrow">
    <h2>Change Password</h2>
    <?php render_errors($passwordErrors); ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="password">

        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>

        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" minlength="<?= PASSWORD_MIN ?>"
               autocomplete="new-password" required>

        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="<?= PASSWORD_MIN ?>"
               autocomplete="new-password" required>

        <div class="button-row"><button type="submit" class="btn">Change Password</button></div>
    </form>
</section>
<?php
render_footer();
