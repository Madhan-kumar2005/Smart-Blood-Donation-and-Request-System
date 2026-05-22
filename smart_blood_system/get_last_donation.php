<?php 
require_once "config/db.php";

header("Content-Type: application/json");

if (!isset($_GET['phone'])) {
    echo json_encode(["found" => false]);
    exit;
}

$phone = trim($_GET['phone']);

$stmt = $conn->prepare("SELECT donor_id, name, blood_group, email, last_donation 
                        FROM donors WHERE phone=? LIMIT 1");
$stmt->bind_param("s", $phone);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 1) {
    $d = $res->fetch_assoc();

    echo json_encode([
        "found"         => true,
        "name"          => $d['name'],
        "blood_group"   => $d['blood_group'],
        "email"         => $d['email'],
        "last_donation" => $d['last_donation'],
        "location"      => ""   // ALWAYS empty for booking
    ]);
} else {
    echo json_encode(["found" => false]);
}

$stmt->close();
$conn->close();
?>
