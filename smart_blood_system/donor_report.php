<?php
date_default_timezone_set('Asia/Kolkata');
session_start();
require_once "config/db.php";

$hid = isset($_GET['hid']) ? (int)$_GET['hid'] : 0;
if ($hid <= 0) die("Invalid hospital.");

if (!isset($_SESSION['hospital_admin']) || $_SESSION['hospital_admin'] !== $hid) {
    header("Location: hospital_page.php?id=" . $hid);
    exit;
}

$stmt = $conn->prepare("SELECT hospital_id, hospital_name, location FROM hospitals WHERE hospital_id=?");
$stmt->bind_param("i", $hid);
$stmt->execute();
$hospital = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT DISTINCT d.donor_id, d.name, d.blood_group, d.location, d.phone, d.email, d.last_donation
    FROM donations don
    JOIN donors d ON don.donor_id = d.donor_id
    WHERE don.hospital_id = ?
    ORDER BY d.name ASC
");
$stmt->bind_param("i", $hid);
$stmt->execute();
$donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Donor Report - <?= htmlspecialchars($hospital['hospital_name']) ?></title>
<link rel="stylesheet" href="css/style.css">
<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  html, body {
    margin: 0;
    padding: 0;
    background: #f0f2f5;
  }

  .page-wrapper {
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    background: #f0f2f5;
  }

  .top-bar {
    background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
    padding: 16px 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  }

  .btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    font-size: 14px;
    background: rgba(255,255,255,0.15);
    color: #fff;
    border: 1.5px solid rgba(255,255,255,0.3);
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
    font-weight: 600;
  }

  .btn-back:hover {
    background: rgba(255,255,255,0.25);
    border-color: rgba(255,255,255,0.5);
    transform: translateX(-4px);
  }

  .print-section {
    background: var(--white);
    width: 210mm;
    height: 297mm;
    margin: 32px auto;
    box-sizing: border-box;
    box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    font-size: 11px;
    font-family: Arial, sans-serif;
    line-height: 1.4;
    padding: 20mm;
    position: relative;
  }

  .a4-content {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
  }

  .hospital-header {
    text-align: center;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 3px solid var(--primary);
  }

  .hospital-header h1 {
    margin: 0 0 3px 0;
    color: var(--primary);
    font-size: 20px;
    font-weight: bold;
  }

  .hospital-header p {
    margin: 2px 0;
    color: var(--text-gray);
    font-size: 12px;
  }

  .report-header {
    margin: 12px 0 8px 0;
    text-align: center;
  }

  .report-title {
    font-size: 14px;
    font-weight: bold;
    margin: 0;
    color: var(--text-dark);
  }

  .report-date {
    text-align: right;
    font-size: 10px;
    color: var(--text-light);
    margin: 4px 0 0 0;
  }

  /* CRITICAL: Fixed table styling */
  .donor-table {
    width: 100%;
    border-collapse: collapse;
    border: 2px solid #000;
    margin-top: 10px;
    font-size: 11px;
    table-layout: fixed;
  }

  .donor-table th {
    background: #000;
    color: #fff;
    padding: 8px 6px;
    text-align: left;
    font-weight: bold;
    border: 1px solid #000;
    font-size: 11px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .donor-table td {
    padding: 7px 6px;
    border: 1px solid #000;
    font-size: 11px;
    color: #000;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .donor-table tbody tr {
    background: #fff;
  }

  /* Column widths - MUST match exactly */
  .col-num { width: 4%; }
  .col-name { width: 16%; }
  .col-phone { width: 13%; }
  .col-email { width: 20%; }
  .col-bg { width: 10%; }
  .col-location { width: 14%; }
  .col-last { width: 13%; }

  .footer-section {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #000;
    text-align: center;
    font-size: 10px;
    color: #333;
  }

  .footer-section p {
    margin: 2px 0;
  }

  .actions {
    display: flex;
    justify-content: center;
    gap: 12px;
    padding: 24px;
    background: var(--white);
    margin: 0;
  }

  .btn-download {
    padding: 16px 56px;
    font-size: 16px;
    font-weight: 700;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    background: linear-gradient(135deg, #06d6a0 0%, #00c896 100%);
    color: white;
    transition: all 0.3s ease;
    box-shadow: 0 6px 20px rgba(6, 214, 160, 0.35);
  }

  .btn-download:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(6, 214, 160, 0.45);
  }

  @media print {
    body {
      background: white;
      margin: 0;
      padding: 0;
    }
    
    .top-bar,
    .actions {
      display: none !important;
    }

    .print-section {
      width: 100%;
      height: 100%;
      margin: 0;
      padding: 20mm;
      box-shadow: none;
    }
  }

  @page {
    size: A4;
    margin: 0;
  }
</style>
</head>

<body class="page-wrapper">

<div class="top-bar">
    <a class="btn-back" href="hospital_page.php?id=<?= $hid ?>">← Back to Hospital</a>
</div>

<div class="print-section" id="printArea">
    <div class="a4-content">
        
        <div class="hospital-header">
            <h1>🏥 <?= htmlspecialchars($hospital['hospital_name']) ?></h1>
            <p><?= htmlspecialchars($hospital['location']) ?></p>
            <p style="margin-top: 4px; font-size: 11px;">Blood Donation System Report</p>
        </div>
        
        <div class="report-header">
            <p class="report-title">DONOR LIST REPORT</p>
            <p class="report-date">Generated on: <?= date('d M Y, h:i A') ?></p>
        </div>
        
        <table class="donor-table">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th class="col-name">Donor Name</th>
                    <th class="col-phone">Phone</th>
                    <th class="col-email">Email</th>
                    <th class="col-bg">Blood Group</th>
                    <th class="col-location">Location</th>
                    <th class="col-last">Last Donation</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $count = 1;
                foreach($donors as $d): 
                ?>
                    <tr>
                        <td class="col-num"><?= $count++ ?></td>
                        <td class="col-name"><?= htmlspecialchars($d['name']) ?></td>
                        <td class="col-phone"><?= htmlspecialchars($d['phone']) ?></td>
                        <td class="col-email"><?= htmlspecialchars($d['email'] ?: 'N/A') ?></td>
                        <td class="col-bg"><?= htmlspecialchars($d['blood_group']) ?></td>
                        <td class="col-location"><?= htmlspecialchars($d['location']) ?></td>
                        <td class="col-last"><?= $d['last_donation'] ? htmlspecialchars($d['last_donation']) : 'First' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer-section">
            <p><strong>Total Donors: <?= count($donors) ?></strong></p>
            <p>Automatically generated from Blood Donation System</p>
        </div>

    </div>
</div>

<div class="actions">
    <button class="btn-download" onclick="window.print()">📥 Download as PDF</button>
</div>

</body>
</html>
