<?php require 'config.php'; ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Bus Tracking — Sign up</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="nav">
    <div>Real-Time Bus Tracking</div>
    <div class="grow"></div>
    <a href="login.php">Login</a>
  </div>

  <div class="container">
    <div class="card" style="max-width:520px;margin:auto">
      <h2>Create account</h2>
      <form method="post" action="signup_process.php">
        <div class="row">
          <div>
            <label>Full name</label>
            <input name="name" required>
          </div>
          <div>
            <label>Email</label>
            <input name="email" type="email" required>
          </div>
        </div>
        <div class="row">
          <div>
            <label>Password</label>
            <input name="password" type="password" required>
          </div>
          <div>
            <label>Role</label>
            <select name="role" required>
              <option value="parent">Parent</option>
              <option value="driver">Driver</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <button type="submit">Sign up</button>
      </form>
    </div>
    <!-- Move the note OUTSIDE the card -->
    <p class="muted" style="margin-top:12px; text-align:center;">
      Admins can later link drivers and parents to buses.
    </p>
  </div>
</body>
</html>
