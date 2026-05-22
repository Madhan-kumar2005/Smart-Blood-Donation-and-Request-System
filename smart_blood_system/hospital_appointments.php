<?php
session_start();
require_once "config/db.php";

$hid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$hid) die("Invalid hospital");

if (!isset($_SESSION['hospital_admin']) || $_SESSION['hospital_admin'] !== $hid) {
    header("Location: hospital_page.php?id=$hid");
    exit;
}

$stmt = $conn->prepare("SELECT hospital_name, location FROM hospitals WHERE hospital_id=? LIMIT 1");
$stmt->bind_param("i", $hid);
$stmt->execute();
$res = $stmt->get_result();
$hospital = $res->fetch_assoc();
$stmt->close();

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'current';
if (!in_array($tab, ['current','completed','all'])) $tab = 'current';

$q_phone = isset($_GET['q_phone']) ? trim($_GET['q_phone']) : '';
$q_bg    = isset($_GET['q_bg']) ? trim($_GET['q_bg']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['complete_id'])) {
        $aid = (int)$_POST['complete_id'];

        $u = $conn->prepare("UPDATE appointments SET status='COMPLETED' WHERE appointment_id=? AND hospital_id=?");
        $u->bind_param("ii", $aid, $hid);
        $u->execute();
        $u->close();

        $q = $conn->prepare("SELECT donor_id, appointment_date FROM appointments WHERE appointment_id=?");
        $q->bind_param("i", $aid);
        $q->execute();
        $ap = $q->get_result()->fetch_assoc();
        $q->close();

        if ($ap && $ap['donor_id']) {
            $did = $ap['donor_id'];
            $donDate = $ap['appointment_date'];

            $ins = $conn->prepare("INSERT INTO donations (hospital_id, donor_id, donated_on, units) VALUES (?,?,?,1)");
            $ins->bind_param("iis", $hid, $did, $donDate);
            $ins->execute();
            $ins->close();

            $up = $conn->prepare("UPDATE donors SET last_donation=? WHERE donor_id=?");
            $up->bind_param("si", $donDate, $did);
            $up->execute();
            $up->close();
        }

        $redirect = "hospital_appointments.php?id={$hid}&tab=completed";
        if ($q_phone !== '') $redirect .= '&q_phone=' . urlencode($q_phone);
        if ($q_bg !== '') $redirect .= '&q_bg=' . urlencode($q_bg);
        header("Location: $redirect");
        exit;
    }

    if (isset($_POST['delete_id'])) {
        $del = (int)$_POST['delete_id'];

        $u = $conn->prepare("UPDATE appointments SET status='CANCELLED' WHERE appointment_id=? AND hospital_id=?");
        $u->bind_param("ii", $del, $hid);
        $u->execute();
        $u->close();

        $curtab = isset($_POST['from_tab']) ? $_POST['from_tab'] : $tab;
        $redirect = "hospital_appointments.php?id={$hid}&tab=" . urlencode($curtab);
        if ($q_phone !== '') $redirect .= '&q_phone=' . urlencode($q_phone);
        if ($q_bg !== '') $redirect .= '&q_bg=' . urlencode($q_bg);
        header("Location: $redirect");
        exit;
    }
}

$where = "a.hospital_id = ?";
$params = [$hid];
$types = "i";

if ($tab === 'current') {
    $where .= " AND a.status = 'SCHEDULED'";
} elseif ($tab === 'completed') {
    $where .= " AND a.status = 'COMPLETED'";
}

if ($q_phone !== '') {
    $where .= " AND a.donor_phone LIKE ?";
    $types .= "s";
    $params[] = '%' . $q_phone . '%';
}
if ($q_bg !== '') {
    $where .= " AND a.blood_group LIKE ?";
    $types .= "s";
    $params[] = '%' . $q_bg . '%';
}

$sql = "
    SELECT a.appointment_id,
           a.donor_name,
           a.donor_phone,
           a.blood_group,
           a.appointment_date,
           a.status,
           COALESCE(d.email, '') AS donor_email
    FROM appointments a
    LEFT JOIN donors d ON a.donor_id = d.donor_id
    WHERE {$where}
    ORDER BY a.appointment_date DESC
";

$aps = $conn->prepare($sql);
if ($types !== '') {
    $bind_names = [];
    $bind_names[] = $types;
    for ($i=0; $i<count($params); $i++) {
        $bind_names[] = &$params[$i];
    }
    call_user_func_array([$aps, 'bind_param'], $bind_names);
}
$aps->execute();
$list = $aps->get_result();

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Appointments — <?= htmlspecialchars($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="css/style.css">
<style>
  .header-controls {
    display: flex;
    gap: 12px;
    margin-bottom: 24px;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
  }
  
  .header-left {
    display: flex;
    gap: 12px;
  }
  
  .header-right {
    display: flex;
    gap: 12px;
  }
</style>
</head>
<body>

<div class="page-title">
    <div class="container">
        <h1>📅 Appointments Dashboard</h1>
        <p><?= htmlspecialchars($hospital['hospital_name']) ?> • Manage All Appointments</p>
    </div>
</div>

<div class="main-container">
    
    <!-- HEADER CONTROLS ROW -->
    <div class="header-controls">
        <div class="header-left">
            <a class="btn secondary" href="hospital_page.php?id=<?= $hid ?>">← Back</a>
            <a class="btn secondary" href="logout.php">Logout</a>
        </div>
        <div class="header-right">
            <a class="btn" href="donor_report.php?hid=<?= $hid ?>" style="background: linear-gradient(135deg, #06d6a0 0%, #00c896 100%);">
                📊 Generate Donor Report
            </a>
        </div>
    </div>

    <!-- HEADING -->
    <h2 style="margin-bottom: 24px;">All Appointments</h2>

    <!-- TABS -->
    <div class="tab-row" role="tablist" aria-label="Appointment tabs">
        <?php
            $tab_url = function($t) use ($hid, $q_phone, $q_bg){
                $u = "hospital_appointments.php?id={$hid}&tab={$t}";
                if ($q_phone !== '') $u .= '&q_phone=' . urlencode($q_phone);
                if ($q_bg !== '') $u .= '&q_bg=' . urlencode($q_bg);
                return $u;
            };
        ?>
        <a class="tab <?= $tab==='current' ? 'active':'' ?>" href="<?= htmlspecialchars($tab_url('current')) ?>">Current</a>
        <a class="tab <?= $tab==='completed' ? 'active':'' ?>" href="<?= htmlspecialchars($tab_url('completed')) ?>">Completed</a>
        <a class="tab <?= $tab==='all' ? 'active':'' ?>" href="<?= htmlspecialchars($tab_url('all')) ?>">All</a>
    </div>

    <!-- FILTER FORM -->
    <form method="get" action="hospital_appointments.php" class="filter-row">
        <input type="hidden" name="id" value="<?= htmlspecialchars($hid) ?>">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
        <div style="flex: 1; min-width: 150px;">
            <label>Phone</label>
            <input type="text" name="q_phone" placeholder="partial phone" value="<?= htmlspecialchars($q_phone) ?>">
        </div>
        <div style="flex: 1; min-width: 150px;">
            <label>Blood Group</label>
            <input type="text" name="q_bg" placeholder="e.g. o+, a-" value="<?= htmlspecialchars($q_bg) ?>">
        </div>
        <button class="btn" type="submit" style="align-self: flex-end;">Search</button>
        <a class="btn secondary" href="hospital_appointments.php?id=<?= $hid ?>&tab=<?= $tab ?>" style="align-self: flex-end;">Reset</a>
    </form>

    <!-- APPOINTMENTS TABLE -->
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Blood Group</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($a = $list->fetch_assoc()): ?>
        <tr>
            <td><?= $a['appointment_id'] ?></td>
            <td><strong><?= htmlspecialchars($a['donor_name']) ?></strong></td>
            <td><?= htmlspecialchars($a['donor_phone']) ?></td>
            <td><?= htmlspecialchars($a['blood_group']) ?></td>
            <td><?= htmlspecialchars($a['appointment_date']) ?></td>
            <td>
                <span style="display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; 
                    <?php if ($a['status'] === 'SCHEDULED'): ?>
                        background: rgba(6, 214, 160, 0.15); color: #048a61;
                    <?php elseif ($a['status'] === 'COMPLETED'): ?>
                        background: rgba(51, 102, 153, 0.15); color: #1d3557;
                    <?php elseif ($a['status'] === 'CANCELLED'): ?>
                        background: rgba(239, 71, 111, 0.15); color: #c1184e;
                    <?php endif; ?>
                ">
                    <?= htmlspecialchars($a['status']) ?>
                </span>
            </td>

            <td>
                <?php if ($a['status'] === 'SCHEDULED'): ?>

                <form method="post" style="display: inline;">
                    <input type="hidden" name="complete_id" value="<?= $a['appointment_id'] ?>">
                    <button class="btn" type="submit" style="padding: 8px 12px; font-size: 13px;">✓ Complete</button>
                </form>

                <form method="post" style="display: inline;">
                    <input type="hidden" name="delete_id" value="<?= $a['appointment_id'] ?>">
                    <input type="hidden" name="from_tab" value="<?= htmlspecialchars($tab) ?>">
                    <button class="btn secondary" type="submit" style="padding: 8px 12px; font-size: 13px;">✕ Cancel</button>
                </form>

                <button
                    class="btn danger emg-btn"
                    data-hid="<?= htmlspecialchars($hid) ?>"
                    data-email="<?= htmlspecialchars($a['donor_email']) ?>"
                    data-name="<?= htmlspecialchars($a['donor_name']) ?>"
                    data-bg="<?= htmlspecialchars($a['blood_group']) ?>"
                    type="button"
                    style="padding: 8px 12px; font-size: 13px;"
                >🚨 Alert</button>

                <?php else: ?>
                    <span style="color: var(--text-light); font-size: 13px;">—</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

</div>

<!-- MODAL -->
<div id="modalOverlay" class="modal-overlay" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" role="document" aria-labelledby="modalTitle">
        <h4 id="modalTitle">Confirm Emergency Alert</h4>
        <div id="modalBody"></div>
        <div class="actions">
            <button class="btn secondary" id="modalCancel">No, Cancel</button>
            <button class="btn danger" id="modalConfirm">Yes — Send Alert</button>
        </div>
    </div>
</div>

<script>
const modalOverlay = document.getElementById('modalOverlay');
const modalBody = document.getElementById('modalBody');
const modalCancel = document.getElementById('modalCancel');
const modalConfirm = document.getElementById('modalConfirm');

let pendingData = null;

function openModal(htmlContent, data) {
    modalBody.innerHTML = htmlContent;
    pendingData = data;
    modalOverlay.style.display = 'flex';
    modalOverlay.setAttribute('aria-hidden','false');
}

function closeModal() {
    modalOverlay.style.display = 'none';
    modalOverlay.setAttribute('aria-hidden','true');
    pendingData = null;
}

if (modalCancel) {
    modalCancel.addEventListener('click', closeModal);
}

if (modalConfirm) {
    modalConfirm.addEventListener('click', function(){
        if (!pendingData) { closeModal(); return; }

        const f = document.createElement('form');
        f.method = 'post';
        f.action = 'send_emergency.php';

        const addInput = (name, value) => {
            const i = document.createElement('input');
            i.type = 'hidden';
            i.name = name;
            i.value = value || '';
            f.appendChild(i);
        };

        addInput('email', pendingData.email);
        addInput('name', pendingData.name);
        addInput('bg', pendingData.bg);
        addInput('hid', pendingData.hid);

        document.body.appendChild(f);
        f.submit();
    });
}

document.addEventListener('DOMContentLoaded', function(){
    const emgBtns = document.querySelectorAll('.emg-btn');
    emgBtns.forEach(btn => {
        btn.addEventListener('click', function(){
            const hid   = this.dataset.hid   || '';
            const email = this.dataset.email || '';
            const name  = this.dataset.name  || '';
            const bg    = this.dataset.bg    || '';

            const hospitalName = <?= json_encode($hospital['hospital_name']) ?>;

            let bodyHtml = '<p>Send emergency alert to <strong>' + escapeHtml(name || '(no name)') + '</strong> (blood group <strong>' + escapeHtml(bg || '(unknown)') + '</strong>)?</p>';
            bodyHtml += '<p><strong>Hospital:</strong> ' + escapeHtml(hospitalName) + '</p>';

            if (email === '') {
                bodyHtml += '<p style="color:#ef476f"><strong>Warning:</strong> Donor email missing — email cannot be sent. Please update donor email first.</p>';
            } else {
                bodyHtml += '<p>This will open the emergency email page where you can review and send.</p>';
            }

            openModal(bodyHtml, { hid, email, name, bg });
        });
    });
});

function escapeHtml(s) {
    if (!s) return '';
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
</script>

</body>
</html>
