<?php
include('db_connection.php');

if (isset($_POST['id'], $_POST['color'])) {
    $id = intval($_POST['id']);
    $color = substr($_POST['color'], 0, 20); // simple sécurité

    $stmt = $conn->prepare("UPDATE users SET color = ? WHERE id = ?");
    $stmt->bind_param("si", $color, $id);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
