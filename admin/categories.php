<?php
require_once __DIR__ . '/_auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('admin/categories.php');
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($name) {
        $stmt = $db->prepare('INSERT INTO categories (id, name, description, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->execute([uuid_v4(), $name, $desc]);
        set_flash('success', 'Category added.');
    }
    redirect_to('admin/categories.php');
}
if (!empty($_GET['delete'])) {
    $id = trim($_GET['delete']);
    $stmt = $db->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    set_flash('success', 'Category deleted.');
    redirect_to('admin/categories.php');
}
$cats = $db->query('SELECT * FROM categories ORDER BY created_at DESC')->fetchAll();
$page_title = 'Manage Categories';
require __DIR__ . '/includes/admin_header.php';
?>
<h2>Categories</h2>
<form class="card-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input name="name" placeholder="Category name" required>
    <textarea name="description" placeholder="Description"></textarea>
    <button class="btn" type="submit">Add Category</button>
</form>
<br>
<div class="table-wrap">
<table>
    <tr><th>Name</th><th>Description</th><th>Action</th></tr>
    <?php foreach ($cats as $c): ?>
        <tr><td><?= e($c['name']) ?></td><td><?= e($c['description']) ?></td><td><a data-confirm="Delete category?" href="<?= e(base_url('admin/categories.php?delete=' . urlencode($c['id']))) ?>">Delete</a></td></tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
