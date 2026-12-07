<?php
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$stmt = $conn->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <h2 class="fw-bold mb-3">My Orders</h2>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info">You have no orders yet. <a href="index.php" class="alert-link">Shop now</a>.</div>
    <?php else: ?>
        <?php foreach ($orders as $ord): ?>
            <?php
            $oid = (int)$ord['id'];
            $itStmt = $conn->prepare(
                'SELECT oi.quantity, oi.unit_price, p.name
                 FROM order_items oi
                 INNER JOIN products p ON p.id = oi.product_id
                 WHERE oi.order_id = ?'
            );
            $itStmt->bind_param('i', $oid);
            $itStmt->execute();
            $items = $itStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $itStmt->close();
            ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span><strong>Order #<?php echo $oid; ?></strong> &mdash; <small class="text-muted"><?php echo e($ord['created_at']); ?></small></span>
                    <div>
                        <span class="badge bg-primary text-uppercase"><?php echo e($ord['status']); ?></span>
                        <span class="fw-bold text-success ms-2">$<?php echo number_format((float)$ord['total_amount'], 2); ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">
                        Address: <?php echo e($ord['address']); ?> | Phone: <?php echo e($ord['phone']); ?>
                    </p>
                    <ul class="mb-0 small">
                        <?php foreach ($items as $it): ?>
                            <li><?php echo e($it['name']); ?> &times; <?php echo (int)$it['quantity']; ?> ($<?php echo number_format((float)$it['unit_price'], 2); ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
