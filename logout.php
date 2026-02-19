<?php
require_once __DIR__ . '/includes/init.php';
unset($_SESSION['user_id']);
unset($_SESSION['is_admin_logged_in']);
set_flash('success', 'You are logged out.');
redirect_to('login.php');
