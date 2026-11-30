<?php
session_start();
require_once __DIR__ . '/../config/config.php';

/** @var PDO $pdo */

if (!isset($pdo)) {
    if (isset($conn) && $conn instanceof PDO) {
        $pdo = $conn;
    } elseif (isset($bdd) && $bdd instanceof PDO) {
        $pdo = $bdd;
    }
}

$role = strtolower($_SESSION['role'] ?? '');
if (!isset($_SESSION['user_id']) || !in_array($role, ['etudiant', 'stagiaire'], true)) {
    header('Location: ../login.php');
    exit;
}

$etudiantId = (int)$_SESSION['user_id'];

$stmtAll = $pdo->prepare("
    SELECT m.intitule AS titre, s.dateSeance AS date_seance, p.statut, p.remarque
    FROM presences p
    INNER JOIN seance s ON s.idSeance = p.seance_id
    INNER JOIN module m ON m.idModule = s.idModule
    WHERE p.etudiant_id = :etudiant_id
    ORDER BY s.dateSeance DESC
");
$stmtAll->execute(['etudiant_id' => $etudiantId]);
$historique = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

$total = count($historique);
$presents = 0;
$absents = 0;
$retards = 0;

foreach ($historique as $ligne) {
    if ($ligne['statut'] === 'present') {
        $presents++;
    } elseif ($ligne['statut'] === 'absent') {
        $absents++;
    } elseif ($ligne['statut'] === 'retard') {
        $retards++;
    }
}

$taux = $total > 0 ? round(($presents / $total) * 100, 1) : 100;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes présences</title>
</head>
<body>
    <h2>Mes présences</h2>

    <ul>
        <li>Total séances : <strong><?= $total ?></strong></li>
        <li>Présent : <strong><?= $presents ?></strong></li>
        <li>Absent : <strong><?= $absents ?></strong></li>
        <li>Retard : <strong><?= $retards ?></strong></li>
        <li>Assiduité : <strong><?= $taux ?> %</strong></li>
    </ul>

    <table border="1" cellpadding="6">
        <tr>
            <th>Séance</th>
            <th>Date</th>
            <th>Statut</th>
            <th>Remarque</th>
        </tr>
        <?php if (empty($historique)): ?>
            <tr>
                <td colspan="4">Aucune présence enregistrée.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($historique as $ligne): ?>
                <tr>
                    <td><?= htmlspecialchars($ligne['titre']) ?></td>
                    <td><?= htmlspecialchars($ligne['date_seance']) ?></td>
                    <td><?= htmlspecialchars(ucfirst($ligne['statut'])) ?></td>
                    <td><?= htmlspecialchars($ligne['remarque'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</body>
</html>