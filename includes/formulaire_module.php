<?php
declare(strict_types=1);

/*
 * Formulaire commun « Créer / Modifier un module ».
 * Variables attendues : $valeurs, $erreurs, $actionFormulaire, $urlAnnuler.
 */
$erreurChamp = static fn (string $champ): string => isset($erreurs[$champ])
    ? '<span class="erreur-champ">' . e($erreurs[$champ]) . '</span>'
    : '';
?>
<form class="formulaire" method="post" action="<?= e($actionFormulaire) ?>">
    <?= csrf_champ() ?>

    <?php if (isset($erreurs['general'])): ?>
        <div class="alerte alerte-erreur" role="alert"><?= e($erreurs['general']) ?></div>
    <?php endif; ?>

    <div class="grille-formulaire">
        <div class="champ">
            <label for="code">Code *</label>
            <input id="code" name="code" type="text" maxlength="50" required
                   placeholder="M202" value="<?= e($valeurs['code']) ?>">
            <?= $erreurChamp('code') ?>
        </div>

        <div class="champ">
            <label for="intitule">Intitulé *</label>
            <input id="intitule" name="intitule" type="text" maxlength="150" required
                   value="<?= e($valeurs['intitule']) ?>">
            <?= $erreurChamp('intitule') ?>
        </div>

        <div class="champ">
            <label for="volume_horaire">Volume horaire (heures) *</label>
            <input id="volume_horaire" name="volume_horaire" type="number" min="1" step="1" required
                   value="<?= e($valeurs['volume_horaire']) ?>">
            <?= $erreurChamp('volume_horaire') ?>
        </div>

        <div class="champ champ-large">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" maxlength="2000"><?= e($valeurs['description']) ?></textarea>
            <?= $erreurChamp('description') ?>
        </div>

        <div class="champ champ-actions champ-actions-ligne">
            <p class="note">* champs obligatoires</p>
            <p class="note note-erreur">Le code du module doit être unique</p>
            <div class="boutons">
                <button class="btn btn-primaire" type="submit">Enregistrer</button>
                <a class="btn btn-contour" href="<?= e($urlAnnuler) ?>">Annuler</a>
            </div>
        </div>
    </div>
</form>
