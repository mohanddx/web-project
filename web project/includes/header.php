<?php
$pageTitle = $pageTitle ?? 'TechNova Store';
$search = $search ?? '';
$navCategories = $conn->query('SELECT * FROM categories ORDER BY name ASC')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
    <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="index.php">
            <img src="assets/images/bird-colorful-logo.jpg" width="42" height="42" class="rounded-circle" alt="Logo">
            <span>TechNova</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Categories</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="index.php">All Products</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($navCategories as $c): ?>
                            <li><a class="dropdown-item" href="index.php?category=<?php echo (int)$c['id']; ?>"><?php echo e($c['name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="orders.php">My Orders</a></li>
                <?php endif; ?>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link text-danger fw-semibold" href="admin.php">Admin Panel</a></li>
                <?php endif; ?>
            </ul>

            <form class="d-flex me-lg-3 mb-2 mb-lg-0" action="index.php" method="get">
                <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Search..." value="<?php echo e($search); ?>">
                <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
            </form>

            <ul class="navbar-nav align-items-lg-center gap-2">
                <li class="nav-item">
                    <a class="btn btn-outline-success btn-sm" href="cart.php">
                        Cart <span class="badge bg-success"><?php echo cartCount(); ?></span>
                    </a>
                </li>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <span class="nav-link fw-semibold mb-0">Hi, <?php echo e($_SESSION['username']); ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-danger btn-sm" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main>
<?php if (!empty($_SESSION['msg'])): ?>
    <div class="container mt-3">
        <div class="alert alert-<?php echo e($_SESSION['msg_type'] ?? 'info'); ?> alert-dismissible fade show">
            <?php echo e($_SESSION['msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    <?php unset($_SESSION['msg'], $_SESSION['msg_type']); ?>
<?php endif; ?>
