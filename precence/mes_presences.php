<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$utilisateur = exiger_connexion();
$pdo = db();

$idEtudiant = (int) ($utilisateur['idUtilisateur'] ?? $utilisateur['id'] ?? 0);

if ($idEtudiant <= 0 && !empty($utilisateur['email'])) {
    $stmtU = $pdo->prepare('SELECT idUtilisateur FROM utilisateur WHERE email = :email LIMIT 1');
    $stmtU->execute([':email' => (string) $utilisateur['email']]);
    $idEtudiant = (int) ($stmtU->fetchColumn() ?: 0);
}

$sql = "
    SELECT
        p.id,
        p.statut,
        p.remarque,
        p.date_enregistrement,
        s.dateSeance,
        s.typeSeance,
        m.codeModule,
        m.intitule AS nomModule,
        g.codeGroupe
    FROM presences p
    INNER JOIN seance s
        ON s.idSeance = p.seance_id
    INNER JOIN module m
        ON m.idModule = s.idModule
    INNER JOIN groupe g
        ON g.idGroupe = s.idGroupe
    WHERE p.etudiant_id = :etudiant_id
    ORDER BY s.dateSeance DESC, p.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':etudiant_id' => $idEtudiant]);
$lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSeances = count($lignes);
$nbPresent = 0;
$nbAbsent = 0;
$nbRetard = 0;

foreach ($lignes as $l) {
    $st = strtolower(trim((string) ($l['statut'] ?? '')));
    if ($st === 'present') {
        $nbPresent++;
    } elseif ($st === 'absent') {
        $nbAbsent++;
    } elseif ($st === 'retard') {
        $nbRetard++;
    }
}

$titrePage = 'Mes présences';
$pageActive = 'mes_presences';

require __DIR__ . '/../includes/header.php';
?>

<div class="entete-page">
    <h1>Mes présences</h1>
    <a class="btn btn-contour" href="<?= e(url('accueil.php')) ?>">Retour à l'accueil</a>
</div>

<div class="cartes-resume">
    <div class="carte">
        <strong>Total séances</strong>
        <div style="font-size: 1.5rem; margin-top: 0.25rem;"><?= $totalSeances ?></div>
    </div>
    <div class="carte">
        <strong>Présent</strong>
        <div style="font-size: 1.5rem; margin-top: 0.25rem;"><?= $nbPresent ?></div>
    </div>
    <div class="carte">
        <strong>Absent</strong>
        <div style="font-size: 1.5rem; margin-top: 0.25rem;"><?= $nbAbsent ?></div>
    </div>
    <div class="carte">
        <strong>Retard</strong>
        <div style="font-size: 1.5rem; margin-top: 0.25rem;"><?= $nbRetard ?></div>
    </div>
</div>

<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>Date de séance</th>
                <th>Module</th>
                <th>Groupe</th>
                <th>Type</th>
                <th>Statut</th>
                <th>Remarque</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($lignes === []): ?>
                <tr>
                    <td colspan="6" class="vide">Aucune présence enregistrée pour le moment.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($lignes as $ligne): ?>
                    <?php
                    $dateFmt = '-';
                    if (!empty($ligne['dateSeance'])) {
                        try {
                            $dateFmt = (new DateTimeImmutable((string) $ligne['dateSeance']))->format('d/m/Y H:i');
                        } catch (Throwable $e) {
                            $dateFmt = (string) $ligne['dateSeance'];
                        }
                    }
                    $moduleLabel = trim(((string) ($ligne['codeModule'] ?? '')) . ' - ' . ((string) ($ligne['nomModule'] ?? '')), ' -');
                    $st = strtolower(trim((string) ($ligne['statut'] ?? '')));
                    $stLabel = match ($st) {
                        'present' => 'Présent',
                        'absent' => 'Absent',
                        'retard' => 'Retard',
                        default => (string) ($ligne['statut'] ?? '-'),
                    };
                    ?>
                    <tr>
                        <td><?= e($dateFmt) ?></td>
                        <td><?= e($moduleLabel !== '' ? $moduleLabel : '-') ?></td>
                        <td><?= e((string) ($ligne['codeGroupe'] ?? '-')) ?></td>
                        <td><?= e((string) ($ligne['typeSeance'] ?? 'Presentiel')) ?></td>
                        <td><?= e($stLabel) ?></td>
                        <td><?= e(($ligne['remarque'] ?? '') !== '' ? (string) $ligne['remarque'] : '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>