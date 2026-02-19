<?php
require_once __DIR__ . '/../includes/init.php';
if (!is_admin($db)) {
    set_flash('error', 'Admin access required.');
    redirect_to('login.php');
}
