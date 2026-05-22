<?php
session_start();
require_once "config/db.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'DONOR') header("Location: index.php");

$hid = isset($_GET['hid']) ? (int)$_GET['hid'] : 0;
if (!$hid) die("Invalid hospital.");

$stmt = $conn->prepare("SELECT hospital_id, hospital_name, location FROM hospitals WHERE hospital_id=?");
$stmt->bind_param("i", $hid);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) die("Hospital not found.");
$hospital = $res->fetch_assoc();

$msg = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dname  = isset($_POST['name']) ? trim($_POST['name']) : '';
    $phone  = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $bg     = isset($_POST['blood_group']) ? trim($_POST['blood_group']) : '';
    $dloc   = isset($_POST['location']) ? trim($_POST['location']) : '';
    $demail = isset($_POST['email']) ? trim($_POST['email']) : null;
    $last   = isset($_POST['last_donation']) && $_POST['last_donation'] !== '' ? $_POST['last_donation'] : null;
    $appdate = isset($_POST['appointment_date']) ? $_POST['appointment_date'] : '';

    if (empty($dname) || empty($phone) || empty($appdate)) {
        $msg = "Name, Phone, and Appointment Date are required.";
    } else {
        $donor_id = null;

        $q = $conn->prepare("SELECT donor_id, last_donation, email FROM donors WHERE phone=? LIMIT 1");
        $q->bind_param("s", $phone);
        $q->execute();
        $qr = $q->get_result();

        if ($qr->num_rows === 1) {
            $dr = $qr->fetch_assoc();
            $donor_id = $dr['donor_id'];

            if ($dr['last_donation']) {
                $last = $dr['last_donation'];
            }

            if (empty($demail) && !empty($dr['email'])) {
                $demail = $dr['email'];
            }
        }
        $q->close();

        if ($last) {
            $diff = (new DateTime($appdate))->diff(new DateTime($last))->days;
            if ($diff < 56) {
                $msg = "Not eligible. Needs " . (56 - $diff) . " more day(s).";
            }
        }

        if ($msg === '') {
            if (!$donor_id) {
                $ins = $conn->prepare("INSERT INTO donors (name, blood_group, location, phone, last_donation, email) VALUES (?,?,?,?,?,?)");
                $ins->bind_param("ssssss", $dname, $bg, $dloc, $phone, $last, $demail);
                $ins->execute();
                $donor_id = $ins->insert_id;
                $ins->close();
            } else {
                if ($demail !== null) {
                    $up = $conn->prepare("UPDATE donors SET email=? WHERE donor_id=?");
                    $up->bind_param("si", $demail, $donor_id);
                    $up->execute();
                    $up->close();
                }
            }

            $ap = $conn->prepare("INSERT INTO appointments (hospital_id, donor_id, donor_name, donor_phone, donor_location, blood_group, last_donation, appointment_date, donor_email) VALUES (?,?,?,?,?,?,?,?,?)");
            $ap->bind_param("iississss", $hid, $donor_id, $dname, $phone, $dloc, $bg, $last, $appdate, $demail);
            $ap->execute();
            $ap->close();

            $msg = "Appointment booked successfully!";
            $success = true;
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Appointment - <?= htmlspecialchars($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="css/style.css">

<script>
function fetchDonorInfo() {
    let phone = document.getElementById("d_phone").value.trim();
    if (phone.length < 5) return;

    fetch("get_last_donation.php?phone=" + encodeURIComponent(phone))
        .then(res => res.json())
        .then(data => {
            let nameF = document.getElementById("d_name");
            let bgF   = document.getElementById("d_bg");
            let locF  = document.getElementById("d_location");
            let lastF = document.getElementById("d_last");
            let emailF = document.getElementById("d_email");
            let info  = document.getElementById("d_info");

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
                bgF.value   = "";
                locF.value  = "";
                lastF.value = "";
                emailF.value = "";

                nameF.readOnly = false;
                bgF.readOnly   = false;
                locF.readOnly  = false;
                lastF.readOnly = false;
                emailF.readOnly = false;

                info.innerHTML = "<strong style='color: var(--warning);'>⚠ New donor</strong>";
            }
        })
        .catch(err => console.error(err));
}
</script>

</head>
<body>

<div class="page-title">
    <div class="container">
        <h1>📝 Book Donation Appointment</h1>
        <p><?= htmlspecialchars($hospital['hospital_name']) ?> • <?= htmlspecialchars($hospital['location']) ?></p>
    </div>
</div>

<div class="main-container">

<div style="display: flex; gap: 12px; margin-bottom: 32px;">
    <a class="btn secondary" href="donor_home.php">← Back to Hospitals</a>
    <a class="btn secondary" href="logout.php">Logout</a>
</div>

<?php if ($msg): ?>
    <div class="alert <?= $success ? 'success' : 'error' ?>">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<div class="card" style="max-width: 700px; margin: 0 auto;">
    <h3 style="margin-bottom: 24px;">Complete Your Appointment Details</h3>

    <form method="post">

        <div class="form-row">
            <label>Phone Number</label>
            <input type="tel" id="d_phone" name="phone" required placeholder="Phone Number" value="<?= isset($phone) ? htmlspecialchars($phone) : '' ?>">
        </div>

        <div id="d_info" class="note" style="margin-bottom: 16px;"></div>

        <div class="form-row">
            <label>Full Name</label>
            <input type="text" id="d_name" name="name" required placeholder="Full Name" value="<?= isset($dname) ? htmlspecialchars($dname) : '' ?>">
        </div>

        <div class="form-row">
            <label>Email Address</label>
            <input type="email" id="d_email" name="email" placeholder="Email Address" value="<?= isset($demail) ? htmlspecialchars($demail) : '' ?>">
        </div>

        <div class="form-row">
            <label>Blood Group</label>
            <input type="text" id="d_bg" name="blood_group" required placeholder="Blood Group" value="<?= isset($bg) ? htmlspecialchars($bg) : '' ?>">
        </div>

        <div class="form-row">
            <label>Location</label>
            <input type="text" id="d_location" name="location" required placeholder="Location" value="<?= isset($dloc) ? htmlspecialchars($dloc) : htmlspecialchars($hospital['location']) ?>">
        </div>

        <div class="form-row">
            <label>Last Donation Date (Optional)</label>
            <input type="date" id="d_last" name="last_donation" value="<?= isset($last) && $last ? htmlspecialchars($last) : '' ?>">
        </div>

        <div class="form-row">
            <label>Preferred Appointment Date</label>
            <input type="date" name="appointment_date" required value="<?= isset($appdate) ? htmlspecialchars($appdate) : '' ?>" min="<?= date('Y-m-d') ?>">
        </div>

        <button class="btn" type="submit" style="width: 100%; padding: 16px;">Book Appointment Now</button>
    </form>
</div>

</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const phoneField = document.getElementById("d_phone");
    phoneField.addEventListener("keyup", fetchDonorInfo);
    phoneField.addEventListener("change", fetchDonorInfo);
});
</script>

</body>
</html>
