<?php
session_start();
require_once "config/db.php";

$role = $_POST['role'] ?? '';
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($role === '') {
    die("Invalid request.");
}

/* ============================================================
   MAIN ADMIN LOGIN (Website Owner)
============================================================ */
if ($role === 'MAINADMIN') {

    if ($username === 'mainadmin' && $password === 'mainadmin123') {
        $_SESSION['role'] = 'MAINADMIN';
        $_SESSION['name'] = 'Main Admin';
        $_SESSION['mainadmin_id'] = 1;
        header("Location: mainadmin_dashboard.php");
        exit;
    }

    die("Invalid main admin username or password.");
}

/* ============================================================
   HOSPITAL ADMIN LOGIN (Hospital Staff)
============================================================ */
if ($role === 'ADMIN') {

    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['role'] = 'ADMIN';
        $_SESSION['name'] = 'Administrator';
        header("Location: admin_home.php");
        exit;
    }

    die("Invalid admin username or password.");
}

/* ============================================================
   RECIPIENT LOGIN
============================================================ */
if ($role === 'RECIPIENT') {

    if ($username === 'recipient' && $password === 'recipient123') {
        $_SESSION['role'] = 'RECIPIENT';
        $_SESSION['name'] = 'Recipient';
        header("Location: recipient_home.php");
        exit;
    }

    die("Invalid recipient username or password.");
}

/* ============================================================
   DONOR LOGIN (NO password required)
============================================================ */
if ($role === 'DONOR') {

    if ($username === '') {
        die("Please enter your name.");
    }

    $_SESSION['role'] = 'DONOR';
    $_SESSION['name'] = $username;
    header("Location: donor_home.php");
    exit;
}

die("Invalid role.");
?>
