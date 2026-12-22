<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $buyingPrice = filter_var($_POST['cost_price'] ?? null, FILTER_VALIDATE_FLOAT);
    $sellingPrice = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $expiryDate = trim($_POST['expiry_date'] ?? '');
    if ($expiryDate !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $expiryDate);
        if (!$date || $date->format('Y-m-d') !== $expiryDate) { $expiryDate = false; }
    } else { $expiryDate = null; }

    $validPrices = $buyingPrice !== false && $buyingPrice !== null && $buyingPrice >= 0
        && $sellingPrice !== false && $sellingPrice !== null && $sellingPrice >= 0;

    if ($name === '' || $sku === '' || !$validPrices || $expiryDate === false) {
        $error = 'Enter the product name, SKU, valid buying price, valid selling price and a valid expiry date.';
    } elseif ($action === 'update') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $error = 'Invalid product selected.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE products SET name = ?, sku = ?, cost_price = ?, price = ?, expiry_date = ? WHERE id = ?');
                $stmt->execute([$name, $sku, $buyingPrice, $sellingPrice, $expiryDate, $id]);
                $message = 'Product, prices and expiry date updated successfully.';
            } catch (PDOException $e) {
                $error = 'Could not update product. Confirm that the SKU is unique.';
            }
        }
    } else {
        $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
        if ($stock === false || $stock === null || $stock < 0) {
            $error = 'Enter a valid opening stock quantity.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO products (name, sku, cost_price, price, stock, expiry_date) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $sku, $buyingPrice, $sellingPrice, $stock, $expiryDate]);
                $message = 'Product added successfully with buying, selling prices and expiry date.';
            } catch (PDOException $e) {
                $error = 'Could not add product. Confirm that the SKU is unique.';
            }
        }
    }
}

$products = $pdo->query('SELECT id, name, sku, cost_price, price, stock, expiry_date FROM products ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Products | Pamoja Supermarket</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a>
    <nav>
        <a href="index.php">Dashboard</a>
        <a class="active" href="products.php">Products</a>
        <a href="restock.php">Restock</a>
        <a href="pos.php">New sale</a>
        <a href="sales.php">Sales</a>
        <a href="analytics.php">Profit &amp; Loss</a>
        <a href="users.php">Staff accounts</a>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></span>
        <a href="logout.php">Sign out</a>
    </nav>
</header>

<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">INVENTORY MANAGEMENT</p>
            <h1>Products</h1>
            <p class="muted">Add products and manage their buying and selling prices.</p>
        </div>
        <a class="button secondary" href="pos.php">Open POS</a>
    </section>

    <?php if ($message): ?><div class="notice success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <section class="panel">
        <h2>Add new product</h2>
        <form method="post" class="product-form product-form-prices">
            <input type="hidden" name="action" value="add">
            <label>Product name<input name="name" required maxlength="150" placeholder="e.g. Maize Flour 2kg"></label>
            <label>SKU / Code<input name="sku" required maxlength="60" placeholder="e.g. SKU101"></label>
            <label>Buying price (KSh)<input name="cost_price" type="number" min="0" step="0.01" required placeholder="0.00"></label>
            <label>Selling price (KSh)<input name="price" type="number" min="0" step="0.01" required placeholder="0.00"></label>
            <label>Opening stock<input name="stock" type="number" min="0" step="1" required placeholder="0"></label>
            <label>Expiry date (optional)<input name="expiry_date" type="date"></label>
            <button class="button" type="submit">Add product</button>
        </form>
    </section>

    <section class="panel">
        <h2>Product list</h2>
        <p class="muted">Edit product details, prices and expiry dates directly below, then select Save changes. Leave the expiry date blank if it does not apply.</p>
        <div class="table-wrap">
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Product name</th>
                        <th>SKU / Code</th>
                        <th>Buying price (KSh)</th>
                        <th>Selling price (KSh)</th>
                        <th>Expiry date</th>
                        <th class="right">Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <form id="product-<?= (int)$p['id'] ?>" method="post">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        </form>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Product name" name="name" value="<?= htmlspecialchars($p['name']) ?>" required maxlength="150"></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="SKU or code" name="sku" value="<?= htmlspecialchars($p['sku']) ?>" required maxlength="60"></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Buying price in KSh" name="cost_price" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string)$p['cost_price']) ?>" required></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Selling price in KSh" name="price" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string)$p['price']) ?>" required></td>
                        <td><input form="product-<?= (int)$p['id'] ?>" aria-label="Product expiry date" name="expiry_date" type="date" value="<?= htmlspecialchars((string)($p['expiry_date'] ?? '')) ?>"></td>
                        <td class="right"><?= (int)$p['stock'] ?></td>
                        <td><button class="button" form="product-<?= (int)$p['id'] ?>" type="submit">Save changes</button></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?><tr><td colspan="7">No products have been added yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
