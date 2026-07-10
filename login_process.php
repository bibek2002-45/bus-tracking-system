<?php
require 'config.php';

$email = trim($_POST['email'] ?? '');
$pass  = trim($_POST['password'] ?? '');
$role  = trim($_POST['role'] ?? '');

$stmt = $conn->prepare("SELECT id,name,email,password_hash,role FROM users WHERE email=? AND role=? LIMIT 1");
$stmt->bind_param("ss", $email, $role);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();

if ($user && password_verify($pass, $user['password_hash'])) {
  $_SESSION['user'] = $user;
  header("Location: {$role}_dashboard.php");
  exit;
}
echo "<div class='container'><div class='card'><h3>Login failed</h3><p>Check your email/password/role.</p><p><a href='login.php'>Back to login</a></p></div></div>";
