<?php
require_once __DIR__ . '/includes/init.php';
$token = trim($_GET['token'] ?? '');
if (!$token) { set_flash('error', 'Invalid reset token.'); redirect_to('forgot_password.php'); }
$stmt = $db->prepare('SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW() LIMIT 1');
$stmt->execute([$token]);
$row = $stmt->fetch();
if (!$row) { set_flash('error', 'Token is invalid or expired.'); redirect_to('forgot_password.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('reset_password.php?token=' . urlencode($token));
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 6) {
        set_flash('error', 'Password must be at least 6 characters.');
    } else {
        $db->beginTransaction();
        try {
            $up = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $up->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
            $used = $db->prepare('UPDATE password_resets SET used = 1 WHERE id = ?');
            $used->execute([$row['id']]);
            $db->commit();
            set_flash('success', 'Password reset successful. Please login.');
            redirect_to('login.php');
        } catch (Throwable $e) {
            $db->rollBack();
            set_flash('error', 'Something went wrong. Try again.');
        }
    }
}
$page_title = 'Reset Password';
require __DIR__ . '/includes/header.php';
?>
<h2>Reset Password</h2>
<form class="card-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="password" name="password" placeholder="New password" required>
    <button class="btn" type="submit">Update Password</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
