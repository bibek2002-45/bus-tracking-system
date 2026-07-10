<?php
// DB CONFIG
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "bus_tracking";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
  die("DB connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Session
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Helpers
function auth_required($role = null){
  if (!isset($_SESSION['user'])) {
    header("Location: login.php"); exit;
  }
  if ($role && $_SESSION['user']['role'] !== $role){
    http_response_code(403);
    echo "Forbidden (role ".$_SESSION['user']['role']." != $role)";
    exit;
  }
}
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
