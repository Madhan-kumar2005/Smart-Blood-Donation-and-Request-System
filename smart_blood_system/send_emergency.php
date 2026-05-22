<?php
session_start();
require_once "config/db.php";
require_once __DIR__ . '/email_sender.php';

if (!isset($_SESSION['hospital_admin'])) {
    header("Location: admin_home.php");
    exit;
}

$error = "";
$sent_msg = "";
$show_animation = false;
$to_email = "";
$to_name = "";
$bg = "";
$hospital_name = "";
$hid = isset($_POST['hid']) ? (int)$_POST['hid'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['send_confirm']) &&
    $_POST['send_confirm'] === '1') {

    $to_email = trim($_POST['to_email']);
    $to_name  = trim($_POST['to_name']);
    $bg       = trim($_POST['bg']);
    $hospital_name = trim($_POST['hospital_name']);
    $custom_subject = trim($_POST['subject']);
    $custom_body    = trim($_POST['body']);

    if (empty($to_email)) {
        $error = "Recipient email missing.";
    } else {
        $subject = $custom_subject ?: "Emergency: Blood needed — $bg";
        $html = nl2br($custom_body);
        $plain = strip_tags($custom_body);

        $res = send_email($to_email, $to_name, $subject, $html, $plain);

        if ($res['ok']) {
            $sent_msg = "Emergency email successfully sent to {$to_email}.";
            $show_animation = true;
        } else {
            $error = $res['msg'];
        }
    }
}

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $to_email = trim($_POST['email'] ?? '');
    $to_name  = trim($_POST['name'] ?? '');
    $bg       = trim($_POST['bg'] ?? '');
    $hid      = isset($_POST['hid']) ? (int)$_POST['hid'] : 0;

    $hospital_name = "";
    if ($hid > 0) {
        $s = $conn->prepare("SELECT hospital_name FROM hospitals WHERE hospital_id=? LIMIT 1");
        $s->bind_param("i", $hid);
        $s->execute();
        $r = $s->get_result();
        if ($r->num_rows) {
            $hospital_name = $r->fetch_assoc()['hospital_name'];
        }
        $s->close();
    }

    $default_subject = "Emergency: Blood needed — $bg";

    $default_body =
"Dear {$to_name},

This is an urgent request from {$hospital_name}.
We need immediate donors with blood group {$bg}.

If you are available, please come to {$hospital_name} as soon as possible.

For questions, call +91-XXXXXXXXXX.

Thank you,
{$hospital_name}";
}

else {
    header("Location: hospital_page.php?id=" . ($_GET['hid'] ?? ''));
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Emergency Alert - Send Email</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="page-title">
    <div class="container">
        <h1>🚨 Emergency Alert</h1>
        <p>Review and Send Emergency Blood Request</p>
    </div>
</div>

<div class="main-container">

    <p><a class="btn secondary" href="hospital_appointments.php?id=<?= htmlspecialchars($hid) ?>">← Back</a></p>

    <?php if ($show_animation): ?>
        
        <div class="email-animation">
            <div class="email-icon">📧</div>
            <div class="sending-text">Email Sent Successfully!</div>
        </div>

        <div class="alert success" style="text-align: center;">
            <?= htmlspecialchars($sent_msg) ?>
        </div>

        <script>
        setTimeout(() => {
            window.location.href = 'hospital_appointments.php?id=<?= $hid ?>';
        }, 3000);
        </script>

    <?php elseif (!empty($error)): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!$show_animation): ?>
    <div class="card">
        <h3>Review Email Before Sending</h3>
        
        <form method="post">

            <input type="hidden" name="send_confirm" value="1">
            <input type="hidden" name="hid" value="<?= htmlspecialchars($hid) ?>">
            <input type="hidden" name="to_email" value="<?= htmlspecialchars($to_email) ?>">
            <input type="hidden" name="to_name" value="<?= htmlspecialchars($to_name) ?>">
            <input type="hidden" name="bg" value="<?= htmlspecialchars($bg) ?>">
            <input type="hidden" name="hospital_name" value="<?= htmlspecialchars($hospital_name) ?>">

            <div class="form-row">
                <label>To</label>
                <input type="email" value="<?= htmlspecialchars($to_email) ?>" readonly>
            </div>

            <div class="form-row">
                <label>Subject</label>
                <input type="text" name="subject" value="<?= htmlspecialchars($default_subject) ?>">
            </div>

            <div class="form-row">
                <label>Message</label>
                <textarea name="body" rows="10"><?= htmlspecialchars($default_body) ?></textarea>
            </div>

            <button class="btn" style="width: 100%; padding: 16px;">Send Emergency Email</button>
        </form>
    </div>
    <?php endif; ?>

</div>
</body>
</html>
