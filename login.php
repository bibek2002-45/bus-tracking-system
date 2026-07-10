<?php 
require 'config.php'; 

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['user'])) {
    header("Location: " . $_SESSION['user']['role'] . "_dashboard.php");
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Bus Tracking — Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="nav">
    <div>Real-Time Bus Tracking</div>
    <div class="grow"></div>
    <a href="signup.php">Sign up</a>
  </div>

  <div class="container">
    <div class="card" style="max-width:420px;margin:auto">
      <h2>Sign in</h2>
      <form method="post" action="login_process.php">
        <label>Email</label>
        <input name="email" type="email" required>

        <label>Password</label>
        <input name="password" type="password" required>

        <label>Role</label>
        <select name="role" required>
          <option value="admin">Admin</option>
          <option value="driver">Driver</option>
          <option value="parent">Parent</option>
        </select>

        <button type="submit" style="margin-top:10px">Login</button>
      </form>
    </div>
  </div>
</body>
</html>
