<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'MAINADMIN') {
    header("Location: index.php");
    exit;
}

$hid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$hid) die("Invalid hospital.");

// Get existing hospital data
$stmt = $conn->prepare("SELECT hospital_id, hospital_name, location, username, password FROM hospitals WHERE hospital_id=? LIMIT 1");
$stmt->bind_param("i", $hid);
$stmt->execute();
$hospital = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hospital) die("Hospital not found.");

$msg = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_name = trim($_POST['hospital_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($hospital_name) || empty($location) || empty($username)) {
        $msg = "Hospital Name, Location, and Username are required.";
        $error = true;
    } else {
        // Check if new username already exists (but allow current username)
        $check = $conn->prepare("SELECT hospital_id FROM hospitals WHERE username=? AND hospital_id!=? LIMIT 1");
        $check->bind_param("si", $username, $hid);
        $check->execute();
        $check_result = $check->get_result();
        $check->close();

        if ($check_result->num_rows > 0) {
            $msg = "Username already exists. Please choose another.";
            $error = true;
        } else {
            // Update hospital
            if (!empty($password)) {
                // Update with new password
                if (strlen($password) < 5) {
                    $msg = "Password must be at least 5 characters.";
                    $error = true;
                } else {
                    $stmt = $conn->prepare("UPDATE hospitals SET hospital_name=?, location=?, username=?, password=? WHERE hospital_id=?");
                    $stmt->bind_param("ssssi", $hospital_name, $location, $username, $password, $hid);
                    
                    if ($stmt->execute()) {
                        $msg = "✓ Hospital updated successfully!";
                        $error = false;
                        $hospital['hospital_name'] = $hospital_name;
                        $hospital['location'] = $location;
                        $hospital['username'] = $username;
                        $hospital['password'] = $password;
                    } else {
                        $msg = "Error updating hospital: " . $stmt->error;
                        $error = true;
                    }
                    $stmt->close();
                }
            } else {
                // Update without password
                $stmt = $conn->prepare("UPDATE hospitals SET hospital_name=?, location=?, username=? WHERE hospital_id=?");
                $stmt->bind_param("sssi", $hospital_name, $location, $username, $hid);
                
                if ($stmt->execute()) {
                    $msg = "✓ Hospital updated successfully!";
                    $error = false;
                    $hospital['hospital_name'] = $hospital_name;
                    $hospital['location'] = $location;
                    $hospital['username'] = $username;
                } else {
                    $msg = "Error updating hospital: " . $stmt->error;
                    $error = true;
                }
                $stmt->close();
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Hospital - <?= htmlspecialchars($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="page-title">
    <div class="container">
        <h1>✏️ Edit Hospital</h1>
        <p><?= htmlspecialchars($hospital['hospital_name']) ?></p>
    </div>
</div>

<div class="main-container" style="max-width: 600px; margin: 48px auto;">

    <div style="display: flex; gap: 12px; margin-bottom: 24px;">
        <a class="btn secondary" href="mainadmin_dashboard.php">← Back to Dashboard</a>
        <a class="btn secondary" href="mainadmin_view_hospital.php?id=<?= $hid ?>">View Hospital</a>
    </div>

    <?php if ($msg): ?>
        <div class="alert <?= $error ? 'error' : 'success' ?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>Update Hospital Details</h3>

        <form method="post">
            <div class="form-row">
                <label>Hospital Name *</label>
                <input type="text" name="hospital_name" required placeholder="e.g. Apollo Hospital"
                    value="<?= htmlspecialchars($hospital['hospital_name']) ?>">
            </div>

            <div class="form-row">
                <label>Location *</label>
                <input type="text" name="location" required placeholder="e.g. Chennai, India"
                    value="<?= htmlspecialchars($hospital['location']) ?>">
            </div>

            <div class="form-row">
                <label>Hospital Username *</label>
                <input type="text" name="username" required placeholder="Hospital login username"
                    value="<?= htmlspecialchars($hospital['username']) ?>">
                <small style="color: var(--text-light); margin-top: 4px;">This is what hospital staff will use to login</small>
            </div>

            <div class="form-row">
                <label>Hospital Password (Leave empty to keep current)</label>
                <input type="password" name="password" placeholder="New password (optional)" minlength="5">
                <small style="color: var(--text-light); margin-top: 4px;">Minimum 5 characters. Leave blank if you don't want to change it.</small>
            </div>

            <div style="background: #f5f5f5; padding: 12px; border-radius: 6px; margin: 16px 0; font-size: 12px;">
                <p style="margin: 0;"><strong>Current Hospital ID:</strong> <?= $hospital['hospital_id'] ?></p>
                <p style="margin: 4px 0 0 0; color: var(--text-light);">This ID cannot be changed.</p>
            </div>

            <button class="btn" type="submit" style="width: 100%; padding: 16px; font-size: 16px;">
                ✓ Update Hospital
            </button>
        </form>
    </div>

</div>

</body>
</html>
