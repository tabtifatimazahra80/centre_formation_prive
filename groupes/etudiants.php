<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/GroupeRepository.php';
require_once __DIR__ . '/../includes/AffectationRepository.php';

exiger_role('administrateur');

$groupes = new GroupeRepository(db());
$affectations = new AffectationRepository(db());

$idGroupe = (int) entree($_GET, 'id');
$groupe = $groupes->trouver($idGroupe);

if ($groupe === null) {
    flash('erreur', 'Groupe introuvable.');
    rediriger('groupes/liste.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $action = entree($_POST, 'action');
    $idEtudiant = (int) entree($_POST, 'etudiant');

    if ($action === 'ajouter' && $idEtudiant > 0) {
        $reussi = $affectations->ajouter($idEtudiant, $idGroupe);
        flash($reussi ? 'succes' : 'erreur', $reussi ? 'Étudiant ajouté au groupe.' : "Impossible d'ajouter cet étudiant.");
    } elseif ($action === 'retirer' && $idEtudiant > 0) {
        $reussi = $affectations->retirer($idEtudiant, $idGroupe);
        flash($reussi ? 'succes' : 'erreur', $reussi ? 'Étudiant retiré du groupe.' : 'Impossible de retirer cet étudiant.');
    }

    rediriger('groupes/etudiants.php?id=' . $idGroupe);
}

$etudiants = $affectations->etudiantsDuGroupe($idGroupe);
$candidats = $affectations->etudiantsSansGroupe();

$titrePage  = 'Ajouter ou retirer des étudiants';
$pageActive = 'groupes';
require __DIR__ . '/../includes/header.php';
?>
<h1>Ajouter ou retirer des étudiants</h1>
<a class="lien-retour" href="<?= e(url('groupes/fiche.php?id=' . $idGroupe)) ?>">‹ Retour au groupe <?= e($groupe['code']) ?></a>

<h2 class="titre-section">Ajouter un étudiant au groupe <?= e($groupe['code']) ?></h2>
<?php if ($candidats === []): ?>
    <p class="sous-titre">Aucun étudiant sans groupe à ajouter.</p>
<?php else: ?>
    <form class="formulaire-ligne" method="post" action="<?= e(url('groupes/etudiants.php?id=' . $idGroupe)) ?>">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="ajouter">
        <div class="champ">
            <label for="etudiant">Étudiant</label>
            <select id="etudiant" name="etudiant" required>
                <option value="">— Choisir un étudiant —</option>
                <?php foreach ($candidats as $candidat): ?>
                    <option value="<?= (int) $candidat['id'] ?>">
                        <?= e($candidat['matricule'] . ' — ' . $candidat['nom'] . ' ' . $candidat['prenom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primaire" type="submit">Ajouter</button>
    </form>
<?php endif; ?>

<h2 class="titre-section">Étudiants du groupe (<?= count($etudiants) ?>)</h2>
<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>Matricule</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($etudiants === []): ?>
                <tr><td colspan="5" class="vide">Aucun étudiant dans ce groupe.</td></tr>
            <?php endif; ?>
            <?php foreach ($etudiants as $etudiant): ?>
                <tr>
                    <td><?= e($etudiant['matricule']) ?></td>
                    <td><?= e($etudiant['nom']) ?></td>
                    <td><?= e($etudiant['prenom']) ?></td>
                    <td><?= e($etudiant['email']) ?></td>
                    <td class="actions">
                        <form method="post" action="<?= e(url('groupes/etudiants.php?id=' . $idGroupe)) ?>">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="action" value="retirer">
                            <input type="hidden" name="etudiant" value="<?= (int) $etudiant['id'] ?>">
                            <button class="btn btn-danger btn-petit" type="submit">Retirer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
