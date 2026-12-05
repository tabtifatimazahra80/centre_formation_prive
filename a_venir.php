<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$utilisateur = exiger_connexion();
$pdo = db();

$rubrique = strtolower(trim((string) ($_GET['r'] ?? '')));
$role = strtolower(trim((string) ($utilisateur['role'] ?? $utilisateur['typeRole'] ?? '')));
$idUtilisateur = (int) ($utilisateur['idUtilisateur'] ?? $utilisateur['id'] ?? 0);

if ($idUtilisateur <= 0 && !empty($utilisateur['email'])) {
    $stmtU = $pdo->prepare('SELECT idUtilisateur FROM utilisateur WHERE email = :email LIMIT 1');
    $stmtU->execute([':email' => (string) $utilisateur['email']]);
    $idUtilisateur = (int) ($stmtU->fetchColumn() ?: 0);
}

$estResultats = ($rubrique === 'resultats');
$titrePage = $estResultats ? 'Mes résultats' : 'Rubrique en préparation';
$pageActive = $estResultats ? 'resultats' : 'a_venir';

$notes = [];
$moyenneGenerale = null;

if ($estResultats) {
    $estEncadrant = in_array($role, ['administrateur', 'admin', 'formateur'], true);

    $sql = "
        SELECT
            n.idNote,
            n.valeur,
            n.idStagiaire,
            e.intitule AS intituleEvaluation,
            s.dateSeance,
            m.codeModule,
            m.intitule AS nomModule,
            u.nom,
            u.prenom,
            st.numInscription
        FROM note n
        INNER JOIN evaluation e
            ON e.idSeance = n.idEvaluation
        INNER JOIN seance s
            ON s.idSeance = e.idSeance
        INNER JOIN module m
            ON m.idModule = s.idModule
        INNER JOIN stagiaire st
            ON st.idUtilisateur = n.idStagiaire
        INNER JOIN utilisateur u
            ON u.idUtilisateur = st.idUtilisateur
    ";

    $params = [];
    if (!$estEncadrant) {
        $sql .= " WHERE n.idStagiaire = :idStagiaire ";
        $params[':idStagiaire'] = $idUtilisateur;
    }

    $sql .= " ORDER BY s.dateSeance DESC, n.idNote DESC ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $somme = 0.0;
    $nb = 0;
    foreach ($notes as $row) {
        if (isset($row['valeur']) && is_numeric($row['valeur'])) {
            $somme += (float) $row['valeur'];
            $nb++;
        }
    }
    if ($nb > 0) {
        $moyenneGenerale = round($somme / $nb, 2);
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="entete-page">
    <h1><?= e($titrePage) ?></h1>
    <a class="btn btn-contour" href="<?= e(url('accueil.php')) ?>">Retour à l'accueil</a>
</div>

<?php if ($estResultats): ?>
    <div class="cartes-resume">
        <div class="carte">
            <strong>Notes enregistrées</strong>
            <div style="font-size: 1.5rem; margin-top: 0.25rem;"><?= count($notes) ?></div>
        </div>
        <div class="carte">
            <strong>Moyenne générale</strong>
            <div style="font-size: 1.5rem; margin-top: 0.25rem;">
                <?= $moyenneGenerale !== null ? e(number_format($moyenneGenerale, 2)) . ' / 20' : '-' ?>
            </div>
        </div>
    </div>

    <div class="defilement-horizontal">
        <table class="tableau">
            <thead>
                <tr>
                    <?php if (in_array($role, ['administrateur', 'admin', 'formateur'], true)): ?>
                        <th>Étudiant</th>
                    <?php endif; ?>
                    <th>Module</th>
                    <th>Évaluation</th>
                    <th>Date</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($notes === []): ?>
                    <tr>
                        <td colspan="<?= in_array($role, ['administrateur', 'admin', 'formateur'], true) ? '5' : '4' ?>" class="vide">
                            Aucune note disponible pour le moment.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($notes as $ligne): ?>
                        <?php
                        $moduleLabel = trim(((string) ($ligne['codeModule'] ?? '')) . ' - ' . ((string) ($ligne['nomModule'] ?? '')), ' -');
                        $dateFmt = '-';
                        if (!empty($ligne['dateSeance'])) {
                            try {
                                $dateFmt = (new DateTimeImmutable((string) $ligne['dateSeance']))->format('d/m/Y');
                            } catch (Throwable $e) {
                                $dateFmt = (string) $ligne['dateSeance'];
                            }
                        }
                        $nomComplet = trim(((string) ($ligne['nom'] ?? '')) . ' ' . ((string) ($ligne['prenom'] ?? '')));
                        $valNote = isset($ligne['valeur']) && is_numeric($ligne['valeur'])
                            ? number_format((float) $ligne['valeur'], 2) . ' / 20'
                            : '-';
                        ?>
                        <tr>
                            <?php if (in_array($role, ['administrateur', 'admin', 'formateur'], true)): ?>
                                <td><?= e($nomComplet !== '' ? $nomComplet : '-') ?></td>
                            <?php endif; ?>
                            <td><?= e($moduleLabel !== '' ? $moduleLabel : '-') ?></td>
                            <td><?= e((string) ($ligne['intituleEvaluation'] ?? 'Évaluation')) ?></td>
                            <td><?= e($dateFmt) ?></td>
                            <td><strong><?= e($valNote) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="carte">
        <p>Cette rubrique est en cours de préparation.</p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>