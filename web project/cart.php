<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    if ($action === 'add' && $pid > 0) {
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + $qty;
        $_SESSION['msg'] = 'Product added to cart.';
        $_SESSION['msg_type'] = 'success';
        header('Location: cart.php');
        exit;
    }

    if ($action === 'update' && $pid > 0) {
        $_SESSION['cart'][$pid] = $qty;
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove' && $pid > 0) {
        unset($_SESSION['cart'][$pid]);
        header('Location: cart.php');
        exit;
    }

    if ($action === 'checkout') {
        if (empty($_SESSION['user_id'])) {
            $_SESSION['msg'] = 'Please login first to complete your order.';
            $_SESSION['msg_type'] = 'warning';
            header('Location: login.php');
            exit;
        }

        $name = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || $phone === '' || $address === '') {
            $_SESSION['msg'] = 'Please fill in your name, phone, and address.';
            $_SESSION['msg_type'] = 'danger';
            header('Location: cart.php');
            exit;
        }

        if (!empty($_SESSION['cart'])) {
            $ids = array_map('intval', array_keys($_SESSION['cart']));
            $in = implode(',', $ids);
            $rows = $conn->query("SELECT id, price, discount, stock FROM products WHERE id IN ($in)")->fetch_all(MYSQLI_ASSOC);

            $total = 0;
            $validItems = [];
            foreach ($rows as $row) {
                $id = (int)$row['id'];
                $orderQty = min((int)$row['stock'], (int)$_SESSION['cart'][$id]);
                if ($orderQty > 0) {
                    $unitPrice = finalPrice((float)$row['price'], (int)$row['discount']);
                    $total += $unitPrice * $orderQty;
                    $validItems[] = ['id' => $id, 'qty' => $orderQty, 'price' => $unitPrice];
                }
            }

            if (!empty($validItems)) {
                $userId = (int)$_SESSION['user_id'];
                $stmt = $conn->prepare('INSERT INTO orders (user_id, customer_name, phone, address, total_amount) VALUES (?, ?, ?, ?, ?)');
                $stmt->bind_param('isssd', $userId, $name, $phone, $address, $total);
                $stmt->execute();
                $orderId = (int)$conn->insert_id;
                $stmt->close();

                $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
                $stockStmt = $conn->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
                foreach ($validItems as $vi) {
                    $itemStmt->bind_param('iiid', $orderId, $vi['id'], $vi['qty'], $vi['price']);
                    $itemStmt->execute();
                    $stockStmt->bind_param('ii', $vi['qty'], $vi['id']);
                    $stockStmt->execute();
                }
                $itemStmt->close();
                $stockStmt->close();

                $_SESSION['cart'] = [];
                $_SESSION['msg'] = "Order #$orderId placed successfully! (Cash on Delivery)";
                $_SESSION['msg_type'] = 'success';
                header('Location: orders.php');
                exit;
            }
        }
    }
}

// Fetch cart products from database
$cartItems = [];
$cartTotal = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $in = implode(',', $ids);
    $rows = $conn->query("SELECT * FROM products WHERE id IN ($in)")->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $r) {
        $id = (int)$r['id'];
        $qty = (int)($_SESSION['cart'][$id] ?? 1);
        $unit = finalPrice((float)$r['price'], (int)$r['discount']);
        $sub = $unit * $qty;
        $cartTotal += $sub;
        $cartItems[] = ['product' => $r, 'qty' => $qty, 'unit' => $unit, 'sub' => $sub];
    }
}

$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <h2 class="fw-bold mb-3">Shopping Cart</h2>

    <?php if (empty($cartItems)): ?>
        <div class="alert alert-info">
            Your cart is empty. <a href="index.php" class="alert-link">Browse products</a>.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th style="width: 150px;">Qty</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): ?>
                                    <?php $p = $item['product']; ?>
                                    <tr>
                                        <td><?php echo e($p['name']); ?></td>
                                        <td>$<?php echo number_format($item['unit'], 2); ?></td>
                                        <td>
                                            <form action="cart.php" method="post" class="d-flex gap-1">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                                <input type="number" name="quantity" value="<?php echo $item['qty']; ?>" min="1" max="<?php echo (int)$p['stock']; ?>" class="form-control form-control-sm">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Ok</button>
                                            </form>
                                        </td>
                                        <td class="fw-bold text-success">$<?php echo number_format($item['sub'], 2); ?></td>
                                        <td>
                                            <form action="cart.php" method="post">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">X</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white text-end fw-bold fs-5">
                        Total: <span class="text-success">$<?php echo number_format($cartTotal, 2); ?></span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-bold">Checkout (Cash on Delivery)</div>
                    <div class="card-body">
                        <?php if (empty($_SESSION['user_id'])): ?>
                            <p class="small text-muted">Please login to confirm your order.</p>
                            <a href="login.php" class="btn btn-primary w-100">Login to Checkout</a>
                        <?php else: ?>
                            <form action="cart.php" method="post">
                                <input type="hidden" name="action" value="checkout">
                                <div class="mb-2">
                                    <label class="form-label small">Full Name</label>
                                    <input type="text" name="customer_name" class="form-control form-control-sm" value="<?php echo e($_SESSION['username']); ?>" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">Phone</label>
                                    <input type="text" name="phone" class="form-control form-control-sm" placeholder="010..." required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Address</label>
                                    <textarea name="address" rows="2" class="form-control form-control-sm" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-success w-100">Confirm Order</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
