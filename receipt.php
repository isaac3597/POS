<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin', 'cashier']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare('SELECT sales.*, users.full_name AS cashier_name FROM sales LEFT JOIN users ON users.id = sales.cashier_id WHERE sales.id = ?');
$stmt->execute([$id]);
$sale = $stmt->fetch();
if (!$sale) { http_response_code(404); exit('Receipt not found.'); }
$stmt = $pdo->prepare('SELECT product_name, quantity, unit_price, line_total FROM sale_items WHERE sale_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Receipt #<?= (int)$sale['id'] ?></title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <main class="receipt-page">
            <section class="receipt">
                <div class="receipt-head">
                    <p class="receipt-store">PAMOJA SUPERMARKET</p>
                    <p class="receipt-subtitle">SALES RECEIPT</p>
                    <p class="receipt-meta">Receipt: #<?= (int)$sale['id'] ?><br>
                    <?= htmlspecialchars($sale['created_at']) ?>
                    <br>You were served by: <strong><?= htmlspecialchars($sale['cashier_name'] ?: 'Staff') ?></strong></p></div>
                    <div class="receipt-items">
                        <table>
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Qty</th>
                                    <th class="right">Amount</th>
                                </tr>
                            </thead>
                            <tbody><?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_name']) ?>
                                    <small class="block">KSh <?= number_format((float)$item['unit_price'],2) ?> each</small>
                                </td>
                                <td><?= (int)$item['quantity'] ?></td>
                                <td class="right">KSh <?= number_format((float)$item['line_total'],2) ?></td></tr>
                                <?php endforeach; ?></tbody></table></div>
                                <div class="receipt-totals">
                                    <p><span>Total</span>
                                    <strong>KSh <?= number_format((float)$sale['total'],2) ?></strong></p>
                                    <p><span>Paid</span>
                                    <strong>KSh <?= number_format((float)$sale['amount_paid'],2) ?></strong></p>
                                    <p><span>Change</span><strong>KSh <?= number_format((float)$sale['change_due'],2) ?></strong></p>
                                    <p><span>Payment</span><strong><?= htmlspecialchars($sale['payment_method']) ?></strong></p>
                                </div>
                                <p class="receipt-thanks">THANK YOU FOR SHOPPING WITH US</p>
                                <p class="receipt-footer">Please come again</p><div class="receipt-actions">
                                    <button class="button" onclick="window.print()">Print receipt</button>
                                    <a class="button secondary" href="pos.php">New sale</a><a class="text-link" href="index.php">Dashboard</a></div></section></main>
                                </body>
                        </html>
