<?php
include('db_connection.php');

// ID utilisateur
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "ID utilisateur invalide.";
    exit;
}

$user_id = intval($_GET['id']);

// Charger user + IPs
$userQuery = $conn->prepare("SELECT session_id, name FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userResult = $userQuery->get_result();

if ($userResult->num_rows === 0) {
    echo "Utilisateur non trouvé.";
    exit;
}

$user = $userResult->fetch_assoc();

// Récupérer IPs liées
$ipQuery = $conn->prepare("SELECT ip_address, label FROM user_ips WHERE user_id = ?");
$ipQuery->bind_param("i", $user_id);
$ipQuery->execute();
$ipResult = $ipQuery->get_result();

$lines = [];
while ($row = $ipResult->fetch_assoc()) {
    $lines[] = $row['label'] . ' ' . $row['ip_address'];
}

$ipQuery->close();
$userQuery->close();

// Soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_id = trim($_POST['session_id']);
    $name = trim($_POST['name']);
    $ip_lines = trim($_POST['ip_address_lines']);

    $parsedLines = preg_split('/\r\n|\n|\r/', $ip_lines);

    $conn->begin_transaction();

    try {
        // Update utilisateur
        $updateUser = $conn->prepare("UPDATE users SET session_id = ?, name = ? WHERE id = ?");
        $updateUser->bind_param("ssi", $session_id, $name, $user_id);
        $updateUser->execute();
        $updateUser->close();

        // Supprimer les anciennes IPs
        $conn->query("DELETE FROM user_ips WHERE user_id = $user_id");

        // Réinsertion IPs clean
        $stmtIP = $conn->prepare("INSERT INTO user_ips (user_id, ip_address, label) VALUES (?, ?, ?)");

        foreach ($parsedLines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Match : "nom [séparateur] IP"
            if (preg_match('/(.+)[\s,;:_-]+(\d{1,3}(?:\.\d{1,3}){3})$/', $line, $matches)) {
                $label = trim($matches[1]);
                $ip = trim($matches[2]);

                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    $stmtIP->bind_param("iss", $user_id, $ip, $label);
                    $stmtIP->execute();
                }
            }
        }

        $stmtIP->close();
        $conn->commit();
        header("Location: index.php?updated=1");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "❌ Erreur lors de la mise à jour : " . $e->getMessage();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Modifier Utilisateur PMTA</title>
    <style>
        body {
            font-family: Arial;
            background-color: #f0f0f0;
            padding: 40px;
            text-align: center;
        }

        .form-box {
            background: white;
            padding: 30px;
            width: 500px;
            margin: auto;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
        }

        input[type="text"],
        textarea {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            font-size: 16px;
        }

        input[type="submit"] {
            background-color: #007BFF;
            color: white;
            padding: 12px 24px;
            border: none;
            font-size: 16px;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #0056b3;
        }

        .hint {
            font-size: 14px;
            color: #555;
        }
    </style>
</head>

<body>

    <div class="form-box">
        <h2>Modifier Utilisateur</h2>
        <form method="post">
            <input type="text" name="session_id" value="<?= htmlspecialchars($user['session_id']) ?>" required><br>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>"><br>
            <textarea name="ip_address_lines" rows="8" required><?= htmlspecialchars(implode("\n", $lines)) ?></textarea><br>
            <div class="hint">Une ligne par IP. Format : <code>Nom [séparateur] IP</code><br>
                Séparateurs acceptés : espace, virgule, ; : _ -</div>
            <input type="submit" value="Mettre à jour">
        </form>
    </div>

</body>

</html>