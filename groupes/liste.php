<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/SeanceRepository.php';

$utilisateur = exiger_connexion();
$role = strtolower(trim((string) ($utilisateur['role'] ?? $utilisateur['typeRole'] ?? '')));

if (!in_array($role, ['administrateur', 'formateur'], true)) {
    rediriger('accueil.php');
}

$depot = new SeanceRepository(db());

$idGroupeFiltre = filter_input(INPUT_GET, 'idGroupe', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'groupe_id', FILTER_VALIDATE_INT)
    ?: null;

$idModuleFiltre = filter_input(INPUT_GET, 'idModule', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'module_id', FILTER_VALIDATE_INT)
    ?: null;

$groupes = $depot->groupesActifs();
$modules = $depot->modulesDisponibles();
$seances = $depot->lister(
    $idGroupeFiltre && $idGroupeFiltre > 0 ? $idGroupeFiltre : null,
    $idModuleFiltre && $idModuleFiltre > 0 ? $idModuleFiltre : null
);

$nombreAffiches = count($seances);
$titrePage = 'Liste des séances';
$pageActive = 'seances';

require __DIR__ . '/../includes/header.php';
?>

<div class="entete-page">
    <h1>Liste des séances</h1>
    <a class="btn btn-primaire" href="<?= e(url('seances/ajouter.php')) ?>">
        + Ajouter une séance
    </a>
</div>

<form method="GET" action="<?= e(url('seances/listes.php')) ?>" class="carte" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: end;">
    <div>
        <label for="idGroupe"><strong>Groupe :</strong></label>
        <select name="idGroupe" id="idGroupe">
            <option value="">-- Tous les groupes --</option>
            <?php foreach ($groupes as $g): ?>
                <?php
                $gid = (int) ($g['idGroupe'] ?? 0);
                $gLabel = trim(((string) ($g['codeGroupe'] ?? '')) . ' - ' . ((string) ($g['nomGroupe'] ?? '')), ' -');
                ?>
                <option value="<?= $gid ?>" <?= ((int) $idGroupeFiltre === $gid) ? 'selected' : '' ?>>
                    <?= e($gLabel !== '' ? $gLabel : 'Groupe #' . $gid) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label for="idModule"><strong>Module :</strong></label>
        <select name="idModule" id="idModule">
            <option value="">-- Tous les modules --</option>
            <?php foreach ($modules as $m): ?>
                <?php
                $mid = (int) ($m['idModule'] ?? 0);
                $mLabel = trim(((string) ($m['codeModule'] ?? '')) . ' - ' . ((string) ($m['nomModule'] ?? '')), ' -');
                ?>
                <option value="<?= $mid ?>" <?= ((int) $idModuleFiltre === $mid) ? 'selected' : '' ?>>
                    <?= e($mLabel !== '' ? $mLabel : 'Module #' . $mid) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primaire">Filtrer</button>
        <a href="<?= e(url('seances/listes.php')) ?>" class="btn btn-contour">Réinitialiser</a>
    </div>
</form>

<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>ID</th>
                <th>Date et heure</th>
                <th>Type</th>
                <th>Groupe</th>
                <th>Module</th>
                <th>Formateur</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($seances === []): ?>
                <tr>
                    <td colspan="7" class="vide">Aucune séance trouvée.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($seances as $seance): ?>
                    <?php
                    $idSeance = (int) ($seance['idSeance'] ?? 0);
                    $dateFmt = '-';
                    if (!empty($seance['dateSeance'])) {
                        try {
                            $dateFmt = (new DateTimeImmutable((string) $seance['dateSeance']))->format('d/m/Y H:i');
                        } catch (Throwable $e) {
                            $dateFmt = (string) $seance['dateSeance'];
                        }
                    }

                    $typeRaw = strtolower(trim((string) ($seance['typeSeance'] ?? '')));
                    $typeLabel = in_array($typeRaw, ['presentiel', 'présentiel'], true)
                        ? 'Présentiel'
                        : ($typeRaw === 'distanciel' ? 'Distanciel' : ((string) ($seance['typeSeance'] ?? '-')));

                    $groupeLabel = trim(((string) ($seance['codeGroupe'] ?? '')) . ' - ' . ((string) ($seance['nomGroupe'] ?? '')), ' -');
                    $moduleLabel = trim(((string) ($seance['codeModule'] ?? '')) . ' - ' . ((string) ($seance['nomModule'] ?? '')), ' -');
                    $formateurLabel = trim(((string) ($seance['nomFormateur'] ?? '')) . ' ' . ((string) ($seance['prenomFormateur'] ?? '')));
                    ?>
                    <tr>
                        <td><?= $idSeance ?></td>
                        <td><?= e($dateFmt) ?></td>
                        <td><span class="badge badge-actif"><?= e($typeLabel) ?></span></td>
                        <td><?= e($groupeLabel !== '' ? $groupeLabel : '-') ?></td>
                        <td><?= e($moduleLabel !== '' ? $moduleLabel : '-') ?></td>
                        <td><?= e($formateurLabel !== '' ? $formateurLabel : '-') ?></td>
                        <td>
                            <a class="btn btn-contour" href="<?= e(url('seances/modifier.php?idSeance=' . $idSeance)) ?>">
                                Modifier
                            </a>
                            <a class="btn btn-contour" href="<?= e(url('seances/etudiants.php?idSeance=' . $idSeance)) ?>">
                                Étudiants
                            </a>
                            <a class="btn btn-contour" href="<?= e(url('precence/enregistrer_presences.php?seance_id=' . $idSeance)) ?>">
                                Présences
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="pied-liste">
    <?= $nombreAffiches ?> <?= $nombreAffiches > 1 ? 'séances affichées' : 'séance affichée' ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>