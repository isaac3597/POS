<?php
require_once 'config.php';require_once 'auth.php';require_role(['admin']);
$type=$_GET['type']??'sales';$sets=[
'sales'=>['sales.csv','SELECT id,created_at,total,amount_paid,change_due,payment_method,discount_amount FROM sales ORDER BY id DESC'],
'products'=>['products.csv','SELECT id,name,sku,cost_price,price,stock,reorder_level,expiry_date FROM products ORDER BY name'],
'expenses'=>['expenses.csv','SELECT id,expense_date,description,amount FROM expenses ORDER BY expense_date DESC']];
if(!isset($sets[$type]))exit('Unknown export type.');[$filename,$sql]=$sets[$type];header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$filename.'"');$out=fopen('php://output','w');fputcsv($out,[]);$q=$pdo->query($sql);$first=true;while($row=$q->fetch(PDO::FETCH_ASSOC)){if($first){fputcsv($out,array_keys($row));$first=false;}fputcsv($out,$row);}fclose($out);exit;
