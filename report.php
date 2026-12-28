<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) { $from=date('Y-m-01'); $to=date('Y-m-d'); }
$fmt = static fn($v) => 'KSh ' . number_format((float)$v, 2);
$q=$pdo->prepare('SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?'); $q->execute([$from,$to]); $revenue=(float)$q->fetchColumn();
$q=$pdo->prepare('SELECT COALESCE(SUM(si.quantity*si.unit_cost),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE DATE(s.created_at) BETWEEN ? AND ?'); $q->execute([$from,$to]); $cogs=(float)$q->fetchColumn();
$q=$pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?'); $q->execute([$from,$to]); $expenses=(float)$q->fetchColumn();
$q=$pdo->prepare('SELECT COUNT(*) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?'); $q->execute([$from,$to]); $transactions=(int)$q->fetchColumn();
$gross=$revenue-$cogs; $net=$gross-$expenses; $grossMargin=$revenue>0?($gross/$revenue)*100:0; $netMargin=$revenue>0?($net/$revenue)*100:0;
$q=$pdo->prepare('SELECT DATE(created_at) report_date,COUNT(*) transactions,SUM(total) revenue FROM sales WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY DATE(created_at)'); $q->execute([$from,$to]); $daily=$q->fetchAll();
$q=$pdo->prepare('SELECT expense_date,description,amount FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date,id'); $q->execute([$from,$to]); $expenseRows=$q->fetchAll();
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Profit and Loss Report | Pamoja Supermarket</title>
<link rel="stylesheet" href="style.css?v=20261223-premium">
<style>
.report-actions{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}.report-header{display:flex;align-items:center;justify-content:space-between;gap:20px;border-bottom:3px solid #17365d;padding-bottom:18px}.report-header img{max-width:220px;max-height:85px;object-fit:contain}.report-meta{text-align:right;color:#526174}.report-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:22px 0}.report-kpi{border:1px solid #d9e1ea;border-radius:10px;padding:14px;background:#f8fafc}.report-kpi span{display:block;color:#526174;font-size:12px;margin-bottom:7px}.report-kpi strong{font-size:18px;color:#142b49}.report-section{margin:24px 0}.report-section h2{font-size:18px;border-bottom:1px solid #d9e1ea;padding-bottom:8px}.report-table{width:100%;border-collapse:collapse}.report-table th,.report-table td{padding:10px;border-bottom:1px solid #e1e7ee;text-align:left}.report-table th:last-child,.report-table td:last-child{text-align:right}.report-table .total-row th,.report-table .total-row td{font-weight:700;background:#f1f5f9}.report-note{background:#fff8e8;border-left:4px solid #d69b22;padding:12px;color:#59451c;font-size:13px}.report-footer{margin-top:35px;padding-top:12px;border-top:1px solid #d9e1ea;color:#667085;font-size:12px}.positive{color:#167044}.negative{color:#b42318}@media(max-width:700px){.report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.report-header{align-items:flex-start;flex-direction:column}.report-meta{text-align:left}}
@media print{@page{size:A4;margin:14mm}body{background:#fff!important;color:#111!important;font-size:11px}.topbar,.report-actions,.filter-panel{display:none!important}.container{max-width:none!important;width:100%!important;padding:0!important;margin:0!important}.panel,.report-kpi{box-shadow:none!important;break-inside:avoid}.report-kpis{grid-template-columns:repeat(4,1fr);gap:7px}.report-kpi{padding:9px}.report-kpi strong{font-size:14px}.report-section{break-inside:avoid}.report-table th,.report-table td{padding:7px}.report-note{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
</style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">
        <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket">
    </a>
    <nav>
        <a href="index.php">Dashboard</a>
        <a href="analytics.php">Profit &amp; Loss</a>
        <a href="report.php">Generate report</a>
        <a href="logout.php">Sign out</a>
    </nav>
</header>
<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">ADMIN REPORTS</p>
            <h1>Profit &amp; Loss Report</h1>
            <p class="muted">A printable financial summary for Pamoja Supermarket.</p>
        </div>
    </section>
<section class="panel filter-panel">
    <h2>Select reporting period</h2>
    <form method="get" class="filter-form">
        <label>From<input type="date" name="from" value="<?= htmlspecialchars($from) ?>" required></label>
        <label>To<input type="date" name="to" value="<?= htmlspecialchars($to) ?>" required></label>
        <button class="button" type="submit">Generate report</button>
    </form>
</section>
<div class="report-actions">
    <button class="button" type="button" onclick="window.print()">Download / Save as PDF</button>
    <a class="button secondary" href="analytics.php?from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?>">Back to Profit &amp; Loss</a>
</div>
<section class="panel">
    <div class="report-header">
        <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo">
        <div class="report-meta">
            <h1>Profit &amp; Loss Statement</h1>
            <strong>Reporting period</strong><br><?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?><br>Generated: <?= date('d M Y, H:i') ?>
        </div>
    </div>
<div class="report-kpis">
    <div class="report-kpi">
        <span>Sales revenue</span>
        <strong><?= $fmt($revenue) ?></strong>
    </div>
    <div class="report-kpi">
        <span>Cost of goods sold</span>
        <strong><?= $fmt($cogs) ?></strong>
    </div>
    <div class="report-kpi">
        <span>Gross profit</span>
        <strong><?= $fmt($gross) ?></strong>
    </div>
    <div class="report-kpi">
        <span><?= $net<0?'Net loss':'Net profit' ?></span>
        <strong class="<?= $net<0?'negative':'positive' ?>"><?= $fmt(abs($net)) ?></strong>
    </div>
</div>
<div class="report-section">
    <h2>1. Profit and loss statement</h2>
    <table class="report-table">
        <tbody>
            <tr>
                <td>Sales revenue</td>
                <td><?= $fmt($revenue) ?></td>
            </tr>
            <tr>
                <td>Less: Cost of goods sold</td>
                <td><?= $fmt($cogs) ?></td>
            </tr>
            <tr class="total-row">
                <th>Gross profit</th>
                <th><?= $fmt($gross) ?></th>
            </tr>
            <tr>
                <td>Less: Operating expenses</td>
                <td><?= $fmt($expenses) ?></td>
            </tr>
            <tr class="total-row">
                <th>Net <?= $net<0?'loss':'profit' ?></th>
                <th class="<?= $net<0?'negative':'positive' ?>"><?= $fmt($net) ?></th>
            </tr>
        </tbody>
    </table>
</div>
<div class="report-section">
    <h2>2. Performance indicators</h2>
    <table class="report-table">
        <tbody>
            <tr>
                <td>Number of sales transactions</td>
                <td><?= number_format($transactions) ?></td>
            </tr>
            <tr>
                <td>Gross profit margin</td>
                <td><?= number_format($grossMargin,2) ?>%</td>
            </tr>
            <tr>
                <td>Net profit margin</td>
                <td><?= number_format($netMargin,2) ?>%</td>
            </tr>
        </tbody>
    </table>
</div>
<div class="report-section">
    <h2>3. Daily sales summary</h2>
    <table class="report-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Transactions</th>
                <th>Sales revenue</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!$daily): ?>
                <tr>
                    <td colspan="3">No sales recorded for this reporting period.</td>
                </tr>
                <?php endif; ?><?php foreach($daily as $row): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($row['report_date']) ?>
                        </td>
                        <td>
                            <?= number_format((int)$row['transactions']) ?>
                        </td>
                        <td>
                            <?= $fmt($row['revenue']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <th>Total</th>
                        <th><?= number_format($transactions) ?></th>
                        <th><?= $fmt($revenue) ?></th>
                    </tr>
                </tbody>
            </table>
        </div>
<div class="report-section">
    <h2>4. Operating expenses</h2>
    <table class="report-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!$expenseRows): ?>
                <tr>
                    <td colspan="3">No operating expenses recorded for this reporting period.</td>
                </tr><?php endif; ?><?php foreach($expenseRows as $row): ?><tr>
                    <td><?= htmlspecialchars($row['expense_date']) ?></td>
                    <td><?= htmlspecialchars($row['description']) ?></td>
                    <td><?= $fmt($row['amount']) ?></td>
                </tr><?php endforeach; ?>
                <tr class="total-row">
                    <th colspan="2">Total operating expenses</th>
                    <th><?= $fmt($expenses) ?></th>
                </tr>
            </tbody>
        </table>
    </div>
<div class="report-note">
    <strong>Important accounting note:</strong> Cost of goods sold is calculated from the purchase cost saved against each sale item. Sales made before purchase costs were recorded may show an understated cost of goods sold and an overstated profit. Confirm product cost prices and expense entries before relying on this report for formal accounts.</div><div class="report-footer">Pamoja Supermarket · Confidential management report · Amounts are stated in Kenyan shillings (KSh).</div>
</section>
</main>
</body>
</html>
