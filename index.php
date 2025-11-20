<?php
include('db_connection.php');

// Requête : récupérer tous les utilisateurs + leurs IPs et le count + couleur
$sql = "
    SELECT 
    users.id AS user_id,
    users.session_id,
    users.name,
    users.color,
    user_ips.ip_address,
    user_ips.label,
    (
        SELECT COUNT(*) 
        FROM user_ips 
        WHERE user_ips.user_id = users.id
    ) AS ip_count
FROM users
LEFT JOIN user_ips ON users.id = user_ips.user_id
ORDER BY users.id DESC, user_ips.id ASC
";

$result = $conn->query($sql);

// Regrouper les données par utilisateur
$grouped = [];

if ($result && $result->num_rows > 0) {
	while ($row = $result->fetch_assoc()) {
		$uid = $row['user_id'];
		if (!isset($grouped[$uid])) {
			$grouped[$uid] = [
				'session_id' => $row['session_id'],
				'name' => $row['name'],
				'ip_count' => $row['ip_count'],
				'color' => $row['color'] ?? '#ffffff',
				'ips' => []
			];
		}
		if (!empty($row['ip_address'])) {
			$grouped[$uid]['ips'][] = [
				'ip' => $row['ip_address'],
				'label' => $row['label']
			];
		}
	}
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8">
	<title>Liste des Utilisateurs PMTA</title>
	<script src="myscript.js"></script>
	<link rel="stylesheet" href="mystyle.css">
</head>

<body>


	<script>
		function injectIP(ip) {
			chrome.runtime.sendMessage(
				"votre_extension_id", // facultatif si la page est dans l'extension elle-même
				{
					action: "set_ip",
					ip: ip
				}
			);
		}
	</script>















	<div class="header">
		<a href="add.php">
			<img src="img/pmta2.png" style="height: 200px;"><img src="img/add.gif" class="action-img" title="Ajouter un utilisateur">
		</a>
	</div>

	<div style="text-align:center; margin: 30px 0;">
		<button onclick="refreshAllFrames()" style="
            padding: 12px 25px;
            background-color: #007BFF;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
			🔁 Rafraîchir toutes les iframes
		</button>
	</div>

	<table>
		<thead>
			<tr>
				<th> # / 🎨Couleur</th>
				<th>Session ID</th>
				<th>Nom</th>
				<th>IP Address(es)</th>
				<th>Nb. IPs</th>
				<th>Update</th>
				<th>Delete</th>
				<th>Show</th>
			</tr>
		</thead>
		<tbody>
			<?php if (!empty($grouped)): ?>
				<?php foreach ($grouped as $id => $user): ?>
					<tr id="user-row-<?= $id ?>" style="background-color: <?= htmlspecialchars($user['color']) ?> ">
						<td style="font-size: 24px; max-width: 80px; text-align: center;"><span><?= htmlspecialchars($id) ?> </span>
							<input type="color"
								value="<?= htmlspecialchars($user['color']) ?>"
								onchange="changeRowColor(this, <?= $id ?>)" />
						</td>
						<td style="font-size: 24px; max-width: 100px;"><?= htmlspecialchars($user['session_id']) ?></td>
						<td style="font-size: 24px; max-width: 100px;"><?= htmlspecialchars($user['name']) ?></td>
						<td style="max-width: 400px; overflow-x: auto; white-space: normal;">
							<div style="display: flex; flex-wrap: wrap; gap: 6px; max-height: 60px; overflow-y: auto;">
								<?php foreach ($user['ips'] as $ip): ?>
									<span class="ip-badge">
										<?= htmlspecialchars($ip['label']) ?> | <?= htmlspecialchars($ip['ip']) ?>
									</span>
								<?php endforeach; ?>
							</div>
						</td>
						<td style="font-size: 24px; text-align: center;"><?= htmlspecialchars($user['ip_count']) ?></td>

						<td class="action-cell">
							<a href="edit.php?id=<?= $id ?>">
								<img src="img/edit.gif" class="action-img" title="Modifier">
							</a>
						</td>
						<td class="action-cell">
							<a href="delete.php?id=<?= $id ?>" onclick="return confirm('Supprimer ?')">
								<img src="img/delet.gif" class="action-img" title="Supprimer">
							</a>
						</td>
						<td class="action-cell">
							<button onclick="toggleIps(<?= $id ?>)" style="border: none; background: none;">
								<img src="img/start.gif" class="action-img" title="Voir IPs">
							</button>
						</td>
					</tr>
					<tr>
						<td colspan="9">
							<div id="user-ips-<?= $id ?>" style="display: none;"></div>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php else: ?>
				<tr>
					<td colspan="9" style="text-align:center;">Aucun enregistrement trouvé.</td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>

	<div class="footer"> </div>

	<script>
		function changeRowColor(input, userId) {
			const color = input.value;
			const row = document.getElementById('user-row-' + userId);
			if (row) {
				row.style.backgroundColor = color;
			}

			// Enregistrement BDD
			fetch('save_color.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded'
					},
					body: `id=${userId}&color=${encodeURIComponent(color)}`
				}).then(res => res.text())
				.then(data => {
					console.log("Couleur enregistrée pour user " + userId);
				});
		}
	</script>

</body>

</html>