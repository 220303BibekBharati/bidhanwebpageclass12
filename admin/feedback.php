<?php
require_once __DIR__ . '/_auth.php';

$feedbackRows = $db->query('
    SELECT f.*, u.full_name AS user_name
    FROM customer_feedback f
    LEFT JOIN users u ON u.id = f.user_id
    ORDER BY f.created_at DESC
')->fetchAll();

$page_title = 'Customer Feedback';
require __DIR__ . '/includes/admin_header.php';
?>
<h2>Customer Feedback</h2>
<div class="table-wrap">
<table>
    <tr><th>Name</th><th>Email</th><th>Message</th><th>User Account</th><th>Date</th></tr>
    <?php foreach ($feedbackRows as $row): ?>
        <tr>
            <td><?= e($row['name']) ?></td>
            <td><?= e($row['email']) ?></td>
            <td><?= e($row['message']) ?></td>
            <td><?= e($row['user_name'] ?? 'Guest') ?></td>
            <td><?= e($row['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
