<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

exiger_role('administrateur');

$groupes = db()->query(
    'SELECT idGroupe, codeGroupe, nom, filiere, annee, statut
     FROM groupe
     ORDER BY codeGroupe'
)->fetchAll();

$titrePage  = 'Liste des groupes';
$pageActive = 'groupes';
require __DIR__ . '/../includes/header.php';
?>
<div class="entete-page">
    <h1>Liste des groupes</h1>
</div>

<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>Code</th>
                <th>Nom</th>
                <th>Filière</th>
                <th>Année</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($groupes === []): ?>
                <tr><td colspan="5" class="vide">Aucun groupe trouvé.</td></tr>
            <?php endif; ?>
            <?php foreach ($groupes as $groupe): ?>
                <?php $actif = ($groupe['statut'] ?? '') === 'actif'; ?>
                <tr>
                    <td><?= e((string) ($groupe['codeGroupe'] ?? '')) ?></td>
                    <td><?= e((string) ($groupe['nom'] ?? '')) ?></td>
                    <td><?= e((string) ($groupe['filiere'] ?? '')) ?></td>
                    <td><?= e((string) ($groupe['annee'] ?? '')) ?></td>
                    <td>
                        <span class="badge <?= $actif ? 'badge-actif' : 'badge-inactif' ?>">
                            <?= $actif ? 'Actif' : 'Inactif' ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>