<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $unitCostInput = trim($_POST['unit_cost'] ?? '');
    $unitCost = $unitCostInput === '' ? null : filter_var($unitCostInput, FILTER_VALIDATE_FLOAT);

    if (!$productId || $productId < 1 || $quantity === false || $quantity === null || $quantity < 1 || ($unitCostInput !== '' && ($unitCost === false || $unitCost < 0))) {
        $error = 'Select a product, enter a restock quantity greater than zero and provide a valid buying price if changing it.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, name, stock, cost_price FROM products WHERE id = ? FOR UPDATE');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if (!$product) {
                throw new RuntimeException('The selected product could not be found.');
            }
            $effectiveCost = $unitCost === null ? (float)$product['cost_price'] : (float)$unitCost;
            $update = $pdo->prepare('UPDATE products SET stock = stock + ?, cost_price = ? WHERE id = ?');
            $update->execute([$quantity, $effectiveCost, $productId]);
            $log = $pdo->prepare('INSERT INTO stock_movements (product_id, movement_type, quantity, unit_cost, recorded_by, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $log->execute([$productId, 'restock', $quantity, $effectiveCost, $_SESSION['user_id'] ?? null, trim($_POST['notes'] ?? '')]);
            $pdo->commit();
            $message = htmlspecialchars($product['name']) . ' restocked successfully. Added ' . number_format($quantity) . ' units.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e instanceof RuntimeException ? $e->getMessage() : 'Restocking failed. Confirm that the stock_movements table has been created.';
        }
    }
}

$products = $pdo->query('SELECT id, name, sku, stock, cost_price FROM products ORDER BY name')->fetchAll();
$history = $pdo->query('SELECT sm.created_at, p.name, p.sku, sm.quantity, sm.unit_cost, sm.notes, u.full_name FROM stock_movements sm JOIN products p ON p.id = sm.product_id LEFT JOIN users u ON u.id = sm.recorded_by WHERE sm.movement_type = \'restock\' ORDER BY sm.created_at DESC LIMIT 50')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Restock products | Pamoja Supermarket</title><link rel="stylesheet" href="style.css?v=20261223-premium"></head><body>
<header class="topbar"><a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a><nav><a href="index.php">Dashboard</a><a href="products.php">Products</a><a class="active" href="restock.php">Restock</a><a href="pos.php">New sale</a><a href="sales.php">Sales</a><a href="analytics.php">Profit &amp; Loss</a><a href="users.php">Staff accounts</a><span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · Admin</span><a href="logout.php">Sign out</a></nav></header>
<main class="container">
<section class="welcome"><div><p class="eyebrow">INVENTORY MANAGEMENT</p><h1>Restock products</h1><p class="muted">Record new stock received from suppliers. Stock quantity will increase automatically.</p></div></section>
<?php if ($message): ?><div class="notice success"><?= $message ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<section class="panel"><h2>Record stock received</h2>
<form method="post" class="product-form product-form-prices">
<label>Product<select name="product_id" required><option value="">Select product</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name'] . ' (' . $p['sku'] . ') — Current stock: ' . $p['stock']) ?></option><?php endforeach; ?></select></label>
<label>Quantity received<input type="number" name="quantity" min="1" step="1" required placeholder="e.g. 50"></label>
<label>Buying price per unit (KSh)<input type="number" name="unit_cost" min="0" step="0.01" placeholder="Leave blank to keep current price"></label>
<label>Notes / supplier reference<input type="text" name="notes" maxlength="255" placeholder="Optional"></label>
<button class="button" type="submit">Save restock</button>
</form></section>
<section class="panel"><h2>Current stock</h2><div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Available stock</th><th>Buying price (KSh)</th></tr></thead><tbody><?php foreach ($products as $p): ?><tr><td><?= htmlspecialchars($p['name']) ?></td><td><?= htmlspecialchars($p['sku']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= number_format((float)$p['cost_price'], 2) ?></td></tr><?php endforeach; ?><?php if (!$products): ?><tr><td colspan="4">No products found.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="panel"><h2>Recent restock history</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Product</th><th>Quantity added</th><th>Buying price/unit (KSh)</th><th>Recorded by</th><th>Notes</th></tr></thead><tbody><?php foreach ($history as $h): ?><tr><td><?= htmlspecialchars($h['created_at']) ?></td><td><?= htmlspecialchars($h['name']) ?></td><td><?= (int)$h['quantity'] ?></td><td><?= number_format((float)$h['unit_cost'], 2) ?></td><td><?= htmlspecialchars($h['full_name'] ?? 'Unknown') ?></td><td><?= htmlspecialchars($h['notes'] ?? '') ?></td></tr><?php endforeach; ?><?php if (!$history): ?><tr><td colspan="6">No restock records yet.</td></tr><?php endif; ?></tbody></table></div></section>
</main></body></html>
