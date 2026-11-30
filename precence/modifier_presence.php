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

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'formateur') {
    header('Location: ../login.php');
    exit;
}

$formateurId = (int)$_SESSION['user_id'];
$presenceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';

$stmt = $pdo->prepare("
    SELECT p.*, u.nom, u.prenom, m.intitule AS titre, s.dateSeance AS date_seance, s.idSeance AS seance_id
    FROM presences p
    INNER JOIN utilisateur u ON u.idUtilisateur = p.etudiant_id
    INNER JOIN seance s ON s.idSeance = p.seance_id
    INNER JOIN module m ON m.idModule = s.idModule
    WHERE p.id = :id AND s.idFormateur = :formateur_id
");
$stmt->execute([
    'id'           => $presenceId,
    'formateur_id' => $formateurId
]);
$presence = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$presence) {
    die("Présence introuvable.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveauStatut = $_POST['statut'] ?? 'present';
    $nouvelleRemarque = trim($_POST['remarque'] ?? '');

    $stmtUpdate = $pdo->prepare("
        UPDATE presences
        SET statut = :statut, remarque = :remarque
        WHERE id = :id
    ");
    $stmtUpdate->execute([
        'statut'   => $nouveauStatut,
        'remarque' => $nouvelleRemarque !== '' ? $nouvelleRemarque : null,
        'id'       => $presenceId
    ]);

    $presence['statut'] = $nouveauStatut;
    $presence['remarque'] = $nouvelleRemarque;
    $message = "Présence modifiée !";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier une présence</title>
</head>
<body>
    <h2>Modifier une présence</h2>

    <p><strong>Stagiaire :</strong> <?= htmlspecialchars($presence['nom'] . ' ' . $presence['prenom']) ?></p>
    <p><strong>Séance :</strong> <?= htmlspecialchars($presence['titre'] . ' - ' . $presence['date_seance']) ?></p>

    <?php if ($message !== ''): ?>
        <p style="color: green;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Statut :</label>
        <select name="statut">
            <option value="present" <?= $presence['statut'] === 'present' ? 'selected' : '' ?>>Présent</option>
            <option value="absent" <?= $presence['statut'] === 'absent' ? 'selected' : '' ?>>Absent</option>
            <option value="retard" <?= $presence['statut'] === 'retard' ? 'selected' : '' ?>>Retard</option>
        </select>
        <br><br>

        <label>Remarque :</label>
        <input type="text" name="remarque" value="<?= htmlspecialchars($presence['remarque'] ?? '') ?>">
        <br><br>

        <button type="submit">Enregistrer</button>
        <a href="enregistrer_presences.php?seance_id=<?= (int)$presence['seance_id'] ?>">Retour</a>
    </form>
</body>
</html>