<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $from) || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $to) || $from > $to) { $from=date('Y-m-01'); $to=date('Y-m-d'); }
$expenseMessage = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='expense') {
    $desc=trim($_POST['description'] ?? ''); $amount=filter_var($_POST['amount'] ?? null,FILTER_VALIDATE_FLOAT); $date=$_POST['expense_date'] ?? date('Y-m-d');
    if ($desc!=='' && $amount!==false && $amount>0 && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$date)) {
        $q=$pdo->prepare('INSERT INTO expenses(description,amount,expense_date,recorded_by) VALUES(?,?,?,?)'); $q->execute([$desc,$amount,$date,$_SESSION['user_id']]); $expenseMessage='Expense recorded.';
    } else { $expenseMessage='Enter a valid description, amount and date.'; }
}
$q=$pdo->prepare('SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?'); $q->execute([$from,$to]); $revenue=(float)$q->fetchColumn();
$q=$pdo->prepare('SELECT COALESCE(SUM(si.quantity*si.unit_cost),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE DATE(s.created_at) BETWEEN ? AND ?'); $q->execute([$from,$to]); $cogs=(float)$q->fetchColumn();
$q=$pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?'); $q->execute([$from,$to]); $expenses=(float)$q->fetchColumn();
$gross=$revenue-$cogs; $net=$gross-$expenses;
$q=$pdo->prepare('SELECT COUNT(*) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?'); $q->execute([$from,$to]); $transactions=(int)$q->fetchColumn();
$q=$pdo->prepare('SELECT expense_date,description,amount FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC,id DESC'); $q->execute([$from,$to]); $expenseRows=$q->fetchAll();
// Daily figures used by the report charts and visual summaries.
$q=$pdo->prepare("SELECT d.report_date, COALESCE(s.revenue,0) AS revenue, COALESCE(c.cogs,0) AS cogs, COALESCE(e.expenses,0) AS expenses
FROM (SELECT DATE(created_at) AS report_date FROM sales WHERE DATE(created_at) BETWEEN ? AND ? UNION SELECT expense_date FROM expenses WHERE expense_date BETWEEN ? AND ?) d
LEFT JOIN (SELECT DATE(created_at) AS report_date, SUM(total) AS revenue FROM sales WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at)) s ON s.report_date=d.report_date
LEFT JOIN (SELECT DATE(sa.created_at) AS report_date, SUM(si.quantity*si.unit_cost) AS cogs FROM sale_items si JOIN sales sa ON sa.id=si.sale_id WHERE DATE(sa.created_at) BETWEEN ? AND ? GROUP BY DATE(sa.created_at)) c ON c.report_date=d.report_date
LEFT JOIN (SELECT expense_date AS report_date, SUM(amount) AS expenses FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY expense_date) e ON e.report_date=d.report_date
ORDER BY d.report_date");
$q->execute([$from,$to,$from,$to,$from,$to,$from,$to,$from,$to]); $dailyRows=$q->fetchAll();
$chartMax=1; foreach($dailyRows as $day){$chartMax=max($chartMax,(float)$day['revenue'],(float)$day['cogs'],(float)$day['expenses']);}
$margin=$revenue>0?($gross/$revenue)*100:0; $netMargin=$revenue>0?($net/$revenue)*100:0; $expenseRatio=$revenue>0?($expenses/$revenue)*100:0;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Profit & Loss | Pamoja Supermarket</title>
        <link rel="stylesheet" href="style.css?v=20261223-premium">
    </head>
    <body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Pamoja Supermarket home">
        <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo">
    </a>
    <nav>
        <a href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="analytics.php">Profit & Loss</a>
        <a href="report.php?from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?>">Generate PDF report</a>
        <a href="pos.php">New sale</a>
        <a href="sales.php">Sales</a>
        <a href="users.php">Staff accounts</a>
        <span class="nav-user">
            <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> · Admin
        </span>
        <a href="logout.php">Sign out</a>
    </nav>
</header>
<main class="container">
    <section class="welcome">
    <div>
        <p class="eyebrow">ADMIN REPORTS</p>
        <h1>Profit & Loss</h1>
        <p class="muted">Business performance for the selected period.</p>
    </div>
</section>
<?php if($expenseMessage): ?>
    <div class="notice <?= str_contains($expenseMessage,'recorded')?'success':'error' ?>"><?= htmlspecialchars($expenseMessage) ?></div><?php endif; ?>
<section class="panel">
    <h2>Reporting period</h2>
    <form method="get" class="filter-form">
        <label>From<input type="date" name="from" value="<?= htmlspecialchars($from) ?>" required></label>
        <label>To<input type="date" name="to" value="<?= htmlspecialchars($to) ?>" required></label>
        <button class="button">View report</button>
    </form>
</section>
<section class="stats analytics-stats">
    <article class="stat">
        <span>Sales revenue</span>
        <strong>KSh <?= number_format($revenue,2) ?></strong>
        <small><?= $transactions ?> sales</small>
    </article>
    <article class="stat">
        <span>Cost of goods sold</span>
        <strong>KSh <?= number_format($cogs,2) ?></strong>
    </article>
    <article class="stat">
        <span>Gross profit</span>
        <strong>KSh <?= number_format($gross,2) ?></strong>
    </article>
    <article class="stat">
        <span>Operating expenses</span>
        <strong>KSh <?= number_format($expenses,2) ?></strong>
    </article>
    <article class="stat <?= $net<0?'loss-stat':'profit-stat' ?>">
        <span>Net <?= $net<0?'loss':'profit' ?></span>
        <strong>KSh <?= number_format(abs($net),2) ?></strong>
    </article>
</section>
<?php
$grossGauge=max(0,min(100,$margin));
$expenseGauge=max(0,min(100,$expenseRatio));
$netGauge=max(0,min(100,$netMargin));
?>
<section class="infographic-grid" aria-label="Profit and loss key performance indicators">
<article class="infographic-card">
    <div class="gauge gauge-green" style="--gauge-value:<?= $grossGauge ?>">
        <span><?= number_format($margin,1) ?>%</span>
    </div>
    <div class="gauge-copy">
        <small>GROSS PROFIT MARGIN</small>
        <strong>KSh <?= number_format($gross,2) ?></strong>
        <p>Share of sales remaining after product costs.</p>
    </div>
</article>
<article class="infographic-card">
    <div class="gauge gauge-amber" style="--gauge-value:<?= $expenseGauge ?>">
        <span><?= number_format($expenseRatio,1) ?>%</span>
    </div>
    <div class="gauge-copy">
        <small>EXPENSE-TO-SALES RATIO</small>
        <strong>KSh <?= number_format($expenses,2) ?></strong>
        <p>Share of revenue used for operating expenses.</p>
    </div>
</article>
<article class="infographic-card">
    <div class="gauge <?= $net<0?'gauge-red':'gauge-blue' ?>" style="--gauge-value:<?= $netGauge ?>">
        <span><?= number_format($netMargin,1) ?>%</span>
    </div>
    <div class="gauge-copy">
        <small>NET PROFIT MARGIN</small>
        <strong><?= $net<0?'Net loss':'Net profit' ?>: KSh <?= number_format(abs($net),2) ?>
    </strong>
    <p><?= $net<0?'Costs and expenses exceeded sales revenue.':'Revenue remaining after product costs and expenses.' ?>

    </p>
</div>
</article>
</section>
<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Performance graph</h2>
            <p class="muted">Daily revenue, cost of goods sold and operating expenses.</p>
        </div>
        <span class="chart-period"><?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?>
    </span>
</div>
<?php if(!$dailyRows): ?><p class="muted">No sales or expenses recorded for this period.

</p><?php else: ?>
<div class="legend">
    <span>
        <i class="legend-revenue">

        </i>Revenue
</span>
<span>
    <i class="legend-cogs"></i>Cost of goods
</span>
<span>
    <i class="legend-expenses">

    </i>Expenses
</span>
</div>
<div class="chart-summary">
    <strong>
        <?= count($dailyRows) ?> reporting days
    </strong>
    <span>Daily amounts in Kenyan shillings (KSh)

    </span>
</div>
<div class="bar-chart" role="img" aria-label="Daily comparison of revenue, cost of goods sold and operating expenses">
<?php foreach($dailyRows as $day): ?>
    <div class="bar-day">
        <div class="bar-values">
            <span class="revenue-bar" style="height:<?= max(2,((float)$day['revenue']/$chartMax)*150) ?>px" title="Revenue KSh <?= number_format((float)$day['revenue'],2) ?>">

            </span>
            <span class="cogs-bar" style="height:<?= max(2,((float)$day['cogs']/$chartMax)*150) ?>px" title="Cost of goods KSh <?= number_format((float)$day['cogs'],2) ?>">

            </span>
            <span class="expenses-bar" style="height:<?= max(2,((float)$day['expenses']/$chartMax)*150) ?>px" title="Expenses KSh <?= number_format((float)$day['expenses'],2) ?>">

            </span>
        </div>
        <small><?= htmlspecialchars(date('d M',strtotime($day['report_date']))) ?>
    </small>
</div><?php endforeach; ?>
</div>
<p class="muted small-note">Bar heights are scaled to the highest daily value in the selected period. Hover over a bar to see its amount.

</p><?php endif; ?>
</section>
<section class="panel">
    <h2>Where the money goes

    </h2><p class="muted">Breakdown of sales revenue for the selected period.</p>
<?php $breakdownTotal=max(0.0,$revenue); $cogsWidth=$breakdownTotal>0?min(100,($cogs/$breakdownTotal)*100):0; $expenseWidth=$breakdownTotal>0?min(100,($expenses/$breakdownTotal)*100):0; $profitWidth=$breakdownTotal>0?min(100,(max(0,$net)/$breakdownTotal)*100):0; ?>
<div class="money-breakdown">
    <div class="breakdown-track">
        <span class="breakdown-cogs" style="width:<?= $cogsWidth ?>%">

        </span>
        <span class="breakdown-expenses" style="width:<?= $expenseWidth ?>%">

        </span>
        <span class="breakdown-profit" style="width:<?= $profitWidth ?>%">

        </span>
    </div>
    <div class="breakdown-items">
        <div>
            <i class="legend-cogs">

            </i>
            <span>Cost of goods</span>
            <strong>KSh <?= number_format($cogs,2) ?></strong>
        </div>
        <div><i class="legend-expenses">

        </i>
        <span>Operating expenses</span>
        <strong>KSh <?= number_format($expenses,2) ?></strong>
    </div>
    <div>
        <i class="legend-revenue"></i>
        <span>Net profit</span>
        <strong>KSh <?= number_format($net,2) ?></strong>
    </div>
</div>
<p class="muted small-note">The visual allocation uses revenue as its base. If the business records a net loss, the loss is shown in the figures above rather than as a positive segment.

</p>
</div>
</section>
<section class="panel">
    <h2>Profit and loss statement</h2>
    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <td>Sales revenue</td>
                    <td class="right">KSh <?= number_format($revenue,2) ?></td>
                </tr>
                <tr>
                    <td>Less: Cost of goods sold</td>
                    <td class="right">KSh <?= number_format($cogs,2) ?>
                </td>
            </tr>
            <tr>
                <th>Gross profit</th>
                <th class="right">KSh <?= number_format($gross,2) ?></th>
            </tr>
            <tr>
                <td>Less: Operating expenses</td>
                <td class="right">KSh <?= number_format($expenses,2) ?></td>
            </tr>
            <tr>
                <th>Net <?= $net<0?'loss':'profit' ?></th>
                <th class="right">KSh <?= number_format($net,2) ?></th>
            </tr>
        </tbody>
    </table>
</div>
<p class="muted small-note">Net profit = sales revenue − cost of goods sold − recorded operating expenses.</p>
</section>
<section class="panel">
    <h2>Record operating expense</h2>
    <form method="post" class="expense-form">
        <input type="hidden" name="action" value="expense">
        <label>Description
            <input name="description" placeholder="Rent, electricity, transport..." required maxlength="180">
        </label>
        <label>Amount (KSh)
            <input name="amount" type="number" min="0.01" step="0.01" required>
        </label>
        <label>Date<input name="expense_date" type="date" value="<?= date('Y-m-d') ?>" required>
    </label><button class="button">Add expense

    </button>
</form>
</section>
<section class="panel">
    <h2>Recorded expenses</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody><?php if(!$expenseRows): ?>
                <tr>
                    <td colspan="3">No expenses for this period.</td>
                </tr><?php endif; ?><?php foreach($expenseRows as $e): ?><tr>
                    <td><?= htmlspecialchars($e['expense_date']) ?></td>
                    <td><?= htmlspecialchars($e['description']) ?></td>
                    <td class="right">KSh <?= number_format((float)$e['amount'],2) ?></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<p class="muted small-note">Important: enter each product's purchase cost in the database before recording new sales. Historical sales from before this update have no saved purchase cost and cannot show an accurate historical gross profit.

</p>
</main>
</body>
</html>