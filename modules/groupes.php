<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ModuleRepository.php';

exiger_role('administrateur');

$depot = new ModuleRepository(db());

$id = (int) entree($_GET, 'id');
$module = $depot->trouver($id);

if ($module === null) {
    flash('erreur', 'Module introuvable.');
    rediriger('modules/liste.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $idGroupe = (int) entree($_POST, 'groupe');

    if ($idGroupe > 0 && $depot->associerGroupe($id, $idGroupe)) {
        flash('succes', 'Module associé au groupe.');
    } else {
        flash('erreur', 'Impossible d\'associer ce module à ce groupe.');
    }

    rediriger('modules/groupes.php?id=' . $id);
}

$associes = $depot->groupesDuModule($id);
$disponibles = $depot->groupesDisponibles($id);

$titrePage  = 'Associer un module à un groupe';
$pageActive = 'modules';
require __DIR__ . '/../includes/header.php';
?>
<h1>Associer un module à un groupe</h1>
<a class="lien-retour" href="<?= e(url('modules/liste.php')) ?>">‹ Retour à la liste des modules</a>
<p class="sous-titre">Module : <strong><?= e($module['code']) ?> — <?= e($module['intitule']) ?></strong></p>

<h2 class="titre-section">Associer à un groupe</h2>
<?php if ($disponibles === []): ?>
    <p class="sous-titre">Aucun groupe actif disponible.</p>
<?php else: ?>
    <form class="formulaire-ligne" method="post" action="<?= e(url('modules/groupes.php?id=' . $id)) ?>">
        <?= csrf_champ() ?>
        <div class="champ">
            <label for="groupe">Groupe</label>
            <select id="groupe" name="groupe" required>
                <option value="">— Choisir un groupe —</option>
                <?php foreach ($disponibles as $groupe): ?>
                    <option value="<?= (int) $groupe['id'] ?>">
                        <?= e($groupe['code'] . ' — ' . $groupe['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primaire" type="submit">Associer</button>
    </form>
<?php endif; ?>

<h2 class="titre-section">Groupes associés (<?= count($associes) ?>)</h2>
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
            <?php if ($associes === []): ?>
                <tr><td colspan="5" class="vide">Ce module n'est associé à aucun groupe.</td></tr>
            <?php endif; ?>
            <?php foreach ($associes as $groupe): ?>
                <?php $actif = $groupe['statut'] === 'actif'; ?>
                <tr>
                    <td><?= e($groupe['code']) ?></td>
                    <td><?= e($groupe['nom']) ?></td>
                    <td><?= e($groupe['filiere']) ?></td>
                    <td><?= e($groupe['annee']) ?></td>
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
