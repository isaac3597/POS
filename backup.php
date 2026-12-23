<?php
require_once 'config.php';require_once 'auth.php';require_role(['admin']);
$tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);$filename='pamoja_pos_backup_'.date('Ymd_His').'.sql';
header('Content-Type: application/sql; charset=utf-8');header('Content-Disposition: attachment; filename="'.$filename.'"');
echo "-- Pamoja Supermarket POS database backup\nSET FOREIGN_KEY_CHECKS=0;\n";
foreach($tables as $table){$safe=str_replace('`','``',$table);$create=$pdo->query("SHOW CREATE TABLE `$safe`")->fetch(PDO::FETCH_NUM);echo "\nDROP TABLE IF EXISTS `$safe`;\n".$create[1].";\n";$rows=$pdo->query("SELECT * FROM `$safe`");while($row=$rows->fetch(PDO::FETCH_ASSOC)){ $cols=array_map(fn($c)=>'`'.str_replace('`','``',$c).'`',array_keys($row));$vals=array_map(fn($v)=>$v===null?'NULL':$pdo->quote((string)$v),array_values($row));echo "INSERT INTO `$safe` (".implode(',',$cols).") VALUES (".implode(',',$vals).");\n";}}
echo "SET FOREIGN_KEY_CHECKS=1;\n";exit;
