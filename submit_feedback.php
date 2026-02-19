<?php
require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php');
}
ensure_csrf_or_redirect('index.php#feedback');

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
    set_flash('error', 'Please fill all feedback fields.');
    redirect_to('index.php#feedback');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Please enter a valid email address.');
    redirect_to('index.php#feedback');
}

$user = current_user($db);
$userId = $user ? $user['id'] : null;

$stmt = $db->prepare('
    INSERT INTO customer_feedback (id, user_id, name, email, message, created_at)
    VALUES (?, ?, ?, ?, ?, NOW())
');
$stmt->execute([uuid_v4(), $userId, $name, $email, $message]);

set_flash('success', 'Feedback submitted. Thank you!');
redirect_to('index.php#feedback');
