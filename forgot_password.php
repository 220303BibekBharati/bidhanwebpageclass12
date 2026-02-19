<?php
require_once __DIR__ . '/includes/init.php';
$reset_link = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('forgot_password.php');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $stmt = $db->prepare('INSERT INTO password_resets (id, user_id, token, expires_at, used, created_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), 0, NOW())');
        $stmt->execute([uuid_v4(), $user['id'], $token]);
        $reset_link = base_url('reset_password.php?token=' . urlencode($token));
    }
    set_flash('success', 'If that email exists, password reset instructions were generated.');
}
$page_title = 'Forgot Password';
require __DIR__ . '/includes/header.php';
?>
<h2>Forgot Password</h2>
<form class="card-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="email" name="email" placeholder="Enter your email" required>
    <button class="btn" type="submit">Send Reset Link</button>
</form>
<?php if ($reset_link): ?><p><strong>Demo reset link:</strong> <a href="<?= e($reset_link) ?>"><?= e($reset_link) ?></a></p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
