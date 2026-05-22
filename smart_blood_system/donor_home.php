<?php
session_start();
require_once "config/db.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DONOR') header("Location: index.php");

$locs = $conn->query("SELECT DISTINCT location FROM hospitals ORDER BY location");
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Donor Portal - Book Appointment</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="page-title">
    <div class="container">
      <h1>🩸 Donor Portal</h1>
      <p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?> • Book Your Donation Appointment</p>
    </div>
  </div>

  <div class="main-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
      <h2 style="margin: 0;">Select Hospital Location</h2>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>

    <div class="card">
      <form method="get" action="donor_home.php">
        <div class="form-row" style="margin-bottom: 0;">
          <label>Choose Your Location</label>
          <select name="loc" onchange="this.form.submit()">
            <option value="">-- Select Location --</option>
            <?php while ($r = $locs->fetch_assoc()): ?>
              <option value="<?=htmlspecialchars($r['location'])?>" <?= (isset($_GET['loc']) && $_GET['loc']==$r['location'])? 'selected':'' ?>><?=htmlspecialchars($r['location'])?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </form>
    </div>

    <?php if (!empty($_GET['loc'])):
      $loc = $_GET['loc'];
      $hres = $conn->prepare("SELECT hospital_id,hospital_name,donor_count,units_available FROM hospitals WHERE location=?");
      $hres->bind_param("s",$loc); $hres->execute(); $hr = $hres->get_result();
    ?>
      <h3 style="margin-top: 32px;">🏥 Hospitals in <?=htmlspecialchars($loc)?></h3>
      <table class="table">
        <thead>
          <tr>
            <th>Hospital ID</th>
            <th>Hospital Name</th>
            <th>Registered Donors</th>
            <th>Units Available</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($h = $hr->fetch_assoc()): ?>
            <tr>
              <td><?=$h['hospital_id']?></td>
              <td><strong><?=htmlspecialchars($h['hospital_name'])?></strong></td>
              <td><?=$h['donor_count']?></td>
              <td><?=$h['units_available']?></td>
              <td>
                <a class="link" href="donor_appointment.php?hid=<?=$h['hospital_id']?>">Book Appointment →</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
