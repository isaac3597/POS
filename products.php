<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    if ($name === '' || $sku === '' || $price === false || $price < 0 || $stock === false || $stock < 0) {
        $error = 'Enter a valid product name, SKU, price and stock quantity.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO products (name, sku, price, stock) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $sku, $price, $stock]);
            $message = 'Product added successfully.';
        } catch (PDOException $e) {
            $error = 'Could not add product. Check that the SKU is unique.';
        }
    }
}
$products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Products | Pamoja Supermarket</title><link rel="stylesheet" href="style.css"></head><body>
<header class="topbar"><a class="brand" href="index.php">Pamoja<span> Supermarket</span></a><nav>
        <a href="index.php">Dashboard</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="products.php">Products</a><?php endif; ?>
        <a href="pos.php">New sale</a><a href="sales.php">Sales</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="analytics.php">Profit &amp; Loss</a><a href="users.php">Staff accounts</a><?php endif; ?>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></span>
        <a href="logout.php">Sign out</a>
    </nav></header>
<main class="container"><section class="welcome"><div><p class="eyebrow">INVENTORY</p><h1>Products</h1><p class="muted">Add products and maintain stock levels.</p></div><a class="button secondary" href="pos.php">Open POS</a></section>
<?php if ($message): ?><div class="notice success"><?= htmlspecialchars($message) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<section class="panel"><h2>Add product</h2><form method="post" class="product-form"><label>Product name<input name="name" required maxlength="150"></label><label>SKU / Code<input name="sku" required maxlength="60"></label><label>Price (KSh)<input name="price" type="number" min="0" step="0.01" required></label><label>Opening stock<input name="stock" type="number" min="0" step="1" required></label><button class="button" type="submit">Add product</button></form></section>
<section class="panel"><h2>Product list</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>SKU</th><th class="right">Price</th><th class="right">Stock</th></tr></thead><tbody><?php foreach ($products as $p): ?><tr><td><?= htmlspecialchars($p['name']) ?></td><td><?= htmlspecialchars($p['sku']) ?></td><td class="right">KSh <?= number_format((float)$p['price'],2) ?></td><td class="right"><?= (int)$p['stock'] ?></td></tr><?php endforeach; ?></tbody></table></div></section></main></body></html>
