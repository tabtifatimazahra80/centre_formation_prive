<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/auth.php';

$utilisateur = exiger_connexion();
$role = strtolower(trim((string) ($utilisateur['role'] ?? $utilisateur['typeRole'] ?? '')));

if (!in_array($role, ['administrateur', 'formateur'], true)) {
    rediriger('accueil.php');
}

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tablePresences = 'presences';
try {
    $checkTab = $pdo->query("SHOW TABLES LIKE 'presences'");
    if (!$checkTab || $checkTab->rowCount() === 0) {
        $checkTab2 = $pdo->query("SHOW TABLES LIKE 'presence'");
        if ($checkTab2 && $checkTab2->rowCount() > 0) {
            $tablePresences = 'presence';
        }
    }
} catch (Throwable $e) {
    $tablePresences = 'presences';
}

$cols = $pdo->query("DESCRIBE `$tablePresences`")->fetchAll(PDO::FETCH_COLUMN);
$pkCol = in_array('idPresence', $cols, true) ? 'idPresence' : 'id';
$colSeance = in_array('idSeance', $cols, true) ? 'idSeance' : 'seance_id';
$colEtudiant = in_array('idStagiaire', $cols, true)
    ? 'idStagiaire'
    : (in_array('idUtilisateur', $cols, true) ? 'idUtilisateur' : 'etudiant_id');
$colStatut = in_array('statutPresence', $cols, true) ? 'statutPresence' : 'statut';
$hasRemarque = in_array('remarque', $cols, true);

$presenceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$message = '';

$joinEtudiant = $colEtudiant === 'idStagiaire'
    ? 'LEFT JOIN stagiaire st ON st.idStagiaire = p.idStagiaire LEFT JOIN utilisateur u ON u.idUtilisateur = st.idUtilisateur'
    : "LEFT JOIN utilisateur u ON u.idUtilisateur = p.`$colEtudiant`";

$sql = "SELECT p.*,
               COALESCE(u.nom, '') AS nom,
               COALESCE(u.prenom, '') AS prenom,
               COALESCE(m.intitule, m.nomModule, m.nom, '') AS titreModule,
               s.dateSeance,
               s.idSeance AS seanceId
        FROM `$tablePresences` p
        LEFT JOIN seance s ON s.idSeance = p.`$colSeance`
        LEFT JOIN module m ON m.idModule = s.idModule
        $joinEtudiant
        WHERE p.`$pkCol` = :id
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $presenceId]);
$presence = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$presence) {
    $titrePage = 'Modifier une présence';
    $pageActive = 'presences';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alerte alerte-erreur">Présence introuvable.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $nouveauStatut = match (strtolower(trim((string) ($_POST['statut'] ?? 'present')))) {
        'present', 'présent' => 'Present',
        'absent' => 'Absent',
        'retard' => 'Retard',
        default => 'Present',
    };
    $nouvelleRemarque = trim((string) ($_POST['remarque'] ?? ''));

    if ($hasRemarque) {
        $stmtUpd = $pdo->prepare(
            "UPDATE `$tablePresences` SET `$colStatut` = :statut, remarque = :remarque WHERE `$pkCol` = :id"
        );
        $stmtUpd->execute([
            'statut'   => $nouveauStatut,
            'remarque' => $nouvelleRemarque !== '' ? $nouvelleRemarque : null,
            'id'       => $presenceId,
        ]);
        $presence['remarque'] = $nouvelleRemarque;
    } else {
        $stmtUpd = $pdo->prepare(
            "UPDATE `$tablePresences` SET `$colStatut` = :statut WHERE `$pkCol` = :id"
        );
        $stmtUpd->execute([
            'statut' => $nouveauStatut,
            'id'     => $presenceId,
        ]);
    }

    $presence[$colStatut] = $nouveauStatut;
    $message = 'Présence mise à jour avec succès.';
}

$statutCourant = strtolower((string) ($presence[$colStatut] ?? 'present'));
$titrePage = 'Modifier une présence';
$pageActive = 'presences';

require __DIR__ . '/../includes/header.php';
?>

<div class="entete-page">
    <h1>Modifier une présence</h1>
    <a class="btn btn-contour" href="<?= e(url('precence/enregistrer_presences.php?seance_id=' . (int) ($presence['seanceId'] ?? 0))) ?>">
        Retour
    </a>
</div>

<?php if ($message !== ''): ?>
    <div class="alerte alerte-succes"><?= e($message) ?></div>
<?php endif; ?>

<div class="carte">
    <p><strong>Étudiant :</strong> <?= e(trim(((string) ($presence['nom'] ?? '')) . ' ' . ((string) ($presence['prenom'] ?? '')))) ?></p>
    <p><strong>Séance :</strong> <?= e(((string) ($presence['titreModule'] ?? '')) . ' - ' . ((string) ($presence['dateSeance'] ?? ''))) ?></p>

    <form method="POST">
        <?= csrf_champ() ?>

        <div class="champ">
            <label for="statut">Statut :</label>
            <select name="statut" id="statut">
                <option value="Present" <?= $statutCourant === 'present' ? 'selected' : '' ?>>Présent</option>
                <option value="Absent" <?= $statutCourant === 'absent' ? 'selected' : '' ?>>Absent</option>
                <option value="Retard" <?= $statutCourant === 'retard' ? 'selected' : '' ?>>Retard</option>
            </select>
        </div>

        <?php if ($hasRemarque): ?>
            <div class="champ">
                <label for="remarque">Remarque :</label>
                <input type="text" name="remarque" id="remarque" value="<?= e((string) ($presence['remarque'] ?? '')) ?>">
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primaire">Enregistrer la modification</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>