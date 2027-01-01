<?php
require_once 'config.php'; require_once 'auth.php'; require_role(['admin']);
function audit(PDO $pdo,string $action,string $type,?string $id=null,string $details=''):void {
 $q=$pdo->prepare('INSERT INTO audit_logs(user_id,action,entity_type,entity_id,details,ip_address) VALUES(?,?,?,?,?,?)');
 $q->execute([$_SESSION['user_id']??null,$action,$type,$id,$details,$_SERVER['REMOTE_ADDR']??null]);
}
$msg=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $a=$_POST['action']??'';
 try {
  if($a==='category'){ $name=trim($_POST['name']??''); if($name==='')throw new RuntimeException('Enter a category name.'); $q=$pdo->prepare('INSERT INTO product_categories(name,description) VALUES(?,?)');$q->execute([$name,trim($_POST['description']??'')]);audit($pdo,'Created','Category',(string)$pdo->lastInsertId(),$name);$msg='Category added.';}
  elseif($a==='customer'){ $name=trim($_POST['full_name']??'');if($name==='')throw new RuntimeException('Enter the customer name.');$q=$pdo->prepare('INSERT INTO customers(full_name,phone,email) VALUES(?,?,?)');$q->execute([$name,trim($_POST['phone']??'')?:null,trim($_POST['email']??'')?:null]);audit($pdo,'Created','Customer',(string)$pdo->lastInsertId(),$name);$msg='Customer added.';}
  elseif($a==='adjust'){ $pid=(int)($_POST['product_id']??0);$delta=(int)($_POST['quantity_change']??0);$reason=$_POST['reason']??'Other';if(!$pid||!$delta)throw new RuntimeException('Choose a product and enter a non-zero stock change.');$pdo->beginTransaction();$q=$pdo->prepare('UPDATE products SET stock=stock+? WHERE id=? AND stock+?>=0');$q->execute([$delta,$pid,$delta]);if(!$q->rowCount())throw new RuntimeException('Product not found or adjustment would make stock negative.');$q=$pdo->prepare('INSERT INTO stock_adjustments(product_id,quantity_change,reason,notes,recorded_by) VALUES(?,?,?,?,?)');$q->execute([$pid,$delta,$reason,trim($_POST['notes']??''),$_SESSION['user_id']]);audit($pdo,'Adjusted stock','Product',(string)$pid,$delta.' units; '.$reason);$pdo->commit();$msg='Stock adjusted and recorded.';}
  elseif($a==='stocktake'){ $title=trim($_POST['title']??'');if(!$title)throw new RuntimeException('Enter a stocktake title.');$pdo->beginTransaction();$q=$pdo->prepare("INSERT INTO stocktakes(title,created_by) VALUES(?,?)");$q->execute([$title,$_SESSION['user_id']]);$sid=(int)$pdo->lastInsertId();$pdo->exec("INSERT INTO stocktake_items(stocktake_id,product_id,system_quantity) SELECT ".$sid.",id,stock FROM products");$pdo->commit();audit($pdo,'Started','Stocktake',(string)$sid,$title);$msg='Stocktake created with a snapshot of current stock. Record physical counts below.';}
  elseif($a==='count'){ $sid=(int)$_POST['stocktake_id'];foreach(($_POST['counts']??[]) as $iid=>$count){if($count!=='' && filter_var($count,FILTER_VALIDATE_INT)!==false){$q=$pdo->prepare('UPDATE stocktake_items SET counted_quantity=? WHERE id=? AND stocktake_id=?');$q->execute([(int)$count,(int)$iid,$sid]);}}$msg='Physical counts saved. Review differences before completing the stocktake.';}
  elseif($a==='complete_stocktake'){ $sid=(int)$_POST['stocktake_id'];$pdo->beginTransaction();$q=$pdo->prepare("SELECT product_id,system_quantity,counted_quantity FROM stocktake_items WHERE stocktake_id=? FOR UPDATE");$q->execute([$sid]);foreach($q->fetchAll() as $r){if($r['counted_quantity']!==null){$delta=(int)$r['counted_quantity']-(int)$r['system_quantity'];if($delta){$u=$pdo->prepare('UPDATE products SET stock=? WHERE id=?');$u->execute([(int)$r['counted_quantity'],$r['product_id']]);}}}$q=$pdo->prepare("UPDATE stocktakes SET status='Completed',completed_at=NOW() WHERE id=?");$q->execute([$sid]);$pdo->commit();audit($pdo,'Completed','Stocktake',(string)$sid);$msg='Stocktake completed and counted quantities applied.';}
  elseif($a==='supplier_payment'){ $q=$pdo->prepare('INSERT INTO supplier_payments(supplier_id,amount,payment_method,reference_no,payment_date,notes,recorded_by) VALUES(?,?,?,?,?,?,?)');$q->execute([(int)$_POST['supplier_id'],(float)$_POST['amount'],$_POST['payment_method'],trim($_POST['reference_no']??''),$_POST['payment_date'],trim($_POST['notes']??''),$_SESSION['user_id']]);audit($pdo,'Recorded payment','Supplier',(string)$_POST['supplier_id'],'KSh '.$_POST['amount']);$msg='Supplier payment recorded.';}
  elseif($a==='branch'){ $q=$pdo->prepare('INSERT INTO branches(name,code,address,phone) VALUES(?,?,?,?)');$q->execute([trim($_POST['name']),strtoupper(trim($_POST['code'])),trim($_POST['address']),trim($_POST['phone'])]);audit($pdo,'Created','Branch',(string)$pdo->lastInsertId(),$_POST['name']);$msg='Branch added. Multi-branch stock/sales routing must be configured before operating additional tills.';}
  elseif($a==='queue_notice'){ $channel=$_POST['channel'];$recipient=trim($_POST['recipient']);$message=trim($_POST['message']);if(!$recipient||!$message)throw new RuntimeException('Enter recipient and message.');$q=$pdo->prepare("INSERT INTO notification_outbox(channel,recipient,message) VALUES(?,?,?)");$q->execute([$channel,$recipient,$message]);$msg='Notification queued. A compatible SMS/WhatsApp gateway still needs to be configured to deliver it.';}
 } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$err=$e->getMessage();}
}
$products=$pdo->query('SELECT id,name,sku,stock FROM products ORDER BY name')->fetchAll();
$cats=$pdo->query('SELECT * FROM product_categories ORDER BY name')->fetchAll();
$customers=$pdo->query('SELECT * FROM customers ORDER BY id DESC LIMIT 30')->fetchAll();
$suppliers=$pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
$adjustments=$pdo->query('SELECT a.*,p.name,u.full_name FROM stock_adjustments a JOIN products p ON p.id=a.product_id LEFT JOIN users u ON u.id=a.recorded_by ORDER BY a.id DESC LIMIT 30')->fetchAll();
$stocktakes=$pdo->query('SELECT * FROM stocktakes ORDER BY id DESC LIMIT 15')->fetchAll();
$payments=$pdo->query('SELECT sp.*,s.name supplier FROM supplier_payments sp JOIN suppliers s ON s.id=sp.supplier_id ORDER BY sp.id DESC LIMIT 30')->fetchAll();
$logs=$pdo->query('SELECT a.*,u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 40')->fetchAll();
$notices=$pdo->query('SELECT * FROM notification_outbox ORDER BY id DESC LIMIT 20')->fetchAll();
$branches=$pdo->query('SELECT * FROM branches ORDER BY id')->fetchAll();
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Operations centre | Pamoja Supermarket</title>
        <link rel="stylesheet" href="style.css?v=20261223-premium">
        <style>
.feature-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:16px}
.feature-card{border:1px solid #e1e7ef;border-radius:12px;padding:16px;background:#fff}
.feature-card h2{font-size:18px;margin:0 0 12px}
.feature-card form{display:grid;gap:9px}
.feature-card input,.feature-card select,.feature-card textarea{width:100%;padding:9px;border:1px solid #ccd5e0;border-radius:7px}
.feature-card label{font-size:13px;font-weight:600}.wide{grid-column:1/-1}.table-wrap{overflow:auto}.small{font-size:12px;color:#657386}
</style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">
        <img src="assets/pamoja-supermarket-logo.png" alt="Pamoja Supermarket">
    </a>
    <nav>
        <a href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="pos.php">New sale</a>
        <a href="sales.php">Sales</a>
        <a href="analytics.php">Profit &amp; Loss</a>
        <a class="active" href="operations.php">More features</a>
        <a href="users.php">Staff</a>
        <a href="logout.php">Sign out</a>
    </nav>
</header>
<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">ADMINISTRATION</p>
            <h1>Operations centre</h1>
            <p class="muted">Customers, inventory controls, branches, supplier payments and audit records.</p>
        </div>
    </section>
<?php if($msg):?>
    <div class="notice success"><?=htmlspecialchars($msg)?></div>
    <?php endif;?><?php if($err):?>
        <div class="notice error"><?=htmlspecialchars($err)?></div>
        <?php endif;?>
<section class="feature-grid">
<article class="feature-card">
    <h2>Product categories</h2>
    <form method="post">
        <input type="hidden" name="action" value="category">
        <label>Category name
            <input name="name" required placeholder="Beverages">
        </label>
        <label>Description
            <input name="description"></label>
            <button class="button">Add category</button>
        </form>
        <p class="small">Categories are recorded here; assign products to categories from the product editor after setup.</p>
        <?php foreach($cats as $c):?>
            <p><?=htmlspecialchars($c['name'])?></p>
            <?php endforeach;?>
        </article>
<article class="feature-card">
    <h2>Customer management</h2>
    <form method="post">
        <input type="hidden" name="action" value="customer">
        <label>Full name
            <input name="full_name" required>
        </label>
        <label>Phone
            <input name="phone">
        </label>
        <label>Email
            <input name="email" type="email">
        </label>
        <button class="button">Add customer</button>
    </form>
    <p class="small">Customer profiles and loyalty points.</p>
    <?php foreach($customers as $c):?>
        <p><?=htmlspecialchars($c['full_name'])?> · <?=htmlspecialchars($c['phone']??'—')?> · <?= (int)$c['loyalty_points']?> points
    </p>
    <?php endforeach;?>
    </article>
<article class="feature-card">
    <h2>Stock adjustment</h2><form method="post"><input type="hidden" name="action" value="adjust"><label>Product<select name="product_id"><?php foreach($products as $p):?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (stock <?=$p['stock']?>)</option><?php endforeach;?></select></label><label>Quantity change (+/-)<input type="number" name="quantity_change" required></label><label>Reason<select name="reason"><?php foreach(['Damaged','Expired','Lost','Found','Correction','Other'] as $v):?><option><?=$v?></option><?php endforeach;?></select></label><label>Notes<input name="notes"></label><button class="button">Record adjustment</button></form></article>
<article class="feature-card"><h2>Physical stocktake</h2><form method="post"><input type="hidden" name="action" value="stocktake"><label>Stocktake title<input name="title" required placeholder="December monthly stocktake"></label><button class="button">Start stocktake</button></form><?php foreach($stocktakes as $s):?><p>#<?=$s['id']?> <?=htmlspecialchars($s['title'])?> · <?=$s['status']?> <a href="stocktake.php?id=<?=$s['id']?>">Open count sheet</a></p><?php endforeach;?></article>
<article class="feature-card"><h2>Supplier payments</h2><form method="post"><input type="hidden" name="action" value="supplier_payment"><label>Supplier<select name="supplier_id" required><?php foreach($suppliers as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['name'])?></option><?php endforeach;?></select></label><label>Amount (KSh)<input name="amount" type="number" min=".01" step=".01" required></label><label>Method<input name="payment_method" value="Cash" required></label><label>Reference<input name="reference_no"></label><label>Date<input name="payment_date" type="date" value="<?=date('Y-m-d')?>"></label><button class="button">Record payment</button></form><?php foreach($payments as $p):?><p><?=htmlspecialchars($p['supplier'])?> · KSh <?=number_format($p['amount'],2)?> · <?=htmlspecialchars($p['payment_date'])?></p><?php endforeach;?></article>
<article class="feature-card"><h2>Branches</h2><form method="post"><input type="hidden" name="action" value="branch"><label>Branch name<input name="name" required></label><label>Branch code<input name="code" required></label><label>Address<input name="address"></label><label>Phone<input name="phone"></label><button class="button">Add branch</button></form><?php foreach($branches as $b):?><p><?=htmlspecialchars($b['name'])?> (<?=htmlspecialchars($b['code'])?>)</p><?php endforeach;?></article>
<article class="feature-card"><h2>SMS / WhatsApp notifications</h2><form method="post"><input type="hidden" name="action" value="queue_notice"><label>Channel<select name="channel"><option>SMS</option><option>WhatsApp</option></select></label><label>Recipient<input name="recipient" placeholder="+254..." required></label><label>Message<textarea name="message" required></textarea></label><button class="button">Queue notification</button></form><p class="small">Messages are queued only. Connect an approved SMS or WhatsApp Business API provider to send them.</p><?php foreach($notices as $n):?><p><?=htmlspecialchars($n['channel'])?> · <?=htmlspecialchars($n['recipient'])?> · <?=$n['status']?></p><?php endforeach;?></article>
<article class="feature-card"><h2>Data exports and backups</h2><p><a class="button" href="export.php?type=sales">Export sales CSV</a></p><p><a class="button" href="export.php?type=products">Export products CSV</a></p><p><a class="button" href="export.php?type=expenses">Export expenses CSV</a></p><p><a class="button secondary" href="backup.php">Download database backup</a></p><p class="small">Keep downloaded backups in a secure location.</p></article>
<article class="feature-card"><h2>Discount control</h2><p>Discount amounts can be stored per sale. Configure cashier permissions and apply discounts through the checkout screen; admin approval controls should be enforced before live use.</p><a href="users.php">Manage staff accounts</a></article>
<article class="feature-card"><h2>Sales returns and refunds</h2><p>Open a completed receipt to review eligible sale items and process returns.</p><a class="button" href="returns.php">Manage returns</a></article>
<article class="feature-card wide"><h2>Recent audit trail</h2><div class="table-wrap"><table><thead><tr><th>When</th><th>User</th><th>Action</th><th>Record</th><th>Details</th></tr></thead><tbody><?php foreach($logs as $l):?><tr><td><?=htmlspecialchars($l['created_at'])?></td><td><?=htmlspecialchars($l['full_name']??'System')?></td><td><?=htmlspecialchars($l['action'])?></td><td><?=htmlspecialchars($l['entity_type'].' '.$l['entity_id'])?></td><td><?=htmlspecialchars($l['details']??'')?></td></tr><?php endforeach;?></tbody></table></div></article>
<article class="feature-card wide"><h2>Stock adjustment history</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Product</th><th>Change</th><th>Reason</th><th>Recorded by</th></tr></thead><tbody><?php foreach($adjustments as $a):?><tr><td><?=$a['created_at']?></td><td><?=htmlspecialchars($a['name'])?></td><td><?=$a['quantity_change']>0?'+':''?><?=$a['quantity_change']?></td><td><?=htmlspecialchars($a['reason'])?></td><td><?=htmlspecialchars($a['full_name']??'—')?></td></tr><?php endforeach;?></tbody></table></div></article>
</section></main></body></html>