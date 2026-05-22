<?php 
session_start();
require_once "config/db.php";

$hid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$hid) die("Invalid hospital");

$q = $conn->prepare("SELECT hospital_name FROM hospitals WHERE hospital_id=? LIMIT 1");
$q->bind_param("i", $hid);
$q->execute();
$r = $q->get_result();
if (!$r->num_rows) die("Hospital not found");
$hospital = $r->fetch_assoc();
$q->close();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Public Donors — <?= htmlspecialchars($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="page-title">
  <div class="container">
      <h1>📋 Public Donor List</h1>
      <p><?= htmlspecialchars($hospital['hospital_name']) ?> • Read-Only View</p>
  </div>
</div>

<div class="main-container">

<p><a class="btn secondary" href="hospital_page.php?id=<?= $hid ?>">← Back to Hospital Login</a></p>

<h3>All Registered Donors (Read Only)</h3>

<?php
$stmt = $conn->prepare("
    SELECT DISTINCT d.donor_id, d.name, d.blood_group, d.location
    FROM donors d
    JOIN donations x ON d.donor_id = x.donor_id
    WHERE x.hospital_id = ?
    ORDER BY d.donor_id DESC
");
$stmt->bind_param("i", $hid);
$stmt->execute();
$rows = $stmt->get_result();

if ($rows->num_rows == 0) {
    echo "<p class='note'>No donors available for this hospital.</p>";
} else {
    echo "<table class='table'>
            <thead>
                <tr>
                    <th>Donor ID</th>
                    <th>Name</th>
                    <th>Blood Group</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>";
    while ($d = $rows->fetch_assoc()) {
        echo "<tr>
                <td>{$d['donor_id']}</td>
                <td><strong>".htmlspecialchars($d['name'])."</strong></td>
                <td>{$d['blood_group']}</td>
                <td>".htmlspecialchars($d['location'])."</td>
              </tr>";
    }
    echo "</tbody></table>";
}

$stmt->close();
?>

</div>
</body>
</html>
