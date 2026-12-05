<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ModuleForm.php';

exiger_role('administrateur');

$depot = new ModuleRepository(db());
$valeurs = ModuleForm::valeursVides();
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    ['valeurs' => $valeurs, 'donnees' => $donnees, 'erreurs' => $erreurs] = ModuleForm::valider($_POST, $depot);

    if ($erreurs === []) {
        try {
            $depot->creer($donnees);
            flash('succes', 'Module créé.');
            rediriger('modules/liste.php');
        } catch (PDOException $e) {
            // 1062 = doublon (deux enregistrements simultanés)
            if (($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            $erreurs['general'] = 'Le code du module doit être unique.';
        }
    }
}

$actionFormulaire = url('modules/ajouter.php');
$urlAnnuler = url('modules/liste.php');

$titrePage  = 'Créer un module';
$pageActive = 'modules';
require __DIR__ . '/../includes/header.php';
?>
<h1>Créer un module</h1>
<?php require __DIR__ . '/../includes/formulaire_module.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
