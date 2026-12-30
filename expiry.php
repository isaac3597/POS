<?php
require_once 'config.php';
require_once 'auth.php';
require_role(['admin']);

if (empty($_SESSION['expiry_csrf'])) $_SESSION['expiry_csrf'] = bin2hex(random_bytes(32));
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_expired') {
    try {
        if (!hash_equals($_SESSION['expiry_csrf'], $_POST['csrf'] ?? '')) throw new RuntimeException('Security check failed. Refresh the page and try again.');
        $reference = trim($_POST['reference'] ?? '');
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $reason = trim($_POST['reason'] ?? 'Expired stock');
        if ($quantity === false || $quantity < 1 || $reason === '') throw new RuntimeException('Enter a valid removal quantity and reason.');
        $pdo->beginTransaction();
        if (preg_match('/^B-(\d+)$/', $reference, $m)) {
            $q = $pdo->prepare('SELECT b.id,b.product_id,b.quantity_remaining,b.expiry_date,p.name,p.sku,p.cost_price FROM product_batches b JOIN products p ON p.id=b.product_id WHERE b.id=? FOR UPDATE');
            $q->execute([(int)$m[1]]); $r = $q->fetch();
            if (!$r || !$r['expiry_date'] || $r['expiry_date'] >= date('Y-m-d')) throw new RuntimeException('Only expired batches can be removed.');
            if ($quantity > (int)$r['quantity_remaining']) throw new RuntimeException('Removal quantity exceeds the remaining batch quantity.');
            $pdo->prepare('UPDATE product_batches SET quantity_remaining=quantity_remaining-? WHERE id=?')->execute([$quantity,$r['id']]);
        } elseif (preg_match('/^P-(\d+)$/', $reference, $m)) {
            $q = $pdo->prepare('SELECT p.id,p.stock,p.expiry_date,p.name,p.sku,p.cost_price FROM products p WHERE p.id=? AND NOT EXISTS (SELECT 1 FROM product_batches b WHERE b.product_id=p.id AND b.quantity_remaining>0) FOR UPDATE');
            $q->execute([(int)$m[1]]); $r = $q->fetch();
            if (!$r || !$r['expiry_date'] || $r['expiry_date'] >= date('Y-m-d')) throw new RuntimeException('Only expired, unbatched product stock can be removed.');
            if ($quantity > (int)$r['stock']) throw new RuntimeException('Removal quantity exceeds available stock.');
        } else { throw new RuntimeException('Invalid stock reference.'); }
        $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$quantity,$r['product_id'] ?? $r['id']]);
        $productId = (int)($r['product_id'] ?? $r['id']);
        $batchId = isset($r['batch_id']) ? (int)$r['batch_id'] : (isset($r['id']) && str_starts_with($reference,'B-') ? (int)$r['id'] : null);
        $log = $pdo->prepare('INSERT INTO expiry_removals(product_id,batch_id,product_name,sku,quantity_removed,expiry_date,unit_cost,reason,removed_by) VALUES(?,?,?,?,?,?,?,?,?)');
        $log->execute([$productId,$batchId,$r['name'],$r['sku'],$quantity,$r['expiry_date'],$r['cost_price'],$reason,$_SESSION['user_id']]);
        $pdo->commit(); $msg = "Removed {$quantity} unit(s) of {$r['name']} from inventory. The product record was retained.";
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $err = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to remove expired stock. Ensure expiry_setup.sql has been imported.'; }
}

$batchRows = $pdo->query("SELECT CONCAT('B-',b.id) reference,b.id batch_id,b.product_id,b.quantity_remaining,p.cost_price,b.expiry_date,p.name,p.sku,'Batch' date_source,CASE WHEN b.expiry_date<CURDATE() THEN 'Expired' WHEN b.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 7 DAY) THEN '7 days' WHEN b.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY) THEN '14 days' WHEN b.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) THEN '30 days' ELSE 'Later' END expiry_status FROM product_batches b JOIN products p ON p.id=b.product_id WHERE b.quantity_remaining>0 AND b.expiry_date IS NOT NULL AND b.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 90 DAY)")->fetchAll();
$productRows = $pdo->query("SELECT CONCAT('P-',p.id) reference,NULL batch_id,p.id product_id,p.stock quantity_remaining,p.cost_price,p.expiry_date,p.name,p.sku,'Product stock' date_source,CASE WHEN p.expiry_date<CURDATE() THEN 'Expired' WHEN p.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 7 DAY) THEN '7 days' WHEN p.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY) THEN '14 days' WHEN p.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) THEN '30 days' ELSE 'Later' END expiry_status FROM products p WHERE p.stock>0 AND p.expiry_date IS NOT NULL AND p.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 90 DAY) AND NOT EXISTS (SELECT 1 FROM product_batches b WHERE b.product_id=p.id AND b.quantity_remaining>0)")->fetchAll();
$rows = array_merge($batchRows,$productRows); usort($rows,static fn($a,$b)=>strcmp($a['expiry_date'],$b['expiry_date']));
$filter = $_GET['filter'] ?? 'all'; if ($filter === 'soon') $rows=array_values(array_filter($rows,static fn($r)=>$r['expiry_status']!=='Expired'));
$expiredQty=0; $expiredValue=0; $counts=['7 days'=>0,'14 days'=>0,'30 days'=>0];
foreach($rows as $r){if($r['expiry_status']==='Expired'){$expiredQty+=(int)$r['quantity_remaining'];$expiredValue+=(float)$r['cost_price']*(int)$r['quantity_remaining'];}elseif(isset($counts[$r['expiry_status']]))$counts[$r['expiry_status']]+=(int)$r['quantity_remaining'];}
$history=$pdo->query('SELECT product_name,sku,quantity_removed,expiry_date,reason,removed_at,unit_cost,quantity_removed*unit_cost estimated_value FROM expiry_removals ORDER BY id DESC LIMIT 100')->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Expiry management | Pamoja Supermarket</title><link rel="stylesheet" href="style.css?v=20261230-expiry"><style>
.expiry-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.expiry-actions input,.expiry-actions select{max-width:130px}.danger-panel{border:1px solid rgba(220,60,60,.35)}.print-only{display:none}@media print{.topbar,.welcome,.no-print,.expiry-actions{display:none!important}body{background:#fff;color:#111}.container{width:100%;max-width:none;padding:0}.panel,.stat{box-shadow:none;border:1px solid #ddd;break-inside:avoid}.print-only{display:block}.table-wrap{overflow:visible}table{font-size:11px}}
</style></head><body>
<header class="topbar"><a class="brand" href="index.php"><img src="assets/pamoja-supermarket-logo.png" alt="Pamoja"></a><nav><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="purchase_orders.php">Purchase orders</a><a class="active" href="expiry.php">Expiry management</a><a href="logout.php">Sign out</a></nav></header>
<main class="container"><section class="welcome"><div><p class="eyebrow">INVENTORY CONTROL</p><h1>Expired stock management</h1><p class="muted">Identify expired inventory, remove unusable quantities and retain a full audit trail.</p></div><button class="button no-print" onclick="window.print()">Print report</button></section>
<?php if($msg):?><div class="notice success"><?=htmlspecialchars($msg)?></div><?php endif;?><?php if($err):?><div class="notice error"><?=htmlspecialchars($err)?></div><?php endif;?>
<section class="stats"><article class="stat"><span>Expired units</span><strong class="danger-text"><?=$expiredQty?></strong></article><article class="stat"><span>Estimated expired stock value</span><strong class="danger-text">KSh <?=number_format($expiredValue,2)?></strong></article><article class="stat"><span>Expiring within 7 days (units)</span><strong class="warning-text"><?=$counts['7 days']?></strong></article><article class="stat"><span>Expiring within 14 days (units)</span><strong class="warning-text"><?=$counts['14 days']+$counts['7 days']?></strong></article><article class="stat"><span>Expiring within 30 days (units)</span><strong class="warning-text"><?=$counts['30 days']+$counts['14 days']+$counts['7 days']?></strong></article></section>
<section class="panel danger-panel"><h2>Expired inventory requiring action</h2><p class="muted">Remove only the quantity that has physically been taken out of sale. Removal reduces stock and records who removed it, when, and why.</p><div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Available expired qty</th><th>Expiry date</th><th>Stock source</th><th>Estimated cost</th><th class="no-print">Remove stock</th></tr></thead><tbody>
<?php $hasExpired=false;foreach($rows as $r):if($r['expiry_status']!=='Expired')continue;$hasExpired=true;?><tr><td><?=htmlspecialchars($r['name'])?></td><td><?=htmlspecialchars($r['sku'])?></td><td><?=(int)$r['quantity_remaining']?></td><td><?=htmlspecialchars($r['expiry_date'])?></td><td><?=htmlspecialchars($r['date_source'])?></td><td>KSh <?=number_format((float)$r['cost_price']*(int)$r['quantity_remaining'],2)?></td><td class="no-print"><form method="post" class="expiry-actions"><input type="hidden" name="action" value="remove_expired"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['expiry_csrf'])?>"><input type="hidden" name="reference" value="<?=htmlspecialchars($r['reference'])?>"><input type="number" name="quantity" min="1" max="<?=(int)$r['quantity_remaining']?>" value="<?=(int)$r['quantity_remaining']?>" required aria-label="Quantity to remove"><input type="text" name="reason" maxlength="255" value="Expired stock" aria-label="Removal reason"><button class="button small-button" onclick="return confirm('Remove this quantity from inventory?')">Remove</button></form></td></tr><?php endforeach;?>
<?php if(!$hasExpired):?><tr><td colspan="7">No expired stock currently recorded.</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>Upcoming expiry alerts · Next 90 days</h2><div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Quantity</th><th>Expiry date</th><th>Source</th><th>Status</th></tr></thead><tbody><?php $upcoming=0;foreach($rows as $r):if($r['expiry_status']==='Expired')continue;$upcoming++;?><tr><td><?=htmlspecialchars($r['name'])?></td><td><?=htmlspecialchars($r['sku'])?></td><td><?=(int)$r['quantity_remaining']?></td><td><?=htmlspecialchars($r['expiry_date'])?></td><td><?=htmlspecialchars($r['date_source'])?></td><td><span class="status-pill pending"><?=htmlspecialchars($r['expiry_status'])?></span></td></tr><?php endforeach;?><?php if(!$upcoming):?><tr><td colspan="6">No upcoming expiry dates recorded.</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>Expired-stock removal history</h2><div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Qty removed</th><th>Expiry date</th><th>Reason</th><th>Removed at</th><th>Estimated cost</th></tr></thead><tbody><?php foreach($history as $h):?><tr><td><?=htmlspecialchars($h['product_name'])?></td><td><?=htmlspecialchars($h['sku'])?></td><td><?=(int)$h['quantity_removed']?></td><td><?=htmlspecialchars($h['expiry_date']??'—')?></td><td><?=htmlspecialchars($h['reason'])?></td><td><?=htmlspecialchars($h['removed_at'])?></td><td>KSh <?=number_format((float)$h['estimated_value'],2)?></td></tr><?php endforeach;?><?php if(!$history):?><tr><td colspan="7">No expired-stock removals recorded yet.</td></tr><?php endif;?></tbody></table></div></section>
<p class="muted small-note">The product catalogue record is never deleted. Batch quantities and overall product stock are reduced together. Alerts are calculated automatically from recorded expiry dates.</p></main></body></html>
