<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);
$id=(int)($_GET['id']??0);
if(!$id){header('Location: index.php');exit;}
$emp=$pdo->prepare("SELECT first_name,last_name FROM employees WHERE id=?");
$emp->execute([$id]); $emp=$emp->fetch();
if($emp){
    $pdo->prepare("DELETE FROM employees WHERE id=?")->execute([$id]);
    logActivity('Delete Employee','Employees','Deleted: '.$emp['first_name'].' '.$emp['last_name']);
    setFlash('success',$emp['first_name'].' deleted successfully.');
}
header('Location: index.php'); exit;
