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

$formateurs = $depot->formateursActifs();
$choix = (int) ($module['id_formateur'] ?? 0);
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $choix = (int) entree($_POST, 'formateur');

    if ($choix > 0 && $depot->formateurActifExiste($choix)) {
        $depot->associerFormateur($id, $choix);
        flash('succes', 'Formateur associé au module.');
        rediriger('modules/liste.php');
    }

    $erreur = 'Choisissez un formateur valide.';
}

$titrePage  = 'Associer un formateur';
$pageActive = 'modules';
require __DIR__ . '/../includes/header.php';
?>
<h1>Associer un formateur</h1>
<a class="lien-retour" href="<?= e(url('modules/liste.php')) ?>">‹ Retour à la liste des modules</a>
<p class="sous-titre">Module : <strong><?= e($module['code']) ?> — <?= e($module['intitule']) ?></strong></p>

<form class="formulaire" method="post" action="<?= e(url('modules/formateur.php?id=' . $id)) ?>">
    <?= csrf_champ() ?>

    <div class="champ">
        <label for="formateur">Formateur *</label>
        <select id="formateur" name="formateur" required>
            <option value="">— Choisir un formateur —</option>
            <?php foreach ($formateurs as $formateur): ?>
                <option value="<?= (int) $formateur['id'] ?>" <?= $choix === (int) $formateur['id'] ? 'selected' : '' ?>>
                    <?= e($formateur['matricule'] . ' — ' . $formateur['nom'] . ' ' . $formateur['prenom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($erreur !== null): ?>
            <span class="erreur-champ"><?= e($erreur) ?></span>
        <?php endif; ?>
    </div>

    <div class="boutons">
        <button class="btn btn-primaire" type="submit">Enregistrer</button>
        <a class="btn btn-contour" href="<?= e(url('modules/liste.php')) ?>">Annuler</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
