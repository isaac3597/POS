<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);
$batchRows = $pdo->query("SELECT CONCAT('B-',b.id) AS reference, 'Batch' AS date_source, b.quantity_remaining, b.expiry_date, p.name, p.sku,
 CASE WHEN b.expiry_date<CURDATE() THEN 'Expired' WHEN b.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) THEN 'Expiring soon' ELSE 'Good' END AS expiry_status
 FROM product_batches b JOIN products p ON p.id=b.product_id WHERE b.quantity_remaining>0 AND b.expiry_date IS NOT NULL AND b.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 90 DAY)")->fetchAll(PDO::FETCH_ASSOC);
$productRows = $pdo->query("SELECT CONCAT('P-',id) AS reference, 'Product stock' AS date_source, stock AS quantity_remaining, expiry_date, name, sku,
 CASE WHEN expiry_date<CURDATE() THEN 'Expired' WHEN expiry_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) THEN 'Expiring soon' ELSE 'Good' END AS expiry_status
 FROM products WHERE stock>0 AND expiry_date IS NOT NULL AND expiry_date<=DATE_ADD(CURDATE(),INTERVAL 90 DAY)")->fetchAll(PDO::FETCH_ASSOC);
$rows=array_merge($batchRows,$productRows);
usort($rows, static fn($a,$b)=>strcmp($a['expiry_date'],$b['expiry_date']));
$filter = $_GET['filter'] ?? 'all';
if ($filter === 'soon') $rows = array_values(array_filter($rows, static fn($r) => $r['expiry_status'] === 'Expiring soon'));
$expired=0; $soon=0; foreach($rows as $r){if($r['expiry_status']==='Expired')$expired++;elseif($r['expiry_status']==='Expiring soon')$soon++;}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Expiry alerts | Pamoja</title>
        <link rel="stylesheet" href="style.css?v=20261223-premium">
    </head>
    <body>
        <header class="topbar">
            <a class="brand" href="index.php">
                <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja">
            </a>
            <nav>
                <a href="index.php">Dashboard</a>
                <a href="purchase_orders.php">Purchase orders</a>
                <a class="active" href="expiry.php">Expiry alerts</a>
                <a href="logout.php">Sign out</a>
            </nav>
        </header>
        <main class="container">
            <section class="welcome">
                <div>
                    <p class="eyebrow">INVENTORY CONTROL</p>
                    <h1><?= $filter === 'soon' ? 'Products expiring in 30 days' : 'Expiry-date tracking' ?></h1>
                    <p class="muted">Review expired stock and batches approaching their expiry date.</p>
                </div>
            </section><?php if ($filter === 'soon'): ?>
                <p>
                    <a class="text-link" href="expiry.php">← View all expiry alerts</a>
                </p>
                <?php endif; ?>
                <section class="stats">
                    <article class="stat">
                        <span>Expired batches</span>
                        <strong class="danger-text"><?=$expired?></strong>
                    </article>
                    <article class="stat">
                        <span>Expiring within 30 days</span>
                        <strong class="warning-text"><?=$soon?>
                    </strong>
                </article>
                <article class="stat">
                    <span>Listed batches</span>
                    <strong><?=count($rows)?>
                </strong>
            </article>
        </section>
        <section class="panel">
            <h2>Expiry notifications · Next 90 days</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Stock / quantity</th>
                            <th>Expiry date</th>
                            <th>Source</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach($rows as $r):?>
                        <tr>
                            <td>
                                <?=htmlspecialchars($r['name'])?>
                            </td>
                            <td>
                                <?=htmlspecialchars($r['sku'])?>
                            </td>
                            <td>
                                <?=(int)$r['quantity_remaining']?>
                            </td>
                            <td>
                                <?=htmlspecialchars($r['expiry_date'])?>
                            </td>
                            <td>
                                <?=htmlspecialchars($r['date_source'])?>
                            </td>
                            <td>
                                <span class="status-pill <?= $r['expiry_status']==='Expired'?'expired':'pending' ?>"><?=htmlspecialchars($r['expiry_status'])?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach;?><?php if(!$rows):?>
                        <tr>
                            <td colspan="6">No expiry dates recorded. Add a date when editing a product or receiving a purchase order.

                            </td>
                        </tr>
                        <?php endif;?>
                    </tbody>
                </table>
            </div>
            <p class="muted small-note">Expiry alerts include dates entered directly on product records for existing stock and batch dates recorded through purchase orders. For deliveries with different expiry dates, use purchase orders to track each batch separately.

            </p>
        </section>
    </main>
</body>
</html>
