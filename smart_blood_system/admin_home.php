<?php
session_start();
require_once "config/db.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ADMIN') { header("Location: index.php"); exit; }

$hstmt = $conn->prepare("SELECT hospital_id,hospital_name,location,donor_count,units_available,appointment_count FROM hospitals ORDER BY hospital_id");
$hstmt->execute();
$res = $hstmt->get_result();
$hospitals = $res->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hospital Admin Dashboard</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="page-title">
    <div class="container">
      <h1>🏥 Hospital Admin Dashboard</h1>
      <p>Welcome, <?= htmlspecialchars($_SESSION['name']) ?> • Manage All Hospitals</p>
    </div>
  </div>

  <div class="main-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
      <h2 style="margin: 0;">All Registered Hospitals</h2>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>Hospital ID</th>
          <th>Hospital Name</th>
          <th>Location</th>
          <th>Donors</th>
          <th>Units Available</th>
          <th>Appointments</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($hospitals as $h): ?>
          <tr>
            <td><?= $h['hospital_id'] ?></td>
            <td><strong><?= htmlspecialchars($h['hospital_name']) ?></strong></td>
            <td><?= htmlspecialchars($h['location']) ?></td>
            <td><?= $h['donor_count'] ?></td>
            <td><?= $h['units_available'] ?></td>
            <td><?= $h['appointment_count'] ?></td>
            <td>
              <a class="link" href="hospital_page.php?id=<?= $h['hospital_id'] ?>">Open Dashboard →</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
