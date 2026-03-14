<?php
require_once 'includes/config.php';
$users=[
    ['admin@hrmatrix.com','Admin@123'],
    ['hr@hrmatrix.com','Hr@123'],
    ['emp@hrmatrix.com','Emp@123'],
];
$done=[];
foreach($users as $u){
    $hash=password_hash($u[1],PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE users SET password=? WHERE email=?")->execute([$hash,$u[0]]);
    $done[]=$u[0].' ✅';
}
?><!DOCTYPE html><html><head><title>Fix Passwords</title>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet"/>
<style>body{font-family:'Instrument Sans',sans-serif;background:#0D1117;color:#E6EDF3;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
.box{background:#161B22;border:1px solid #30363D;border-radius:12px;padding:40px;max-width:480px;width:100%;}
h2{color:#2EA043;margin-bottom:20px;}p{padding:10px 0;border-bottom:1px solid #30363D;font-size:14px;}
.note{margin-top:20px;color:#D29922;font-size:13px;background:rgba(210,153,34,.1);padding:12px;border-radius:8px;}
a{display:block;margin-top:20px;background:#C84B2F;color:#fff;text-align:center;padding:12px;border-radius:8px;text-decoration:none;font-weight:600;}
</style></head><body><div class="box">
<h2>✅ Passwords Fixed!</h2>
<?php foreach($done as $d): ?><p><?= $d ?></p><?php endforeach; ?>
<div class="note">⚠️ <strong>Delete this file now!</strong><br>Remove fix_passwords.php from your server.</div>
<a href="index.php">→ Go to Login</a>
</div></body></html>
