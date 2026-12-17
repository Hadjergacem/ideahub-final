<?php
// One shared page layout instead of a separate design copied into every page.

function nav_items($user)
{
    if (!$user) {
        return [
            'index.php'    => 'Home',
            'explore.php'  => 'Explore Ideas',
            'login.php'    => 'Login',
            'register.php' => 'Sign Up',
        ];
    }

    if ($user['role'] === 'admin') {
        return [
            'admin/dashboard.php' => 'Dashboard',
            'explore.php'         => 'Explore Ideas',
            'admin/ideas.php'     => 'Manage Ideas',
            'admin/users.php'     => 'Manage Users',
            'profile.php'         => 'My Account',
        ];
    }

    return [
        'member/dashboard.php' => 'Dashboard',
        'explore.php'          => 'Explore Ideas',
        'member/my-ideas.php'  => 'My Ideas',
        'member/add-idea.php'  => 'Add New Idea',
        'profile.php'          => 'My Profile',
    ];
}

/** The stored value may be a file name, or an old "../uploads/avatars/x.jpg" path. */
function avatar_src($stored)
{
    if (!$stored) {
        return null;
    }

    $file = basename($stored);

    return is_file(AVATAR_DIR . '/' . $file) ? url('uploads/avatars/' . rawurlencode($file)) : null;
}

function render_avatar(array $user, $class = 'avatar')
{
    $src = avatar_src($user['avatar_url']);

    echo '<div class="' . e($class) . '">';
    echo $src ? '<img src="' . e($src) . '" alt="">' : e(initial($user['username']));
    echo '</div>';
}

function render_flashes()
{
    foreach (take_flashes() as $flash) {
        echo '<div class="alert ' . e($flash['type']) . '" role="alert">' . e($flash['message']) . '</div>';
    }
}

function render_errors(array $errors)
{
    foreach ($errors as $error) {
        echo '<div class="alert error" role="alert">' . e($error) . '</div>';
    }
}

function render_head($title)
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | IdeaHub</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
    <?php
}

/**
 * $active is the nav link to highlight.
 * $layout is "app" (navigation + content) or "card" (centred box).
 */
function render_header($title, $active = '', $layout = 'app')
{
    $user = current_user();
    render_head($title);

    if ($layout === 'card') {
        echo '<body class="card-page"><main class="auth-card">';
        echo '<a class="brand" href="' . e(url('index.php')) . '">IdeaHub</a>';
        render_flashes();
        return;
    }
    ?>
<body class="<?= $user ? 'with-sidebar' : 'public' ?>">
<header class="site-nav">
    <a class="brand" href="<?= e(url('index.php')) ?>">IdeaHub</a>

    <?php if ($user): ?>
        <div class="user-box">
            <?php render_avatar($user); ?>
            <strong dir="auto"><?= e($user['username']) ?></strong>
            <small><?= $user['role'] === 'admin' ? 'Administrator' : 'Member' ?></small>
        </div>
    <?php endif; ?>

    <nav>
        <?php foreach (nav_items($user) as $path => $label): ?>
            <a href="<?= e(url($path)) ?>" class="<?= $path === $active ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>

        <?php if ($user): ?>
            <form method="post" action="<?= e(url('logout.php')) ?>" data-confirm="Are you sure you want to log out?">
                <?= csrf_field() ?>
                <button type="submit" class="logout">Logout</button>
            </form>
        <?php endif; ?>
    </nav>
</header>
<main class="content">
    <?php
    render_flashes();
}

function render_footer($layout = 'app')
{
    echo '</main>';

    if ($layout === 'app') {
        echo '<footer>&copy; ' . date('Y') . ' IdeaHub. All rights reserved.</footer>';
    }

    echo '</body></html>';
}

/** Stop the request with a friendly error page. */
function abort($code, $message)
{
    if (!headers_sent()) {
        http_response_code($code);
    }

    render_head('Error');
    echo '<body class="card-page"><main class="auth-card">';
    echo '<a class="brand" href="' . e(url('index.php')) . '">IdeaHub</a>';
    echo '<h1>Sorry</h1><p class="muted">' . e($message) . '</p>';
    echo '<a class="btn full" href="' . e(url('index.php')) . '">Back to Home</a>';
    echo '</main></body></html>';
    exit;
}
