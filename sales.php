<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin', 'cashier']);
$todayOnly = (($_GET['period'] ?? '') === 'today');
$sql = 'SELECT s.id, s.total, s.amount_paid, s.change_due, s.payment_method, s.created_at, s.shift_id, sh.opened_at AS shift_opened_at, u.full_name AS cashier_name FROM sales s LEFT JOIN users u ON u.id = s.cashier_id LEFT JOIN cashier_shifts sh ON sh.id = s.shift_id';
if ($todayOnly) $sql .= ' WHERE DATE(s.created_at) = CURDATE()';
$sql .= ' ORDER BY s.id DESC';
$sales = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sales | Pamoja Supermarket</title><link rel="stylesheet" href="style.css?v=20261223-premium"></head><body><header class="topbar"><a class="brand" href="index.php" aria-label="Pamoja Supermarket home"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo"></a><nav>
        <a href="index.php">Dashboard</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="products.php">Products</a><?php endif; ?>
        <a href="pos.php">New sale</a><a href="sales.php">Sales</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="analytics.php">Profit &amp; Loss</a><a href="users.php">Staff accounts</a><?php endif; ?>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></span>
        <a href="logout.php">Sign out</a>
    </nav></header><main class="container"><section class="welcome"><div><p class="eyebrow">TRANSACTIONS</p><h1><?= $todayOnly ? 'Sales today' : 'Sales history' ?></h1><p class="muted"><?= $todayOnly ? 'Transactions recorded today.' : 'Review completed transactions and open receipts.' ?></p></div><a class="button" href="pos.php">＋ New sale</a></section><?php if ($todayOnly): ?><p><a class="text-link" href="sales.php">← View all sales</a></p><?php endif; ?><section class="panel"><div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Date</th><th>Payment</th><th>Cashier</th><th>Shift</th><th class="right">Total</th><th></th></tr></thead><tbody><?php if (!$sales): ?><tr><td colspan="7">No sales recorded.</td></tr><?php endif; ?><?php foreach ($sales as $sale): ?><tr><td>#<?= (int)$sale['id'] ?></td><td><?= htmlspecialchars($sale['created_at']) ?></td><td><?= htmlspecialchars($sale['payment_method']) ?></td><td><?= htmlspecialchars($sale['cashier_name'] ?? '—') ?></td><td><?= $sale['shift_id'] && $sale['shift_opened_at'] ? 'Shift '.htmlspecialchars(date('Y-m-d', strtotime($sale['shift_opened_at']))) : 'No shift assigned' ?></td><td class="right">KSh <?= number_format((float)$sale['total'],2) ?></td><td><a href="receipt.php?id=<?= (int)$sale['id'] ?>">Receipt</a></td></tr><?php endforeach; ?></tbody></table></div></section></main></body></html>
