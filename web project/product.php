<?php
require_once __DIR__ . '/config/db.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.id = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

$pageTitle = $product ? $product['name'] : 'Product Not Found';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <?php if (!$product): ?>
        <div class="alert alert-warning">
            Product not found. <a href="index.php" class="alert-link">Back to store</a>.
        </div>
    <?php else: ?>
        <?php $final = finalPrice((float)$product['price'], (int)$product['discount']); ?>
        <div class="card shadow-sm">
            <div class="row g-0 align-items-center">
                <div class="col-12 col-md-5 p-3 text-center border-end">
                    <img src="<?php echo e($product['image']); ?>" class="img-fluid rounded" style="max-height: 360px;" alt="<?php echo e($product['name']); ?>">
                </div>
                <div class="col-12 col-md-7">
                    <div class="card-body p-4">
                        <span class="badge bg-secondary mb-2"><?php echo e($product['category_name']); ?></span>
                        <h2 class="fw-bold"><?php echo e($product['name']); ?></h2>
                        <div class="my-3">
                            <span class="fs-3 fw-bold text-success">$<?php echo number_format($final, 2); ?></span>
                            <?php if ((int)$product['discount'] > 0): ?>
                                <span class="text-muted text-decoration-line-through ms-2">$<?php echo number_format((float)$product['price'], 2); ?></span>
                                <span class="badge bg-danger ms-2">-<?php echo (int)$product['discount']; ?>%</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted"><?php echo e($product['description']); ?></p>
                        <p>
                            <strong>Stock:</strong>
                            <?php echo (int)$product['stock'] > 0 ? (int)$product['stock'] . ' available' : 'Out of stock'; ?>
                        </p>
                        <?php if ((int)$product['stock'] > 0): ?>
                            <form action="cart.php" method="post" class="d-flex align-items-center gap-2">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                <input type="number" name="quantity" value="1" min="1" max="<?php echo (int)$product['stock']; ?>" class="form-control" style="width: 85px;">
                                <button type="submit" class="btn btn-success">Add to Cart</button>
                                <a href="index.php" class="btn btn-outline-secondary">Back</a>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
