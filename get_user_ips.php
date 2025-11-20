<?php
include('db_connection.php');

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    echo "Invalid user ID";
    exit;
}

$user_id = intval($_GET['user_id']);

// Requête IPs liées à cet utilisateur
$stmt = $conn->prepare("SELECT ip_address, label FROM user_ips WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$ips = [];

while ($row = $result->fetch_assoc()) {
    $ips[] = $row;
}

header('Content-Type: application/json');
echo json_encode($ips);

$stmt->close();
$conn->close();
