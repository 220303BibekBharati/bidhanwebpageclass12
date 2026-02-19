<?php
require_once __DIR__ . '/_auth.php';

$categories = get_categories($db);
$brandsByCategoryId = [];
foreach ($categories as $cat) {
    $name = strtolower((string)$cat['name']);
    if (strpos($name, 'mobile') !== false || strpos($name, 'phone') !== false) {
        $brandsByCategoryId[$cat['id']] = ['iPhone', 'Samsung', 'OnePlus'];
    } elseif (strpos($name, 'laptop') !== false || strpos($name, 'notebook') !== false) {
        $brandsByCategoryId[$cat['id']] = ['Lenovo', 'MacBook', 'HP', 'Dell'];
    } elseif (strpos($name, 'tv') !== false || strpos($name, 'television') !== false) {
        $brandsByCategoryId[$cat['id']] = ['Sony', 'Samsung', 'LG'];
    } else {
        $brandsByCategoryId[$cat['id']] = ['Audio', 'Accessories', 'Wearables'];
    }
}

function is_valid_image_upload(array $file): bool {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return false;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $mime = mime_content_type($file['tmp_name']);
    return in_array($mime, $allowed, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensure_csrf_or_redirect('admin/products.php');
    $name = trim($_POST['name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $brandCustom = trim($_POST['brand_custom'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category_id = trim($_POST['category_id'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $featured = isset($_POST['is_featured']) ? 1 : 0;

    if ($brand === '__custom__') {
        $brand = $brandCustom;
    }

    if (isset($_FILES['image_file']) && is_valid_image_upload($_FILES['image_file'])) {
        $uploadDirFs = __DIR__ . '/../assets/uploads';
        if (!is_dir($uploadDirFs)) {
            mkdir($uploadDirFs, 0777, true);
        }

        $originalName = $_FILES['image_file']['name'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $safeExt = $ext ?: 'jpg';
        $fileName = 'product_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
        $targetFs = $uploadDirFs . '/' . $fileName;

        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $targetFs)) {
            $image_url = base_url('assets/uploads/' . $fileName);
        }
    }

    if ($image_url === '') {
        $image_url = 'https://images.unsplash.com/photo-1518770660439-4636190af475?w=800';
    }

    if ($name && $category_id && $price > 0 && $brand !== '') {
        $stmt = $db->prepare('INSERT INTO products (id, category_id, brand, name, description, price, image_url, is_featured, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([uuid_v4(), $category_id, $brand, $name, $desc, $price, $image_url, $featured]);
        set_flash('success', 'Product added.');
    } else {
        set_flash('error', 'Name, category, brand and price are required.');
    }

    redirect_to('admin/products.php');
}

if (!empty($_GET['delete'])) {
    $id = trim($_GET['delete']);
    $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);
    set_flash('success', 'Product deleted.');
    redirect_to('admin/products.php');
}

$products = $db->query('SELECT p.*, c.name category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC')->fetchAll();
$page_title = 'Manage Products';
require __DIR__ . '/includes/admin_header.php';
?>
<h2>Products</h2>
<form class="card-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input name="name" placeholder="Product name" required>
    <select name="category_id" id="category_select" required>
        <option value="">Select category</option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="brand" id="brand_select" required>
        <option value="">Select brand</option>
    </select>
    <input name="brand_custom" id="brand_custom" placeholder="Custom brand name" style="display:none;">
    <textarea name="description" placeholder="Description"></textarea>
    <input type="number" step="0.01" name="price" placeholder="Price" required>
    <input name="image_url" placeholder="Image URL (optional)">
    <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,.gif">
    <label><input type="checkbox" name="is_featured" value="1" style="width:auto;"> Featured</label>
    <button class="btn" type="submit">Add Product</button>
</form>
<script>
(function () {
    const categorySelect = document.getElementById('category_select');
    const brandSelect = document.getElementById('brand_select');
    const customInput = document.getElementById('brand_custom');
    const brandsByCategory = <?= json_encode($brandsByCategoryId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function fillBrands(categoryId) {
        const brands = brandsByCategory[categoryId] || [];
        brandSelect.innerHTML = '<option value=\"\">Select brand</option>';
        brands.forEach(function (brand) {
            const opt = document.createElement('option');
            opt.value = brand;
            opt.textContent = brand;
            brandSelect.appendChild(opt);
        });
        const customOpt = document.createElement('option');
        customOpt.value = '__custom__';
        customOpt.textContent = 'Other (Custom)';
        brandSelect.appendChild(customOpt);
    }

    function toggleCustomBrand() {
        const isCustom = brandSelect.value === '__custom__';
        customInput.style.display = isCustom ? 'block' : 'none';
        customInput.required = isCustom;
    }

    categorySelect.addEventListener('change', function () {
        fillBrands(categorySelect.value);
        toggleCustomBrand();
    });

    brandSelect.addEventListener('change', toggleCustomBrand);
})();
</script>
<br>
<div class="table-wrap">
<table>
    <tr><th>Name</th><th>Brand</th><th>Category</th><th>Price</th><th>Featured</th><th>Action</th></tr>
    <?php foreach ($products as $p): ?>
        <tr><td><?= e($p['name']) ?></td><td><?= e($p['brand'] ?? '') ?></td><td><?= e($p['category_name']) ?></td><td>$<?= number_format((float)$p['price'], 2) ?></td><td><?= $p['is_featured'] ? 'Yes' : 'No' ?></td><td><a data-confirm="Delete product?" href="<?= e(base_url('admin/products.php?delete=' . urlencode($p['id']))) ?>">Delete</a></td></tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
