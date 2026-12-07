<?php
require_once __DIR__ . '/config/db.php';

$categoryId = (int)($_GET['category'] ?? 0);
$search = trim((string)($_GET['q'] ?? ''));

$categories = $conn->query('SELECT * FROM categories ORDER BY name ASC')->fetch_all(MYSQLI_ASSOC);

$sql = 'SELECT p.*, c.name AS category_name
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id';
$params = [];
$types = '';
$where = [];

if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
    $types .= 'i';
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.is_top_sale DESC, p.id DESC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'TechNova Store | Home';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($categoryId === 0 && $search === ''): ?>
<div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        <div class="carousel-item active">
            <img src="assets/images/tablet.jpg" class="d-block w-100 hero-img" alt="Tablets">
            <div class="carousel-caption d-none d-md-block bg-light text-dark rounded p-3 opacity-75">
                <h5 class="fw-bold">SlatePad Air + Stylus</h5>
                <p class="mb-2">Up to 20% discount for university students.</p>
                <a href="index.php?category=2" class="btn btn-primary btn-sm">Shop Tablets</a>
            </div>
        </div>
        <div class="carousel-item">
            <img src="assets/images/BG.jpg" class="d-block w-100 hero-img" alt="Laptops">
            <div class="carousel-caption d-none d-md-block bg-light text-dark rounded p-3 opacity-75">
                <h5 class="fw-bold">Ultrabooks &amp; Laptops</h5>
                <p class="mb-2">Built for coding, projects, and daily study.</p>
                <a href="index.php?category=1" class="btn btn-primary btn-sm">Shop Laptops</a>
            </div>
        </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>
<?php endif; ?>

<div class="container my-4">
    <div class="row g-4">
        <div class="col-12 col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="text-center fw-bold">Categories</h5>
                    <hr>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0">
                            <a href="index.php" class="text-decoration-none <?php echo $categoryId === 0 ? 'fw-bold text-primary' : 'text-dark'; ?>">
                                All Products
                            </a>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                            <li class="list-group-item px-0">
                                <a href="index.php?category=<?php echo (int)$cat['id']; ?>"
                                   class="text-decoration-none <?php echo $categoryId === (int)$cat['id'] ? 'fw-bold text-primary' : 'text-dark'; ?>">
                                    <?php echo e($cat['name']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-9">
            <div class="card shadow-sm mb-3">
                <div class="card-body py-2 d-flex justify-content-between align-items-center">
                    <h4 class="fw-bold mb-0">
                        <?php echo ($categoryId > 0 || $search !== '') ? 'Filtered Products' : 'Store Products'; ?>
                    </h4>
                    <?php if ($categoryId > 0 || $search !== ''): ?>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="alert alert-info">No products found.</div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($products as $p): ?>
                        <?php
                        $price = (float)$p['price'];
                        $discount = (int)$p['discount'];
                        $final = finalPrice($price, $discount);
                        ?>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <img src="<?php echo e($p['image']); ?>" class="card-img-top card-img-box border-bottom" alt="<?php echo e($p['name']); ?>">
                                <div class="card-body d-flex flex-column text-center">
                                    <h6 class="fw-bold mb-1"><?php echo e($p['name']); ?></h6>
                                    <small class="text-muted mb-2"><?php echo e($p['category_name']); ?></small>
                                    <div class="mb-2">
                                        <span class="badge bg-success">$<?php echo number_format($final, 2); ?></span>
                                        <?php if ($discount > 0): ?>
                                            <span class="badge bg-danger">-<?php echo $discount; ?>%</span>
                                        <?php endif; ?>
                                        <?php if ((int)$p['is_top_sale'] === 1): ?>
                                            <span class="badge bg-primary">Top Sale</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="small text-muted flex-grow-1"><?php echo e($p['description']); ?></p>
                                    <div class="d-flex justify-content-center gap-2 mt-2">
                                        <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline-secondary btn-sm">Details</a>
                                        <?php if ((int)$p['stock'] > 0): ?>
                                            <form action="cart.php" method="post">
                                                <input type="hidden" name="action" value="add">
                                                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm">Add to Cart</button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled>Out of Stock</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
