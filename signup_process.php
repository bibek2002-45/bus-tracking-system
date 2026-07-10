<?php
require 'config.php';

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$pass = trim($_POST['password'] ?? '');
$role = trim($_POST['role'] ?? '');

if(!$name || !$email || !$pass || !$role){ die("Missing fields"); }

$hash = password_hash($pass, PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,?)");
$stmt->bind_param("ssss", $name, $email, $hash, $role);

if ($stmt->execute()) {
  echo "<div class='container'><div class='card'><h3>Signup successful</h3><p><a href='login.php'>Login now</a></p></div></div>";
} else {
  echo "<div class='container'><div class='card'><h3>Error</h3><p>".e($stmt->error)."</p><p><a href='signup.php'>Back</a></p></div></div>";
}
