<?php
session_start();
require_once "config/db.php";
if (!isset($_SESSION['role']) || $_SESSION['role']!=='RECIPIENT') header("Location: index.php");
$hid = isset($_GET['hid']) ? (int)$_GET['hid'] : 0;
if (!$hid) die("Invalid hospital");

$hstmt = $conn->prepare("SELECT hospital_name FROM hospitals WHERE hospital_id=? LIMIT 1");
$hstmt->bind_param("i",$hid); $hstmt->execute(); $hres = $hstmt->get_result();
$hospital = $hres->fetch_assoc(); $hstmt->close();

$dstmt = $conn->prepare("
    SELECT 
        d.donor_id,
        d.name,
        d.blood_group,
        d.location
    FROM donors d
    JOIN appointments a ON a.donor_id = d.donor_id
    WHERE a.hospital_id = ?
    GROUP BY d.donor_id, d.name, d.blood_group, d.location
    ORDER BY d.donor_id DESC
");
$dstmt->bind_param("i",$hid); $dstmt->execute(); $dres = $dstmt->get_result();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Donors at <?=htmlspecialchars($hospital['hospital_name'])?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="page-title">
    <div class="container">
      <h1>👥 Donor List</h1>
      <p><?=htmlspecialchars($hospital['hospital_name'])?> • All Registered Donors</p>
    </div>
  </div>

  <div class="main-container">
    <div style="display: flex; gap: 12px; margin-bottom: 24px;">
      <a class="btn secondary" href="recipient_home.php">← Back</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>

    <h2>Available Donors</h2>
    <table class="table">
      <thead>
        <tr>
          <th>Donor ID</th>
          <th>Name</th>
          <th>Location</th>
          <th>Blood Group</th>
        </tr>
      </thead>
      <tbody>
        <?php while($d = $dres->fetch_assoc()): ?>
          <tr>
            <td><?=$d['donor_id']?></td>
            <td><strong><?=htmlspecialchars($d['name'])?></strong></td>
            <td><?=htmlspecialchars($d['location'])?></td>
            <td><?=htmlspecialchars($d['blood_group'])?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
