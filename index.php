<?php
require_once 'config.php'; require_once 'auth.php'; require_login();
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
$products = $pdo->query("SELECT id,name,sku,price,stock FROM products ORDER BY name")->fetchAll();
$recentSales = $pdo->query("SELECT s.id,s.total,s.payment_method,s.created_at,u.full_name FROM sales s LEFT JOIN users u ON u.id=s.cashier_id ORDER BY s.id DESC LIMIT 8")->fetchAll();
$today = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$productCount=(int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$lowStock=(int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock BETWEEN 1 AND 5")->fetchColumn();
$outStock=(int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock<=0")->fetchColumn();
$txToday=(int)$pdo->query("SELECT COUNT(*) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$chart=$pdo->query("SELECT DATE(created_at) day, SUM(total) total FROM sales WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY day")->fetchAll();
$expirySoon=$isAdmin?(int)$pdo->query("SELECT COALESCE(SUM(quantity_remaining),0) FROM product_batches WHERE quantity_remaining>0 AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)")->fetchColumn()+(int)$pdo->query("SELECT COALESCE(SUM(p.stock),0) FROM products p WHERE p.stock>0 AND p.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND NOT EXISTS (SELECT 1 FROM product_batches b WHERE b.product_id=p.id AND b.quantity_remaining>0)")->fetchColumn():0;
$expired=$isAdmin?(int)$pdo->query("SELECT COALESCE(SUM(quantity_remaining),0) FROM product_batches WHERE quantity_remaining>0 AND expiry_date<CURDATE()")->fetchColumn()+(int)$pdo->query("SELECT COALESCE(SUM(p.stock),0) FROM products p WHERE p.stock>0 AND p.expiry_date<CURDATE() AND NOT EXISTS (SELECT 1 FROM product_batches b WHERE b.product_id=p.id AND b.quantity_remaining>0)")->fetchColumn():0;
$lowRows=$isAdmin?$pdo->query("SELECT name,sku,stock FROM products WHERE stock<=5 ORDER BY stock,name LIMIT 10")->fetchAll():[];
$topCashiers=$isAdmin?$pdo->query("SELECT u.full_name,COUNT(s.id) transactions,COALESCE(SUM(s.total),0) sales FROM users u LEFT JOIN sales s ON s.cashier_id=u.id AND DATE(s.created_at)=CURDATE() WHERE u.role='cashier' GROUP BY u.id ORDER BY sales DESC LIMIT 5")->fetchAll():[];
$chartMax=max(array_map(fn($r)=>(float)$r['total'],$chart)?:[1]);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Pamoja Supermarket | Dashboard</title>
        <link rel="stylesheet" href="style.css?v=20261223-premium">
    </head>
    <body>
<header class="topbar">
    <a class="brand" href="index.php">
        <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket logo">
    </a>
    <nav>
        <a class="active" href="index.php">Dashboard
        </a>
        <?php if($isAdmin): ?>
            <a href="products.php">Products</a>
            <a href="restock.php">Restock</a>
            <a href="suppliers.php">Suppliers</a>
            <a href="purchase_orders.php">Purchase orders</a>
            <a href="expiry.php">Expiry alerts</a>
            <?php endif; ?><a href="pos.php">New sale

            </a>
            <a href="sales.php">Sales</a>
            <?php if($isAdmin): ?><a href="analytics.php">Profit &amp; Loss

            </a>
            <a href="shifts.php">Cashier shifts</a>
            <a href="users.php">Staff</a><?php else: ?>
                <a href="shifts.php">My shift</a>
                <?php endif; ?>
                <span class="nav-user"><?=htmlspecialchars($_SESSION['full_name']??'')?> · <?=htmlspecialchars(ucfirst($_SESSION['role']??''))?></span>
                <a href="logout.php">Sign out

                </a>
            </nav>
        </header>
<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">POINT OF SALE

            </p>
            <h1><?= $isAdmin ? 'Admin dashboard' : 'Cashier dashboard' ?></h1>
            <p class="muted">A live overview of supermarket performance and operations.</p>
        </div>
        <a class="button" href="pos.php">＋ New sale</a>
    </section>
<section class="stats dashboard-stats">
<a class="stat-link" href="sales.php?period=today" aria-label="View sales recorded today">
    <article class="stat">
        <span>Sales today 
            <small class="stat-action">View transactions →</small>
        </span>
        <strong>KSh <?=number_format($today,2)?></strong>
    </article>
</a>
<a class="stat-link" href="sales.php?period=today" aria-label="View today's transactions">
    <article class="stat">
        <span>Transactions today 
            <small class="stat-action">View transactions →</small>
        </span>
        <strong><?=$txToday?></strong>
    </article>
</a>
<a class="stat-link" href="products.php" aria-label="View all products">
    <article class="stat">
        <span>Products 
            <small class="stat-action">Manage products →</small>
        </span>
        <strong><?=$productCount?></strong>
    </article>
</a>
<a class="stat-link" href="products.php?stock=low" aria-label="View low-stock products">
    <article class="stat">
        <span>Low stock 
            <small class="stat-action">View low stock →</small>
        </span>
        <strong><?=$lowStock?></strong>
    </article>
</a>
<a class="stat-link" href="products.php?stock=out" aria-label="View out-of-stock products">
    <article class="stat">
        <span>Out of stock 
            <small class="stat-action">View out of stock →</small>
        </span>
        <strong><?=$outStock?></strong>
    </article>
</a>
<?php if($isAdmin): ?>
    <a class="stat-link" href="expiry.php?filter=soon" aria-label="View products expiring within 30 days">
        <article class="stat">
            <span>Units expiring in 30 days 
                <small class="stat-action">View expiry alerts →</small>
            </span>
            <strong><?=$expirySoon?></strong>
        </article></a><?php endif; ?>
</section>
<?php if($isAdmin): ?>
    <section class="dashboard-grid">
        <article class="panel">
            <div class="panel-heading">
                <h2>Sales performance · Last 7 days</h2>
                <a href="analytics.php">Full report</a>
            </div>
            <div class="sales-chart">
                <?php for($i=6;$i>=0;$i--): $day=date('Y-m-d',strtotime("-$i days"));$amount=0;foreach($chart as $r){if($r['day']===$day){$amount=(float)$r['total'];break;}}$height=$chartMax>0?max(3,($amount/$chartMax)*150):3; ?><div class="chart-col"><strong>KSh <?=number_format($amount,0)?></strong><div class="chart-track"><div class="chart-bar" style="height:<?=$height?>px"></div></div><small><?=date('D',strtotime($day))?></small></div><?php endfor; ?></div></article><article class="panel"><h2>Inventory alerts</h2><div class="alert-line"><span>Low-stock products</span><b class="warning-text"><?=$lowStock?></b></div><div class="alert-line"><span>Out-of-stock products</span><b class="danger-text"><?=$outStock?></b></div><div class="alert-line"><span>Expiring batches (30 days)</span><b class="warning-text"><?=$expirySoon?></b></div><div class="alert-line"><span>Expired units</span><b class="danger-text"><?=$expired?></b></div><p><a href="expiry.php">Review expiry notifications →</a></p></article></section>
<section class="dashboard-grid">
    <article class="panel">
        <div class="panel-heading">
            <h2>Stock requiring attention</h2>
            <a href="restock.php">Restock products</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!$lowRows): ?>
                        <tr>
                            <td colspan="3">No low-stock products.</td>
                        </tr>
                        <?php endif; ?><?php foreach($lowRows as $p): ?>
                            <tr>
                                <td>
                                    <?=htmlspecialchars($p['name'])?>
                                </td>
                                <td>
                                    <?=htmlspecialchars($p['sku'])?>
                                </td>
                                <td>
                                    <b class="<?=((int)$p['stock']===0?'danger-text':'warning-text')?>"><?=$p['stock']?>
                                </b>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
        <article class="panel">
            <div class="panel-heading">
                <h2>Cashier performance today</h2>
                <a href="shifts.php">Manage shifts</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th>Sales</th>
                            <th class="right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!$topCashiers): ?>
                            <tr>
                                <td colspan="3">No cashier activity.</td>
                            </tr><?php endif; ?><?php foreach($topCashiers as $c): ?>
                                <tr>
                                    <td><?=htmlspecialchars($c['full_name'])?></td>
                                    <td><?=(int)$c['transactions']?></td>
                                    <td class="right">KSh <?=number_format((float)$c['sales'],2)?></td>
                                </tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section><?php endif; ?>
<section class="panel"><div class="panel-heading">
    <h2>Recent sales</h2>
    <a href="sales.php">View all</a>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Receipt</th>
                <th>Date</th>
                <th>Payment</th>
                <th>Cashier</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!$recentSales): ?>
                <tr>
                    <td colspan="5">No sales have been recorded yet.</td>
                </tr>
                <?php endif; ?><?php foreach($recentSales as $s): ?>
                    <tr>
                        <td>#
                            <?=(int)$s['id']?>
                        </td>
                        <td>
                            <?=htmlspecialchars($s['created_at'])?>
                        </td>
                        <td>
                            <?=htmlspecialchars($s['payment_method'])?>
                        </td>
                        <td>
                            <?=htmlspecialchars($s['full_name']??'—')?>
                        </td>
                        <td class="right">KSh 
                            <?=number_format((float)$s['total'],2)?>
                        </td>
                    </tr><?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
