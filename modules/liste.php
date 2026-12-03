<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ModuleRepository.php';
require_once __DIR__ . '/../includes/pagination.php';

exiger_role('administrateur');

$depot = new ModuleRepository(db());

$total = $depot->compter();
$nombrePages = max(1, (int) ceil($total / MODULES_PAR_PAGE));
$page = min(max(1, (int) entree($_GET, 'page', '1')), $nombrePages);

$modules = $depot->lister(MODULES_PAR_PAGE, ($page - 1) * MODULES_PAR_PAGE);
$nombreAffiches = count($modules);

/** Lien vers une page de la liste. */
$lienPage = static fn (int $numero): string => url('modules/liste.php') . '?' . http_build_query(['page' => $numero]);

$titrePage  = 'Liste des modules';
$pageActive = 'modules';
require __DIR__ . '/../includes/header.php';
?>
<div class="entete-page">
    <h1>Liste des modules</h1>
    <a class="btn btn-primaire" href="<?= e(url('modules/ajouter.php')) ?>">+ Créer un module</a>
</div>

<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>Code</th>
                <th>Intitulé</th>
                <th>Volume horaire</th>
                <th>Formateur</th>
                <th>Groupes</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($modules === []): ?>
                <tr><td colspan="6" class="vide">Aucun module trouvé.</td></tr>
            <?php endif; ?>
            <?php foreach ($modules as $module): ?>
                <tr>
                    <td><?= e($module['code']) ?></td>
                    <td><?= e($module['intitule']) ?></td>
                    <td><?= (int) $module['volume_horaire'] ?> h</td>
                    <td><?= $module['id_formateur'] === null ? '—' : e($module['formateur_prenom'] . ' ' . $module['formateur_nom']) ?></td>
                    <td><?= e($module['groupes'] ?? '—') ?></td>
                    <td class="actions">
                        <a href="<?= e(url('modules/modifier.php?id=' . $module['id'])) ?>">Modifier</a>
                        <a href="<?= e(url('modules/formateur.php?id=' . $module['id'])) ?>">Formateur</a>
                        <a href="<?= e(url('modules/groupes.php?id=' . $module['id'])) ?>">Groupes</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pied-liste">
    <span><?= $nombreAffiches ?> <?= $nombreAffiches > 1 ? 'modules affichés' : 'module affiché' ?></span>
    <?= rendre_pagination($page, $nombrePages, $lienPage) ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
