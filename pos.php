<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin', 'cashier']);
$isCashier = (($_SESSION['role'] ?? '') === 'cashier');
$openShift = null;
if ($isCashier) {
    $shiftQ = $pdo->prepare("SELECT id, opened_at, opening_cash FROM cashier_shifts WHERE cashier_id=? AND status='Open' ORDER BY id DESC LIMIT 1");
    $shiftQ->execute([$_SESSION['user_id']]);
    $openShift = $shiftQ->fetch();
}
$products = (!$isCashier || $openShift) ? $pdo->query('SELECT id, name, sku, price, stock, image_path FROM products WHERE stock > 0 ORDER BY name')->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>New Sale | Pamoja Supermarket</title>
        <link rel="stylesheet" href="style.css?v=20261223-premium">
    </head>
    <body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Pamoja Supermarket home">
        <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo">
    </a>
    <nav>
        <a href="index.php">Dashboard</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="products.php">Products</a><?php endif; ?>
        <a href="pos.php">New sale</a>
        <a href="sales.php">Sales</a><?php if (($_SESSION['role'] ?? '') === 'cashier'): ?>
            <a href="shifts.php">My shift</a><?php endif; ?>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="analytics.php">Profit &amp; Loss

        </a>
        <a href="users.php">Staff accounts</a><?php endif; ?>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></span>
        <a href="logout.php">Sign out</a>
    </nav>
</header>
<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">CHECKOUT</p>
            <h1>New sale</h1>
            <p class="muted">Select products, enter quantities and complete payment.</p>
        </div>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a class="button secondary" href="products.php">Manage products

            </a>
            <?php endif; ?>
        </section>
<?php if ($isCashier && !$openShift): ?>
<section class="panel">
    <div class="notice error">
        <strong>Shift required.</strong> You must open a cashier shift before making sales.
    </div>
    <p>Start your shift to access the checkout screen.</p>
    <a class="button" href="shifts.php">Open my shift</a>
</section>
<?php elseif (!$products): ?>
    <section class="panel">
        <p>No products with stock are available. 
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="products.php">Add products</a>
            <?php endif; ?>
        </p>
    </section><?php else: ?>
<section class="pos-layout">
    <div class="panel">
        <h2>Available products</h2>
        <div class="barcode-entry">
            <label for="barcode-input">Scan barcode / enter product code</label>
            <div class="barcode-controls">
                <input id="barcode-input" type="text" placeholder="Scan or type barcode / SKU" autocomplete="off" autofocus aria-label="Scan or manually enter product barcode or SKU">
                <button type="button" class="button" id="add-barcode-button">Add product</button>
            </div>
            <small class="muted">Use a barcode scanner, or type the product barcode / SKU and click Add product. You can also search by product name below and select a product.

            </small>
            <p id="barcode-feedback" class="muted" role="status" aria-live="polite"></p>
        </div>
        <label class="sr-only" for="search">Search products</label>
        <input id="search" class="search" placeholder="Or search product name / SKU..." aria-label="Search products">
        <div class="product-grid" id="product-grid">
<?php foreach ($products as $p): ?>
    <button type="button" class="product-tile" data-id="<?= (int)$p['id'] ?>" data-sku="<?= htmlspecialchars($p['sku'], ENT_QUOTES) ?>" data-name="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>" data-price="<?= htmlspecialchars($p['price']) ?>" data-stock="<?= (int)$p['stock'] ?>" data-search="<?= htmlspecialchars(strtolower($p['name'].' '.$p['sku']), ENT_QUOTES) ?>"><?php if (!empty($p['image_path']) && is_file(__DIR__ . '/' . $p['image_path'])): ?><img class="pos-product-photo" src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['name']) ?>"><?php else: ?><div class="pos-product-photo photo-placeholder">No photo</div><?php endif; ?><strong><?= htmlspecialchars($p['name']) ?></strong><span>KSh <?= number_format((float)$p['price'],2) ?></span><small><?= (int)$p['stock'] ?> in stock · <?= htmlspecialchars($p['sku']) ?></small></button><?php endforeach; ?>
</div>
</div>
<div class="panel cart-panel">
    <h2>Current cart</h2>
    <div id="cart-items" class="cart-items">
        <p class="muted">Choose a product to add it to the cart.</p>
    </div>
    <div class="total-row">
        <span>Total</span>
        <strong id="cart-total">KSh 0.00</strong>
    </div>
<form method="post" action="checkout.php" id="checkout-form">
    <input type="hidden" name="cart" id="cart-data">
    <label>Amount paid (KSh)
        <input type="number" name="amount_paid" id="amount-paid" min="0" step="0.01" required>
    </label>
    <label>Payment method
        <select name="payment_method">
            <option>Cash</option>
            <option>M-Pesa</option>
            <option>Card</option>
        </select>
    </label>
    <button class="button full" type="submit" id="checkout-button" disabled>Complete sale</button></form>
</div>
</section><?php endif; ?>
</main>
<script src="pos.js"></script>
</body>
</html>
