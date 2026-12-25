<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ResultatRepository.php';

$utilisateur = exiger_role('formateur');

$depot = new ResultatRepository(db());
$resultats = $depot->resultatsFormateur(
    (int) ($utilisateur['id'] ?? $utilisateur['idUtilisateur'] ?? 0)
);

$titrePage = 'Les résultats';
$pageActive = 'resultats';

require __DIR__ . '/../includes/header.php';
?>

<h1>Les résultats</h1>

<div class="defilement-horizontal">
    <table class="tableau">
        <thead>
            <tr>
                <th>Stagiaire</th>
                <th>Matricule</th>
                <th>Module</th>
                <th>Évaluation</th>
                <th>Date</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultats === []): ?>
                <tr>
                    <td colspan="6" class="vide">
                        Aucun résultat disponible.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($resultats as $resultat): ?>
                <tr>
                    <td><?= e($resultat['prenom'] . ' ' . $resultat['nom']) ?></td>
                    <td><?= e((string) $resultat['matricule']) ?></td>
                    <td><?= e($resultat['module']) ?></td>
                    <td><?= e($resultat['evaluation']) ?></td>
                    <td><?= e((string) $resultat['dateSeance']) ?></td>
                    <td><?= e((string) $resultat['valeur']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>