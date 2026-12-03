<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/GroupeRepository.php';
require_once __DIR__ . '/../includes/AffectationRepository.php';

exiger_role('administrateur');

$groupes = new GroupeRepository(db());
$affectations = new AffectationRepository(db());

$groupe = $groupes->trouver((int) entree($_GET, 'id'));

if ($groupe === null) {
    flash('erreur', 'Groupe introuvable.');
    rediriger('groupes/liste.php');
}

$etudiants = $affectations->etudiantsDuGroupe((int) $groupe['id']);

$lignes = [
    'Code groupe' => $groupe['code'],
    'Nom'         => $groupe['nom'],
    'Filière'     => $groupe['filiere'],
    'Année'       => $groupe['annee'],
    'Effectif'    => count($etudiants) . ' / ' . (int) $groupe['capacite'],
    'Statut'      => $groupe['statut'] === 'actif' ? 'Actif' : 'Inactif',
];

$titrePage  = 'Étudiants du groupe';
$pageActive = 'groupes';
require __DIR__ . '/../includes/header.php';
?>
<h1>Étudiants du groupe</h1>
<a class="lien-retour" href="<?= e(url('groupes/liste.php')) ?>">‹ Retour à la liste des groupes</a>

<div class="disposition-fiche">
    <section class="fiche">
        <dl>
            <?php foreach ($lignes as $libelle => $valeur): ?>
                <div class="ligne-fiche">
                    <dt><?= e($libelle) ?></dt>
                    <dd><?= e($valeur) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>

        <div class="boutons">
            <a class="btn btn-primaire" href="<?= e(url('groupes/etudiants.php?id=' . $groupe['id'])) ?>">Ajouter ou retirer des étudiants</a>
        </div>
    </section>
</div>

<h2 class="titre-section">Étudiants du groupe (<?= count($etudiants) ?>)</h2>
<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>Matricule</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Email</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($etudiants === []): ?>
                <tr><td colspan="5" class="vide">Aucun étudiant dans ce groupe.</td></tr>
            <?php endif; ?>
            <?php foreach ($etudiants as $etudiant): ?>
                <?php $actif = $etudiant['statut'] === 'actif'; ?>
                <tr>
                    <td><?= e($etudiant['matricule']) ?></td>
                    <td><?= e($etudiant['nom']) ?></td>
                    <td><?= e($etudiant['prenom']) ?></td>
                    <td><?= e($etudiant['email']) ?></td>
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
