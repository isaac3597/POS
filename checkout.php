<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin', 'cashier']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pos.php'); exit;
}
$cart = json_decode($_POST['cart'] ?? '[]', true);
$amountPaid = filter_var($_POST['amount_paid'] ?? null, FILTER_VALIDATE_FLOAT);
$paymentMethod = $_POST['payment_method'] ?? 'Cash';
$allowedMethods = ['Cash', 'M-Pesa', 'Card'];

if (!is_array($cart) || !$cart || $amountPaid === false || $amountPaid < 0 || !in_array($paymentMethod, $allowedMethods, true)) {
    exit('Invalid checkout information. <a href="pos.php">Return to POS</a>');
}
// Cashiers must have an open shift. Enforce this on the server as well as the POS screen.
$openShift = null;
if (($_SESSION['role'] ?? '') === 'cashier') {
    $shiftQ = $pdo->prepare("SELECT id FROM cashier_shifts WHERE cashier_id=? AND status='Open' ORDER BY id DESC LIMIT 1");
    $shiftQ->execute([$_SESSION['user_id']]);
    $openShift = $shiftQ->fetchColumn();
    if (!$openShift) {
        header('Location: shifts.php?required=1');
        exit;
    }
}
try {
    $pdo->beginTransaction();
    $items = [];
    $total = 0.0;
    $getProduct = $pdo->prepare('SELECT id, name, price, cost_price, stock, expiry_date FROM products WHERE id = ? FOR UPDATE');
    foreach ($cart as $entry) {
        $id = filter_var($entry['id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($entry['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$quantity || $quantity < 1) throw new RuntimeException('Invalid product or quantity.');
        $getProduct->execute([$id]);
        $product = $getProduct->fetch();
        if (!$product || $product['stock'] < $quantity) throw new RuntimeException('Insufficient stock for one or more products.');
        // Validate sellable stock against expiry dates while holding the product row lock.
        $batchCheck = $pdo->prepare('SELECT COUNT(*) batch_count, COALESCE(SUM(CASE WHEN expiry_date IS NULL OR expiry_date>=CURDATE() THEN quantity_remaining ELSE 0 END),0) sellable_qty FROM product_batches WHERE product_id=? AND quantity_remaining>0 FOR UPDATE');
        $batchCheck->execute([$id]); $batchState = $batchCheck->fetch();
        if ((int)$batchState['batch_count'] > 0) {
            if ((int)$batchState['sellable_qty'] < $quantity) throw new RuntimeException('Not enough unexpired batch stock for ' . $product['name'] . '. Expired batches cannot be sold.');
        } elseif (!empty($product['expiry_date']) && $product['expiry_date'] < date('Y-m-d')) {
            throw new RuntimeException($product['name'] . ' has expired and cannot be sold.');
        }
        $lineTotal = (float)$product['price'] * $quantity;
        $total += $lineTotal;
        $items[] = ['id'=>$id, 'name'=>$product['name'], 'price'=>(float)$product['price'], 'cost'=>(float)$product['cost_price'], 'quantity'=>$quantity, 'line_total'=>$lineTotal];
    }
    if ($amountPaid < $total) throw new RuntimeException('Amount paid is less than the sale total.');
    $change = $amountPaid - $total;
    if (($_SESSION['role'] ?? '') !== 'cashier') {
        $shiftQ = $pdo->prepare("SELECT id FROM cashier_shifts WHERE cashier_id=? AND status='Open' ORDER BY id DESC LIMIT 1");
        $shiftQ->execute([$_SESSION['user_id']]);
        $openShift = $shiftQ->fetchColumn() ?: null;
    }
    $insertSale = $pdo->prepare('INSERT INTO sales (total, amount_paid, change_due, payment_method, cashier_id, shift_id) VALUES (?, ?, ?, ?, ?, ?)');
    $insertSale->execute([$total, $amountPaid, $change, $paymentMethod, $_SESSION['user_id'], $openShift ?: null]);
    $saleId = (int)$pdo->lastInsertId();
    $insertItem = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, unit_cost, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $updateStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
    foreach ($items as $item) {
        $insertItem->execute([$saleId, $item['id'], $item['name'], $item['quantity'], $item['price'], $item['cost'], $item['line_total']]);
        $updateStock->execute([$item['quantity'], $item['id']]);
        // Reduce recorded expiry batches in FIFO order; products without batch records remain sellable.
        $batchQ = $pdo->prepare('SELECT id, quantity_remaining FROM product_batches WHERE product_id=? AND quantity_remaining>0 AND (expiry_date IS NULL OR expiry_date>=CURDATE()) ORDER BY (expiry_date IS NULL), expiry_date, id FOR UPDATE');
        $batchQ->execute([$item['id']]);
        $remaining = (int)$item['quantity'];
        $batchUpdate = $pdo->prepare('UPDATE product_batches SET quantity_remaining=quantity_remaining-? WHERE id=?');
        foreach ($batchQ->fetchAll() as $batch) {
            if ($remaining <= 0) break;
            $take = min($remaining, (int)$batch['quantity_remaining']);
            $batchUpdate->execute([$take, $batch['id']]);
            $remaining -= $take;
        }
    }
    $pdo->commit();
    header('Location: receipt.php?id=' . $saleId); exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Checkout error</title>
        <link rel="stylesheet" href="style.css?v=20261223-premium">
    </head>
    <body>
        <main class="container narrow">
            <section class="panel">
                <h1>Sale could not be completed</h1>
                <p>
                    <?= htmlspecialchars($error ?? 'An unexpected error occurred.') ?>
                </p>
                <a class="button" href="pos.php">Return to POS</a>
            </section>
        </main>
    </body>
    </html>
