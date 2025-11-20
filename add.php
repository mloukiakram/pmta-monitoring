<?php
include('db_connection.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_id = trim($_POST['session_id']);
    $user_name = !empty($_POST['name']) ? trim($_POST['name']) : null;
    $lines_raw = trim($_POST['ip_address_lines']);

    if (empty($session_id) || empty($lines_raw)) {
        echo "<p style='color:red;'>❌ Session ID et lignes IP sont obligatoires.</p>";
        exit;
    }

    $lines = preg_split('/\r\n|\n|\r/', $lines_raw); // Découpe ligne par ligne
    $conn->begin_transaction();

    try {
        // Insert utilisateur
        $stmtUser = $conn->prepare("INSERT INTO users (session_id, name) VALUES (?, ?)");
        $stmtUser->bind_param("ss", $session_id, $user_name);
        $stmtUser->execute();
        $user_id = $stmtUser->insert_id;
        $stmtUser->close();

        // Préparer insertion IP
        $stmtIP = $conn->prepare("INSERT INTO user_ips (user_id, ip_address, label) VALUES (?, ?, ?)");

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Détecter nom/IP avec séparateur : espace, virgule, point-virgule, tiret, deux-points, underscore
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
        header("Location: index.php?added=1");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "<p style='color:red;'>❌ Erreur : " . $e->getMessage() . "</p>";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Ajouter Utilisateur PMTA</title>
    <style>
        body {
            font-family: Arial;
            background-color: #f4f4f4;
            text-align: center;
            padding: 40px;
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
            background-color: #4CAF50;
            color: white;
            padding: 12px 24px;
            border: none;
            font-size: 16px;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #388e3c;
        }

        .hint {
            font-size: 14px;
            color: #555;
        }
    </style>
</head>

<body>

    <div class="form-box">
        <h2>Ajouter un utilisateur + IPs</h2>
        <form method="post">
            <input type="text" name="session_id" placeholder="Session ID" required><br>
            <input type="text" name="name" placeholder="Nom utilisateur (facultatif)"><br>
            <textarea name="ip_address_lines" rows="8" placeholder="Format : nom ip\nExemple : Serveur1 192.168.0.1" required></textarea><br>
            <div class="hint">Séparateurs supportés : espace, virgule, point-virgule, deux-points, underscore, tiret</div>
            <input type="submit" value="Ajouter">
        </form>
    </div>

</body>

</html>