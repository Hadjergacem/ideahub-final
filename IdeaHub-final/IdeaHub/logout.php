<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logging out only works from the Logout button (POST + CSRF token).
if (is_post()) {
    logout_user();
    redirect('login.php');
}

redirect('index.php');
