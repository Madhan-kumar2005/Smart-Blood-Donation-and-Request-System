<?php
session_start();
require_once "config/db.php";
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'MAINADMIN') header("Location: mainadmin_dashboard.php");
    if ($_SESSION['role'] === 'ADMIN') header("Location: admin_home.php");
    if ($_SESSION['role'] === 'RECIPIENT') header("Location: recipient_home.php");
    if ($_SESSION['role'] === 'DONOR') header("Location: donor_home.php");
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Blood Donation System - Login</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="page-title">
  <div class="container">
    <h1>🩸 Smart Blood Donation & Request System</h1>
    <p>Secure Portal • Connecting Donors, Recipients and Hospitals</p>
  </div>
</div>

<div style="max-width: 600px; margin: 48px auto; padding: 0 24px;">
  <div class="card" style="padding: 48px 40px;">
    <h3 style="text-align: center; margin-bottom: 32px; font-size: 24px;">Login</h3>
    
    <form action="login_check.php" method="post">
      <div class="form-row">
        <label>Role</label>
        <select name="role" required>
          <option value="">-- Select Role --</option>
          <option value="MAINADMIN">Main Admin</option>
          <option value="ADMIN">Hospital Administrator</option>
          <option value="DONOR">Blood Donor</option>
          <option value="RECIPIENT">Recipient</option>
        </select>
      </div>

      <div class="form-row">
        <label>Username</label>
        <input type="text" name="username" required placeholder="Username">
      </div>

      <div class="form-row">
        <label>Password</label>
        <input type="password" name="password" placeholder="Password">
      </div>

      <button class="btn" type="submit" style="width: 100%; padding: 16px; font-size: 16px;">
        Login
      </button>
    </form>
  </div>

  <div class="footer">
    Smart Blood Donation System © 2025 • Saving Lives Together
  </div>
</div>

</body>
</html>
