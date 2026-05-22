<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'MAINADMIN') {
    header("Location: index.php");
    exit;
}

$msg = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_name = trim($_POST['hospital_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($hospital_name) || empty($location) || empty($username) || empty($password)) {
        $msg = "All fields are required.";
        $error = true;
    } elseif (strlen($password) < 5) {
        $msg = "Password must be at least 5 characters.";
        $error = true;
    } else {
        // Check if username already exists
        $check = $conn->prepare("SELECT hospital_id FROM hospitals WHERE username=? LIMIT 1");
        $check->bind_param("s", $username);
        $check->execute();
        $check_result = $check->get_result();
        $check->close();

        if ($check_result->num_rows > 0) {
            $msg = "Username already exists. Please choose another.";
            $error = true;
        } else {
            // Insert new hospital
            $stmt = $conn->prepare("
                INSERT INTO hospitals (hospital_name, location, username, password, donor_count, units_available, appointment_count)
                VALUES (?, ?, ?, ?, 0, 0, 0)
            ");
            $stmt->bind_param("ssss", $hospital_name, $location, $username, $password);

            if ($stmt->execute()) {
                $hospital_id = $stmt->insert_id;
                $stmt->close();
                $msg = "Hospital added successfully! ID: " . $hospital_id;
                $error = false;
                
                // Redirect after 2 seconds
                header("Refresh: 2; url=mainadmin_dashboard.php");
            } else {
                $msg = "Error adding hospital: " . $stmt->error;
                $error = true;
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
<title>Add Hospital</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="page-title">
    <div class="container">
        <h1>➕ Add New Hospital</h1>
        <p>Create a new hospital account in the system</p>
    </div>
</div>

<div class="main-container" style="max-width: 600px; margin: 48px auto;">

    <a class="btn secondary" href="mainadmin_dashboard.php" style="margin-bottom: 24px;">← Back to Dashboard</a>

    <?php if ($msg): ?>
        <div class="alert <?= $error ? 'error' : 'success' ?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>Hospital Details</h3>

        <form method="post">
            <div class="form-row">
                <label>Hospital Name *</label>
                <input type="text" name="hospital_name" required placeholder="e.g. Apollo Hospital" 
                    value="<?= htmlspecialchars($_POST['hospital_name'] ?? '') ?>">
            </div>

            <div class="form-row">
                <label>Location *</label>
                <input type="text" name="location" required placeholder="e.g. Chennai, India"
                    value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
            </div>

            <div class="form-row">
                <label>Hospital Username *</label>
                <input type="text" name="username" required placeholder="Hospital login username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                <small style="color: var(--text-light); margin-top: 4px;">This is what hospital staff will use to login</small>
            </div>

            <div class="form-row">
                <label>Hospital Password *</label>
                <input type="password" name="password" required placeholder="Hospital login password" 
                    minlength="5">
                <small style="color: var(--text-light); margin-top: 4px;">Minimum 5 characters</small>
            </div>

            <button class="btn" type="submit" style="width: 100%; padding: 16px; font-size: 16px;">
                ✓ Create Hospital
            </button>
        </form>
    </div>

</div>

</body>
</html>
