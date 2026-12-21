<?php
require_once 'config.php';
require_once 'auth.php';
require_login();

$products = $pdo->query("SELECT id, name, sku, price, stock FROM products ORDER BY name")->fetchAll();
$recentSales = $pdo->query("SELECT id, total, payment_method, created_at FROM sales ORDER BY id DESC LIMIT 8")->fetchAll();
$today = $pdo->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$lowStock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pamoja Supermarket | Dashboard</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a>
    <nav>
        <a href="index.php">Dashboard</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="products.php">Products</a><a href="restock.php">Restock</a><?php endif; ?>
        <a href="pos.php">New sale</a><a href="sales.php">Sales</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="analytics.php">Profit &amp; Loss</a><a href="users.php">Staff accounts</a><?php endif; ?>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></span>
        <a href="logout.php">Sign out</a>
    </nav>
</header>
<main class="container">
    <section class="welcome">
        <div><p class="eyebrow">POINT OF SALE</p><h1>Sales dashboard</h1><p class="muted">Manage products, process transactions and monitor sales.</p></div>
        <a class="button" href="pos.php">＋ New sale</a>
    </section>
    <section class="stats">
        <article class="stat"><span>Sales today</span><strong>KSh <?= number_format((float)$today, 2) ?></strong></article>
        <article class="stat"><span>Products</span><strong><?= (int)$productCount ?></strong></article>
        <article class="stat"><span>Low-stock products</span><strong><?= (int)$lowStock ?></strong></article>
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Recent sales</h2><a href="sales.php">View all</a></div>
        <?php if (!$recentSales): ?><p class="muted">No sales have been recorded yet.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Date</th><th>Payment</th><th class="right">Total</th></tr></thead><tbody>
        <?php foreach ($recentSales as $sale): ?>
        <tr><td>#<?= (int)$sale['id'] ?></td><td><?= htmlspecialchars($sale['created_at']) ?></td><td><?= htmlspecialchars($sale['payment_method']) ?></td><td class="right">KSh <?= number_format((float)$sale['total'],2) ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
</main>
</body>
</html>
