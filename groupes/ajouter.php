<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/SeanceForm.php';
require_once __DIR__ . '/../includes/SeanceRepository.php';

$utilisateur = exiger_connexion();

if (!in_array((string) ($utilisateur['role'] ?? ''), ['administrateur', 'formateur'], true)) {
    rediriger('accueil.php');
}

$depot = new SeanceRepository(db());

$valeurs = SeanceForm::valeursVides();
$erreurs = [];

$groupes = $depot->groupesActifs();
$modules = $depot->modulesDisponibles();
$formateurs = $depot->formateursActifs();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    [
        'valeurs' => $valeurs,
        'donnees' => $donnees,
        'erreurs' => $erreurs
    ] = SeanceForm::valider($_POST);

    if ($erreurs === []) {
        $idsGroupes    = array_map('intval', array_column($groupes, 'idGroupe'));
        $idsModules    = array_map('intval', array_column($modules, 'idModule'));
        $idsFormateurs = array_map('intval', array_column($formateurs, 'idUtilisateur'));

        if (!in_array((int) ($donnees['idGroupe'] ?? 0), $idsGroupes, true)) {
            $erreurs['idGroupe'] = 'Groupe invalide.';
        }

        if (!in_array((int) ($donnees['idModule'] ?? 0), $idsModules, true)) {
            $erreurs['idModule'] = 'Module invalide.';
        }

        if (!in_array((int) ($donnees['idFormateur'] ?? 0), $idsFormateurs, true)) {
            $erreurs['idFormateur'] = 'Formateur invalide.';
        }
    }

    if ($erreurs === []) {
        try {
            $depot->creer($donnees);
            flash('succes', 'La séance a été ajoutée avec succès.');
            rediriger('seances/listes.php');
        } catch (Throwable $e) {
            $erreurs['general'] = 'Une erreur est survenue lors de l’enregistrement : ' . $e->getMessage();
        }
    }
}

$actionFormulaire = url('seances/ajouter.php');
$urlAnnuler = url('seances/listes.php');

$titrePage = 'Ajouter une séance';
$pageActive = 'ajouter_seance';

require __DIR__ . '/../includes/header.php';
?>

<div class="entete-page">
    <h1>Ajouter une séance</h1>
    <a class="btn btn-contour" href="<?= e(url('seances/listes.php')) ?>">
        Retour à la liste
    </a>
</div>

<p>Remplissez les informations pour planifier une nouvelle séance.</p>

<?php require __DIR__ . '/../includes/formulaire_seance.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>