<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'MAINADMIN') {
    header("Location: index.php");
    exit;
}

$hid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$hid) die("Invalid hospital.");

$stmt = $conn->prepare("
    SELECT hospital_id, hospital_name, location, username, donor_count, units_available, appointment_count
    FROM hospitals WHERE hospital_id=? LIMIT 1
");
$stmt->bind_param("i", $hid);
$stmt->execute();
$hospital = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hospital) die("Hospital not found.");
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Hospital - <?= htmlspecialchars($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="page-title">
    <div class="container">
        <h1>🏥 <?= htmlspecialchars($hospital['hospital_name']) ?></h1>
        <p><?= htmlspecialchars($hospital['location']) ?></p>
    </div>
</div>

<div class="main-container" style="max-width: 600px; margin: 48px auto;">

    <div style="display: flex; gap: 12px; margin-bottom: 24px;">
        <a class="btn secondary" href="mainadmin_dashboard.php">← Back to Dashboard</a>
        <a class="btn" href="mainadmin_edit_hospital.php?id=<?= $hid ?>">✏️ Edit Hospital</a>
    </div>

    <div class="card">
        <h3>Hospital Information</h3>
        
        <div style="margin: 20px 0;">
            <p><strong>Hospital Name:</strong> <?= htmlspecialchars($hospital['hospital_name']) ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($hospital['location']) ?></p>
            <p><strong>Username:</strong> <?= htmlspecialchars($hospital['username']) ?></p>
            <p><strong>Hospital ID:</strong> <?= $hospital['hospital_id'] ?></p>
        </div>

        <hr style="margin: 20px 0; border: none; border-top: 1px solid var(--border);">

        <h4>Statistics</h4>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-top: 16px;">
            <div style="text-align: center; padding: 16px; background: var(--bg-light); border-radius: 8px;">
                <p style="font-size: 24px; font-weight: bold; margin: 0; color: var(--primary);">
                    <?= $hospital['donor_count'] ?>
                </p>
                <p style="margin: 4px 0 0 0; color: var(--text-gray);">Registered Donors</p>
            </div>
            <div style="text-align: center; padding: 16px; background: var(--bg-light); border-radius: 8px;">
                <p style="font-size: 24px; font-weight: bold; margin: 0; color: var(--primary);">
                    <?= $hospital['units_available'] ?>
                </p>
                <p style="margin: 4px 0 0 0; color: var(--text-gray);">Units Available</p>
            </div>
            <div style="text-align: center; padding: 16px; background: var(--bg-light); border-radius: 8px;">
                <p style="font-size: 24px; font-weight: bold; margin: 0; color: var(--primary);">
                    <?= $hospital['appointment_count'] ?>
                </p>
                <p style="margin: 4px 0 0 0; color: var(--text-gray);">Scheduled</p>
            </div>
        </div>
    </div>

</div>

</body>
</html>
