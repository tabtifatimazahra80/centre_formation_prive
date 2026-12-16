<?php
declare(strict_types=1);

// Comme le fichier est dans un sous-dossier, on remonte d'un niveau avec ../
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/menu.php';

$utilisateur = exiger_connexion();
$pdo = db();

$role = strtolower(trim((string) ($utilisateur['role'] ?? $_SESSION['role'] ?? '')));

$idFormateur = (int) (
    $utilisateur['idUtilisateur']
    ?? $utilisateur['id']
    ?? $_SESSION['idUtilisateur']
    ?? $_SESSION['user_id']
    ?? $_SESSION['id']
    ?? 0
);

if ($idFormateur <= 0 && !empty($utilisateur['email'])) {
    $stmtU = $pdo->prepare('SELECT idUtilisateur FROM utilisateur WHERE email = :email LIMIT 1');
    $stmtU->execute([':email' => (string) $utilisateur['email']]);
    $idFormateur = (int) ($stmtU->fetchColumn() ?: 0);
}

// 1. Statistiques générales (Administrateur)
$nbEtudiants = 0;
$nbGroupes = 0;
$nbFormateurs = 0;
$nbModules = 0;

// 2. Taux global de présence (Administrateur)
$totalPresences = 0;
$nbPresents = 0;
$nbRetards = 0;
$nbAbsents = 0;
$tauxPresence = 0.0;

// 3. Indicateurs des évaluations (Formateur)
$nbEvaluations = 0;
$nbNotes = 0;
$moyenne = null;
$noteMin = null;
$noteMax = null;
$tauxReussite = 0.0;

if ($role === 'administrateur') {
    $nbEtudiants  = (int) $pdo->query('SELECT COUNT(*) FROM stagiaire')->fetchColumn();
    $nbGroupes    = (int) $pdo->query('SELECT COUNT(*) FROM groupe')->fetchColumn();
    $nbFormateurs = (int) $pdo->query('SELECT COUNT(*) FROM formateur')->fetchColumn();
    $nbModules    = (int) $pdo->query('SELECT COUNT(*) FROM module')->fetchColumn();

    $stmt = $pdo->query('SELECT statut, COUNT(*) AS total FROM presences GROUP BY statut');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
        $statut = strtolower(trim((string) ($ligne['statut'] ?? '')));
        $total = (int) ($ligne['total'] ?? 0);

        if ($statut === 'present') {
            $nbPresents += $total;
        } elseif ($statut === 'retard') {
            $nbRetards += $total;
        } elseif ($statut === 'absent') {
            $nbAbsents += $total;
        }
    }

    $totalPresences = $nbPresents + $nbRetards + $nbAbsents;
    if ($totalPresences > 0) {
        $tauxPresence = round((($nbPresents + $nbRetards) / $totalPresences) * 100, 2);
    }
}

if ($role === 'formateur' && $idFormateur > 0) {
    $stmtEval = $pdo->prepare('
        SELECT COUNT(*)
        FROM evaluation e
        JOIN seance s ON s.idSeance = e.idSeance
        WHERE s.idFormateur = :idFormateur
    ');
    $stmtEval->execute([':idFormateur' => $idFormateur]);
    $nbEvaluations = (int) $stmtEval->fetchColumn();

    $stmtNotes = $pdo->prepare('
        SELECT n.valeur
        FROM note n
        JOIN evaluation e ON e.idSeance = n.idEvaluation
        JOIN seance s ON s.idSeance = e.idSeance
        WHERE s.idFormateur = :idFormateur
    ');
    $stmtNotes->execute([':idFormateur' => $idFormateur]);
    $notes = $stmtNotes->fetchAll(PDO::FETCH_COLUMN);

    $nbNotes = count($notes);
    if ($nbNotes > 0) {
        $somme = 0.0;
        $admis = 0;
        $noteMin = (float) $notes[0];
        $noteMax = (float) $notes[0];

        foreach ($notes as $note) {
            $valeur = (float) $note;
            $somme += $valeur;
            if ($valeur < $noteMin) {
                $noteMin = $valeur;
            }
            if ($valeur > $noteMax) {
                $noteMax = $valeur;
            }
            if ($valeur >= 10.0) {
                $admis++;
            }
        }

        $moyenne = round($somme / $nbNotes, 2);
        $tauxReussite = round(($admis / $nbNotes) * 100, 2);
    }
}

$titrePage  = 'Statistiques';
$pageActive = 'statistiques';
require __DIR__ . '/../includes/header.php';
?>
<h1>Statistiques</h1>

<?php if ($role === 'administrateur'): ?>
    <h2>Statistiques générales</h2>
    <ul>
        <li>Nombre d'étudiants : <?= e((string) $nbEtudiants) ?></li>
        <li>Nombre de groupes : <?= e((string) $nbGroupes) ?></li>
        <li>Nombre de formateurs : <?= e((string) $nbFormateurs) ?></li>
        <li>Nombre de modules : <?= e((string) $nbModules) ?></li>
    </ul>

    <h2>Taux global de présence</h2>
    <?php if ($totalPresences === 0): ?>
        <p>Aucune présence enregistrée.</p>
    <?php else: ?>
        <p>Taux global de présence : <?= e((string) $tauxPresence) ?> %</p>
        <ul>
            <li>Présents : <?= e((string) $nbPresents) ?></li>
            <li>Retards : <?= e((string) $nbRetards) ?></li>
            <li>Absents : <?= e((string) $nbAbsents) ?></li>
            <li>Total : <?= e((string) $totalPresences) ?></li>
        </ul>
    <?php endif; ?>
<?php elseif ($role === 'formateur'): ?>
    <h2>Indicateurs des évaluations</h2>
    <ul>
        <li>Nombre d'évaluations : <?= e((string) $nbEvaluations) ?></li>
        <li>Nombre de notes saisies : <?= e((string) $nbNotes) ?></li>
        <?php if ($nbNotes > 0): ?>
            <li>Moyenne générale : <?= e((string) $moyenne) ?> / 20</li>
            <li>Note minimale : <?= e((string) $noteMin) ?> / 20</li>
            <li>Note maximale : <?= e((string) $noteMax) ?> / 20</li>
            <li>Taux de réussite (&ge; 10) : <?= e((string) $tauxReussite) ?> %</li>
        <?php else: ?>
            <li>Aucune note saisie pour le moment.</li>
        <?php endif; ?>
    </ul>
<?php else: ?>
    <p>Aucune statistique disponible pour ce rôle.</p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>