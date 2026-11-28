<?php
session_start();
if(isset($_SESSION['admin_id'])){header('Location: admin.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $pdo=new PDO('mysql:host=localhost;dbname=curtin_ict;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $q=$pdo->prepare('SELECT * FROM admin_users WHERE username=? LIMIT 1');
 $q->execute([trim($_POST['username']??'')]); $a=$q->fetch(PDO::FETCH_ASSOC);
 if($a && password_verify($_POST['password']??'',$a['password_hash'])){
  session_regenerate_id(true); $_SESSION['admin_id']=$a['id']; $_SESSION['admin_username']=$a['username'];
  header('Location: admin.php'); exit;
 }
 $error='Invalid username or password.';
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="style.css">
<style>.login{max-width:430px;margin:60px auto;padding:28px;background:#fff;border-radius:10px;box-shadow:0 2px 12px #0002}.login label{display:block;margin:15px 0 6px}.login input{width:100%;box-sizing:border-box;padding:11px}.login button{margin-top:18px;width:100%;padding:11px}.error{color:#b00020;font-weight:bold}</style></head>
<body><header><h1>CURTIN UNIVERSITY OF TECHNOLOGY</h1><p>ICT Department</p></header>
<main class="login"><h2>Administrator Login</h2><?php if($error):?><p class="error"><?=htmlspecialchars($error)?></p><?php endif;?>
<form method="post"><label>Username</label><input name="username" required autofocus><label>Password</label><input type="password" name="password" required><button type="submit">Login</button></form>
<p><a href="index.html">Back to Home</a></p></main><footer>ICT Department &copy; 2026</footer></body></html>