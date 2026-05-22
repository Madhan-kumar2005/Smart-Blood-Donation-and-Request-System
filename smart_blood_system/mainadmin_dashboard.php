<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'MAINADMIN') {
    header("Location: index.php");
    exit;
}

// Get all hospitals - ADDED username AND password to SELECT
$stmt = $conn->prepare("SELECT hospital_id, hospital_name, location, username, password, donor_count, units_available, appointment_count FROM hospitals ORDER BY hospital_id");
$stmt->execute();
$hospitals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Main Admin Dashboard</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="page-title">
    <div class="container">
        <h1>🌐 Main Admin Dashboard</h1>
        <p>Website Owner • Manage All Hospitals</p>
    </div>
</div>

<div class="main-container">

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 style="margin: 0;">All Registered Hospitals</h2>
        <div style="display: flex; gap: 12px;">
            <a class="btn" href="mainadmin_add_hospital.php" style="background: linear-gradient(135deg, #06d6a0 0%, #00c896 100%);">
                ➕ Add New Hospital
            </a>
            <a class="btn secondary" href="logout.php">Logout</a>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Hospital ID</th>
                <th>Hospital Name</th>
                <th>Location</th>
                <th>Username</th>
                <th>Donors</th>
                <th>Units Available</th>
                <th>Scheduled</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($hospitals as $h): ?>
                <tr>
                    <td><?= $h['hospital_id'] ?></td>
                    <td><strong><?= htmlspecialchars($h['hospital_name']) ?></strong></td>
                    <td><?= htmlspecialchars($h['location']) ?></td>
                    <td>
                        <?php 
                        if (!empty($h['username'])) {
                            echo htmlspecialchars($h['username']);
                        } else {
                            echo '<span style="color: #999;">Not Set</span>';
                        }
                        ?>
                    </td>
                    <td><?= $h['donor_count'] ?></td>
                    <td><?= $h['units_available'] ?></td>
                    <td><?= $h['appointment_count'] ?></td>
                    <td>
                        <a class="link" href="mainadmin_view_hospital.php?id=<?= $h['hospital_id'] ?>">View →</a>
                        <a class="link" href="mainadmin_edit_hospital.php?id=<?= $h['hospital_id'] ?>">Edit →</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (count($hospitals) === 0): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-light);">
            <p>No hospitals added yet.</p>
            <a class="btn" href="mainadmin_add_hospital.php" style="margin-top: 16px;">
                ➕ Add First Hospital
            </a>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
