<?php
require_once __DIR__ . '/includes/init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('register.php');
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || strlen($password) < 6) {
        set_flash('error', 'Name, email, and password (min 6 chars) are required.');
    } else {
        $exists = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            set_flash('error', 'Email already registered.');
        } else {
            $stmt = $db->prepare('INSERT INTO users (id, full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $stmt->execute([uuid_v4(), $name, $email, password_hash($password, PASSWORD_DEFAULT), 'user']);
            set_flash('success', 'Registration successful. Please login.');
            redirect_to('login.php');
        }
    }
}
$page_title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<h2>Create Account</h2>
<form class="card-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="text" name="name" placeholder="Full name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button class="btn" type="submit">Register</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
