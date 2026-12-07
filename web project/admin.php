<?php
require_once __DIR__ . '/config/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_product') {
        $catId = (int)($_POST['category_id'] ?? 1);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $discount = (int)($_POST['discount'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $image = $_POST['image'] ?? 'assets/images/notebook.jpg';
        $isTop = isset($_POST['is_top_sale']) ? 1 : 0;

        if ($name !== '' && $price > 0) {
            $stmt = $conn->prepare('INSERT INTO products (category_id, name, description, price, discount, stock, image, is_top_sale) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('issdiisi', $catId, $name, $desc, $price, $discount, $stock, $image, $isTop);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = 'Product added successfully.';
            $_SESSION['msg_type'] = 'success';
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete_product') {
        $pid = (int)($_POST['product_id'] ?? 0);
        try {
            $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
            $stmt->bind_param('i', $pid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = 'Product deleted.';
            $_SESSION['msg_type'] = 'info';
        } catch (mysqli_sql_exception $e) {
            $_SESSION['msg'] = 'Cannot delete product because it exists in a customer order.';
            $_SESSION['msg_type'] = 'warning';
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'update_order') {
        $oid = (int)($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? 'pending';
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $oid);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "Order #$oid updated.";
        $_SESSION['msg_type'] = 'success';
        header('Location: admin.php');
        exit;
    }
}

$categories = $conn->query('SELECT * FROM categories ORDER BY name ASC')->fetch_all(MYSQLI_ASSOC);
$products = $conn->query('SELECT p.*, c.name AS category_name FROM products p INNER JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetch_all(MYSQLI_ASSOC);
$orders = $conn->query('SELECT * FROM orders ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Admin Panel';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <h2 class="fw-bold mb-4">Admin Panel</h2>

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Add New Product</div>
                <div class="card-body">
                    <form action="admin.php" method="post">
                        <input type="hidden" name="action" value="add_product">
                        <div class="mb-2">
                            <label class="form-label small">Name</label>
                            <input type="text" name="name" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Category</label>
                            <select name="category_id" class="form-select form-select-sm">
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4">
                                <label class="form-label small">Price</label>
                                <input type="number" step="0.01" name="price" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Discount %</label>
                                <input type="number" name="discount" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Stock</label>
                                <input type="number" name="stock" value="10" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Image</label>
                            <select name="image" class="form-select form-select-sm">
                                <option value="assets/images/notebook.jpg">Laptop (notebook.jpg)</option>
                                <option value="assets/images/shopping.jpg">HP Laptop (shopping.jpg)</option>
                                <option value="assets/images/tablet.jpg">Tablet (tablet.jpg)</option>
                                <option value="assets/images/keyboard.jpg">Keyboard (keyboard.jpg)</option>
                                <option value="assets/images/lap-bag-.jpg">Bag (lap-bag-.jpg)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Description</label>
                            <textarea name="description" rows="2" class="form-control form-control-sm" required></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_top_sale" id="topSale">
                            <label class="form-check-label small" for="topSale">Top Sale</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add Product</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Products (<?php echo count($products); ?>)</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><?php echo e($p['name']); ?></td>
                                    <td><?php echo e($p['category_name']); ?></td>
                                    <td>$<?php echo number_format((float)$p['price'], 2); ?></td>
                                    <td><?php echo (int)$p['stock']; ?></td>
                                    <td class="text-end">
                                        <form action="admin.php" method="post" class="d-inline">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Customer Orders (<?php echo count($orders); ?>)</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td>#<?php echo (int)$o['id']; ?></td>
                                    <td><?php echo e($o['customer_name']); ?> <small class="text-muted">(<?php echo e($o['phone']); ?>)</small></td>
                                    <td>$<?php echo number_format((float)$o['total_amount'], 2); ?></td>
                                    <td>
                                        <form action="admin.php" method="post" class="d-flex gap-1">
                                            <input type="hidden" name="action" value="update_order">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$o['id']; ?>">
                                            <select name="status" class="form-select form-select-sm">
                                                <?php foreach (['pending', 'confirmed', 'shipped', 'cancelled'] as $st): ?>
                                                    <option value="<?php echo $st; ?>" <?php echo $o['status'] === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
