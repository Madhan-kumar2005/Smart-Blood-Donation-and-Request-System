<?php
session_start();
require_once "config/db.php";
if (!isset($_SESSION['role']) || $_SESSION['role']!=='RECIPIENT') header("Location: index.php");

$locs = $conn->query("SELECT DISTINCT location FROM hospitals ORDER BY location");
$selectedLocation = $_GET['loc'] ?? '';
$hospitals = [];
if ($selectedLocation) {
    $s = $conn->prepare("SELECT hospital_id,hospital_name,donor_count,units_available FROM hospitals WHERE location=?");
    $s->bind_param("s",$selectedLocation); $s->execute(); $hospitals = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recipient Portal - Find Blood</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="page-title">
    <div class="container">
      <h1>🔍 Recipient Portal</h1>
      <p>Welcome, <?=htmlspecialchars($_SESSION['name'])?> • Search Hospitals & Donors</p>
    </div>
  </div>

  <div class="main-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
      <h2 style="margin: 0;">Find Hospitals by Location</h2>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>

    <div class="card">
      <form method="get">
        <div class="form-row" style="margin-bottom: 0;">
          <label>Select Location</label>
          <select name="loc" onchange="this.form.submit()">
            <option value="">-- Choose Location --</option>
            <?php while($r=$locs->fetch_assoc()): ?>
              <option value="<?=htmlspecialchars($r['location'])?>" <?= ($selectedLocation==$r['location']?'selected':'')?>><?=htmlspecialchars($r['location'])?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </form>
    </div>

    <?php if ($selectedLocation): ?>
      <h3 style="margin-top: 32px;">🏥 Hospitals in <?=htmlspecialchars($selectedLocation)?></h3>
      <table class="table">
        <thead>
          <tr>
            <th>Hospital Name</th>
            <th>Registered Donors</th>
            <th>Units Available</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($hospitals as $h): ?>
            <tr>
              <td><strong><?=htmlspecialchars($h['hospital_name'])?></strong></td>
              <td><?=$h['donor_count']?></td>
              <td><?=$h['units_available']?></td>
              <td>
                <a class="link" href="recipient_view.php?hid=<?=$h['hospital_id']?>">View Donors →</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
