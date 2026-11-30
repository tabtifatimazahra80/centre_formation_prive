<?php
session_start();
require_once __DIR__ . '/../config/config.php';

/** @var PDO $pdo */

// Sécurité simple si la connexion dans config.php s'appelle autrement
if (!isset($pdo)) {
    if (isset($conn) && $conn instanceof PDO) {
        $pdo = $conn;
    } elseif (isset($bdd) && $bdd instanceof PDO) {
        $pdo = $bdd;
    }
}

// Vérifier que l'utilisateur est connecté et formateur
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'formateur') {
    header('Location: ../login.php');
    exit;
}

$formateurId = (int)$_SESSION['user_id'];
$message = '';

// séance choisie (ou première séance du formateur)
$seanceId = isset($_GET['seance_id']) ? (int)$_GET['seance_id'] : 0;

$stmtSeances = $pdo->prepare("
    SELECT s.idSeance AS id, m.intitule AS titre, s.dateSeance AS date_seance
    FROM seance s
    INNER JOIN module m ON m.idModule = s.idModule
    WHERE s.idFormateur = :formateur_id
    ORDER BY s.dateSeance DESC
");
$stmtSeances->execute(['formateur_id' => $formateurId]);
$seances = $stmtSeances->fetchAll(PDO::FETCH_ASSOC);

if ($seanceId === 0 && !empty($seances)) {
    $seanceId = (int)$seances[0]['id'];
}

// Enregistrer les présences quand on clique sur le bouton
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['presences'])) {
    $seanceId = (int)$_POST['seance_id'];
    $presences = $_POST['presences'];
    $remarques = $_POST['remarques'] ?? [];

    $sql = "INSERT INTO presences (seance_id, etudiant_id, statut, remarque)
            VALUES (:seance_id, :etudiant_id, :statut, :remarque)
            ON DUPLICATE KEY UPDATE
                statut = VALUES(statut),
                remarque = VALUES(remarque)";
    $stmtSave = $pdo->prepare($sql);

    foreach ($presences as $etudiantId => $statut) {
        $remarque = trim($remarques[$etudiantId] ?? '');
        $stmtSave->execute([
            'seance_id'   => $seanceId,
            'etudiant_id' => (int)$etudiantId,
            'statut'      => $statut,
            'remarque'    => $remarque !== '' ? $remarque : null
        ]);
    }

    $message = "Présences enregistrées !";
}

// Récupérer les stagiaires de la séance
$etudiants = [];
if ($seanceId > 0) {
    $stmtEtudiants = $pdo->prepare("
        SELECT u.idUtilisateur AS id, u.nom, u.prenom, p.id AS presence_id, p.statut, p.remarque
        FROM seance s
        INNER JOIN stagiaire st ON st.idGroupe = s.idGroupe
        INNER JOIN utilisateur u ON u.idUtilisateur = st.idUtilisateur
        LEFT JOIN presences p ON p.seance_id = s.idSeance AND p.etudiant_id = u.idUtilisateur
        WHERE s.idSeance = :seance_id AND s.idFormateur = :formateur_id
        ORDER BY u.nom, u.prenom
    ");
    $stmtEtudiants->execute([
        'seance_id'    => $seanceId,
        'formateur_id' => $formateurId
    ]);
    $etudiants = $stmtEtudiants->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Enregistrer les présences</title>
</head>
<body>
    <h2>Enregistrer les présences</h2>

    <?php if ($message !== ''): ?>
        <p style="color: green;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="GET">
        <label>Séance :</label>
        <select name="seance_id" onchange="this.form.submit()">
            <?php foreach ($seances as $seance): ?>
                <option value="<?= (int)$seance['id'] ?>" <?= (int)$seance['id'] === $seanceId ? 'selected' : '' ?>>
                    <?= htmlspecialchars($seance['titre'] . ' - ' . $seance['date_seance']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <br>

    <form method="POST">
        <input type="hidden" name="seance_id" value="<?= $seanceId ?>">
        <table border="1" cellpadding="6">
            <tr>
                <th>Stagiaire</th>
                <th>Statut</th>
                <th>Remarque</th>
                <th>Modifier</th>
            </tr>
            <?php foreach ($etudiants as $etu): ?>
                <?php $statutActuel = $etu['statut'] ?? 'present'; ?>
                <tr>
                    <td><?= htmlspecialchars($etu['nom'] . ' ' . $etu['prenom']) ?></td>
                    <td>
                        <select name="presences[<?= (int)$etu['id'] ?>]">
                            <option value="present" <?= $statutActuel === 'present' ? 'selected' : '' ?>>Présent</option>
                            <option value="absent" <?= $statutActuel === 'absent' ? 'selected' : '' ?>>Absent</option>
                            <option value="retard" <?= $statutActuel === 'retard' ? 'selected' : '' ?>>Retard</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="remarques[<?= (int)$etu['id'] ?>]" value="<?= htmlspecialchars($etu['remarque'] ?? '') ?>">
                    </td>
                    <td>
                        <?php if (!empty($etu['presence_id'])): ?>
                            <a href="modifier_presence.php?id=<?= (int)$etu['presence_id'] ?>">Modifier</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <br>
        <button type="submit">Enregistrer</button>
    </form>
</body>
</html>