<?php
include('db_connection.php');

// Vérifie la présence d’un ID valide
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $user_id = intval($_GET['id']);

    // Préparer la requête de suppression
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: index.php?deleted=1");
        exit;
    } else {
        echo "❌ Erreur de suppression : " . htmlspecialchars($stmt->error);
    }
} else {
    echo "❌ ID invalide ou manquant.";
}
