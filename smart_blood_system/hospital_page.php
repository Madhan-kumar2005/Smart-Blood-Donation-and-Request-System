<?php
session_start();
require_once "config/db.php";

function recalcHospital($conn, $hid) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE hospital_id=? AND status='SCHEDULED'");
    $stmt->bind_param("i", $hid);
    $stmt->execute();
    $stmt->bind_result($apc);
    $stmt->fetch();
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(DISTINCT donor_id) FROM donations WHERE hospital_id=?");
    $stmt->bind_param("i", $hid);
    $stmt->execute();
    $stmt->bind_result($dc);
    $stmt->fetch();
    $stmt->close();

    $stmt = $conn->prepare("SELECT IFNULL(SUM(units),0) FROM donations WHERE hospital_id=?");
    $stmt->bind_param("i", $hid);
    $stmt->execute();
    $stmt->bind_result($units);
    $stmt->fetch();
    $stmt->close();

    $u = $conn->prepare("UPDATE hospitals SET donor_count=?, units_available=?, appointment_count=? WHERE hospital_id=?");
    $u->bind_param("iiii", $dc, $units, $apc, $hid);
    $u->execute();
    $u->close();
}

$hid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($hid <= 0) die("Invalid hospital.");

$stmt = $conn->prepare("SELECT hospital_id, hospital_name, location, username, password, donor_count, units_available, appointment_count FROM hospitals WHERE hospital_id=? LIMIT 1");
$stmt->bind_param("i", $hid);
$stmt->execute();
$res = $stmt->get_result();
if (!$res->num_rows) die("Hospital not found.");
$hospital = $res->fetch_assoc();
$stmt->close();

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['hospital_admin']);
    header("Location: hospital_page.php?id=".$hid);
    exit;
}

$logged_in = (isset($_SESSION['hospital_admin']) && $_SESSION['hospital_admin'] === $hid);
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['hospital_login'])) {
        $uid = trim($_POST['userid']);
        $pwd = trim($_POST['password']);

        // ✅ FIXED: Compare with username AND password columns from database
        if ($uid === $hospital['username'] && $pwd === $hospital['password']) {
            $_SESSION['hospital_admin'] = $hid;
            $_SESSION['name'] = $hospital['hospital_name'];
            $logged_in = true;
            $msg = "Login successful!";
        } else {
            $msg = "Invalid username or password.";
            $logged_in = false;
        }
    }

    if ($logged_in && isset($_POST['add_appointment'])) {
        $dphone = trim($_POST['donor_phone']);
        $dname  = trim($_POST['donor_name']);
        $bg     = trim($_POST['blood_group']);
        $email  = trim($_POST['donor_email']);
        $dloc   = trim($_POST['donor_location']);
        $last   = empty($_POST['last_donation']) ? null : $_POST['last_donation'];
        $appdate = $_POST['appointment_date'];

        $donor_id = null;
        $useLast = null;

        if (!empty($dphone)) {
            $q = $conn->prepare("SELECT donor_id, last_donation, email, blood_group FROM donors WHERE phone=? LIMIT 1");
            $q->bind_param("s", $dphone);
            $q->execute();
            $qr = $q->get_result();

            if ($qr->num_rows === 1) {
                $dr = $qr->fetch_assoc();
                $donor_id = $dr['donor_id'];
                $useLast = $dr['last_donation'];
                $email = $dr['email'];
            }
            $q->close();
        }

        if (!$useLast) {
            $useLast = $last;
        }

        if ($useLast) {
            $diff = (new DateTime($appdate))->diff(new DateTime($useLast))->days;

            if ($diff < 56) {
                $wait = 56 - $diff;
                $msg = "Not eligible to donate. Wait {$wait} more day(s).";
            }
        }

        if ($msg === "") {
            if (!$donor_id) {
                $ins = $conn->prepare("INSERT INTO donors (name,blood_group,location,phone,last_donation,email) VALUES (?,?,?,?,?,?)");
                $ins->bind_param("ssssss", $dname, $bg, $dloc, $dphone, $last, $email);
                $ins->execute();
                $donor_id = $ins->insert_id;
                $ins->close();
            }

            $ap = $conn->prepare("INSERT INTO appointments (hospital_id, donor_id, donor_name, donor_phone, donor_location, blood_group, last_donation, appointment_date, donor_email) VALUES (?,?,?,?,?,?,?,?,?)");
            $ap->bind_param("iississss", $hid, $donor_id, $dname, $dphone, $dloc, $bg, $last, $appdate, $email);
            $ap->execute();
            $ap->close();

            recalcHospital($conn, $hid);

            $msg = "Appointment created successfully.";
        }
    }
}

recalcHospital($conn, $hid);
$stmt = $conn->prepare("SELECT * FROM hospitals WHERE hospital_id=?");
$stmt->bind_param("i", $hid);
$stmt->execute();
$hospital = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($hospital['hospital_name']) ?> - Dashboard</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="page-title">
    <div class="container">
        <h1>🏥 <?= htmlspecialchars($hospital['hospital_name']) ?></h1>
        <p><?= htmlspecialchars($hospital['location']) ?> • Donors: <?= $hospital['donor_count'] ?> • Units: <?= $hospital['units_available'] ?> • Scheduled: <?= $hospital['appointment_count'] ?></p>
    </div>
</div>

<div class="main-container">

<div style="display: flex; gap: 12px; margin-bottom: 32px;">
    <a class="btn secondary" href="index.php">← Back to Login</a>
    <?php if ($logged_in): ?>
        <a class="btn secondary" href="hospital_page.php?id=<?= $hid ?>&action=logout">Logout</a>
    <?php endif; ?>
</div>

<?php if (!$logged_in): ?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <h3>🔐 Hospital Staff Login</h3>

    <?php if ($msg) echo "<div class='alert " . (strpos($msg, 'successful') ? 'success' : 'error') . "'>{$msg}</div>"; ?>

    <form method="post">
        <div class="form-row">
            <label>Username</label>
            <input type="text" name="userid" required placeholder="Enter hospital username">
            <small style="color: var(--text-light); margin-top: 4px;">Provided by Main Admin</small>
        </div>

        <div class="form-row">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Enter hospital password">
            <small style="color: var(--text-light); margin-top: 4px;">Provided by Main Admin</small>
        </div>

        <button class="btn" name="hospital_login" style="width: 100%; padding: 16px;">✓ Login</button>
    </form>
</div>

<hr style="margin: 32px 0; border: none; border-top: 2px solid var(--border);">

<div style="text-align: center;">
    <a class="btn" href="hospital_public_donors.php?id=<?= $hid ?>">
        View Public Donor List (No Login Required) →
    </a>
</div>

<?php else: ?>

<div class="card">
    <h3>➕ Create New Appointment</h3>

    <?php if ($msg) echo "<div class='alert success'>{$msg}</div>"; ?>

    <form method="post">
        <input type="hidden" name="add_appointment" value="1">

        <div class="form-row">
            <label>Phone Number</label>
            <input type="text" id="h_phone" name="donor_phone" required placeholder="Phone Number">
        </div>

        <div id="h_existing_info" class="note" style="margin-bottom: 16px;"></div>

        <div class="form-row">
            <label>Donor Name</label>
            <input type="text" id="h_name" name="donor_name" required placeholder="Full Name">
        </div>

        <div class="form-row">
            <label>Blood Group</label>
            <input type="text" id="h_bg" name="blood_group" required placeholder="Blood Group">
        </div>

        <div class="form-row">
            <label>Email Address</label>
            <input type="email" id="h_email" name="donor_email" required placeholder="Email Address">
        </div>

        <div class="form-row">
            <label>Location</label>
            <input type="text" id="h_location" name="donor_location" required placeholder="Location">
        </div>

        <div class="form-row">
            <label>Last Donation Date</label>
            <input type="date" id="h_last" name="last_donation">
        </div>

        <div class="form-row">
            <label>Appointment Date</label>
            <input type="date" name="appointment_date" required>
        </div>

        <button class="btn" style="width: 100%; padding: 16px;">Create Appointment</button>
    </form>
</div>

<div style="margin-top: 24px; text-align: center;">
    <a class="btn" href="hospital_appointments.php?id=<?= $hid ?>">View All Appointments →</a>
</div>

<?php endif; ?>

</div>

<script>
function fetchHospitalDonor() {
    let phone = document.getElementById("h_phone").value.trim();
    if (phone.length < 5) return;

    fetch("get_last_donation.php?phone=" + encodeURIComponent(phone))
        .then(r => r.json())
        .then(data => {
            let info = document.getElementById("h_existing_info");
            let nameF = document.getElementById("h_name");
            let bgF   = document.getElementById("h_bg");
            let emailF = document.getElementById("h_email");
            let locF  = document.getElementById("h_location");
            let lastF = document.getElementById("h_last");

            if (data.found) {
                nameF.value = data.name || "";
                bgF.value = data.blood_group || "";
                emailF.value = data.email || "";
                lastF.value = data.last_donation || "";

                nameF.readOnly = true;
                bgF.readOnly = true;
                lastF.readOnly = true;
                emailF.readOnly = false;

                locF.value = "";
                locF.readOnly = false;

                info.innerHTML = "<strong style='color: var(--success);'>✓ Existing donor found</strong>";
            } else {
                nameF.value = "";
                bgF.value = "";
                emailF.value = "";
                locF.value = "";
                lastF.value = "";

                nameF.readOnly = false;
                bgF.readOnly = false;
                emailF.readOnly = false;
                locF.readOnly  = false;
                lastF.readOnly = false;

                info.innerHTML = "<strong style='color: var(--warning);'>⚠ New donor</strong>";
            }
        });
}

document.addEventListener("DOMContentLoaded", () => {
    document.getElementById("h_phone").addEventListener("keyup", fetchHospitalDonor);
    document.getElementById("h_phone").addEventListener("change", fetchHospitalDonor);
});
</script>

</body>
</html>
