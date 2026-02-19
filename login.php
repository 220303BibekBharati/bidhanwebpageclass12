<?php
require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('login.php');
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === 'admin' && $password === 'admin') {
        unset($_SESSION['user_id']);
        $_SESSION['is_admin_logged_in'] = true;
        set_flash('success', 'Welcome admin.');
        redirect_to('admin/dashboard.php');
    }

    $email = strtolower($identifier);
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        unset($_SESSION['is_admin_logged_in']);
        $_SESSION['user_id'] = $user['id'];

        if ($user['role'] === 'admin') {
            set_flash('success', 'Welcome back admin, ' . $user['full_name'] . '!');
            redirect_to('admin/dashboard.php');
        }

        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect_to('index.php');
    }

    set_flash('error', 'Invalid credentials.');
}

$page_title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<h2>Login (User / Admin)</h2>
<form class="card-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="text" name="identifier" placeholder="Email or admin ID" required>
    <input type="password" name="password" placeholder="Password" required>
    <button class="btn" type="submit">Login</button>
    <p><a href="<?= e(base_url('forgot_password.php')) ?>">Forgot password?</a></p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
