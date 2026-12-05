<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/SeanceForm.php';
require_once __DIR__ . '/../includes/SeanceRepository.php';

$utilisateur = exiger_connexion();

if (!in_array((string) ($utilisateur['role'] ?? ''), ['administrateur', 'formateur'], true)) {
    rediriger('accueil.php');
}

$idSeance = filter_input(INPUT_GET, 'idSeance', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'idSeance', FILTER_VALIDATE_INT)
    ?: 0;

if ($idSeance <= 0) {
    rediriger('seances/listes.php');
}

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$depot = new SeanceRepository($pdo);

$seance = $depot->trouver($idSeance);
if ($seance === null) {
    flash('erreur', 'Séance introuvable.');
    rediriger('seances/listes.php');
}

$groupes = $depot->groupesActifs();
$modules = $depot->modulesDisponibles();
$formateurs = $depot->formateursActifs();

$valeurs = [
    'dateSeance'  => (string) ($seance['dateSeance'] ?? ''),
    'typeSeance'  => (string) ($seance['typeSeance'] ?? 'Presentiel'),
    'idGroupe'    => (string) ($seance['idGroupe'] ?? ''),
    'idModule'    => (string) ($seance['idModule'] ?? ''),
    'idFormateur' => (string) ($seance['idFormateur'] ?? ''),
];
$erreurs = [];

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
            $sCols = $pdo->query('DESCRIBE seance')->fetchAll(PDO::FETCH_COLUMN);
            $sPk        = in_array('idSeance', $sCols, true) ? 'idSeance' : 'id';
            $sDate      = in_array('dateSeance', $sCols, true) ? 'dateSeance' : 'date_seance';
            $sType      = in_array('typeSeance', $sCols, true) ? 'typeSeance' : (in_array('type', $sCols, true) ? 'type' : '');
            $sGroupe    = in_array('idGroupe', $sCols, true) ? 'idGroupe' : 'groupe_id';
            $sModule    = in_array('idModule', $sCols, true) ? 'idModule' : 'module_id';
            $sFormateur = in_array('idFormateur', $sCols, true) ? 'idFormateur' : 'formateur_id';

            $assignations = [
                "`$sDate` = :dateSeance",
                "`$sGroupe` = :idGroupe",
                "`$sModule` = :idModule",
                "`$sFormateur` = :idFormateur",
            ];
            $params = [
                'dateSeance'  => (string) ($donnees['dateSeance'] ?? ''),
                'idGroupe'    => (int) ($donnees['idGroupe'] ?? 0),
                'idModule'    => (int) ($donnees['idModule'] ?? 0),
                'idFormateur' => (int) ($donnees['idFormateur'] ?? 0),
                'id'          => $idSeance,
            ];

            if ($sType !== '') {
                $assignations[] = "`$sType` = :typeSeance";
                $params['typeSeance'] = (string) ($donnees['typeSeance'] ?? 'Presentiel');
            }

            $sql = 'UPDATE seance SET ' . implode(', ', $assignations) . " WHERE `$sPk` = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            flash('succes', 'La séance a été modifiée avec succès.');
            rediriger('seances/listes.php');
        } catch (Throwable $e) {
            $erreurs['general'] = 'Une erreur est survenue lors de la modification : ' . $e->getMessage();
        }
    }
}

$actionFormulaire = url('seances/modifier.php?idSeance=' . $idSeance);
$urlAnnuler = url('seances/listes.php');

$titrePage = 'Modifier une séance';
$pageActive = 'seances';

require __DIR__ . '/../includes/header.php';
?>

<div class="entete-page">
    <h1>Modifier une séance #<?= $idSeance ?></h1>
    <a class="btn btn-contour" href="<?= e(url('seances/listes.php')) ?>">
        Retour à la liste
    </a>
</div>

<p>Modifiez les informations de la séance puis validez.</p>

<?php require __DIR__ . '/../includes/formulaire_seance.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>