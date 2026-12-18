<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/StagiaireRepository.php';
require_once __DIR__ . '/../includes/ImportEtudiants.php';

exiger_role('administrateur');

$resultat = null;
$erreurFichier = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    if (!isset($_FILES['fichier_csv']) || !is_array($_FILES['fichier_csv'])) {
        $erreurFichier = 'Veuillez sélectionner un fichier CSV.';
    } else {
        $fichier = $_FILES['fichier_csv'];
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreurFichier = match ($fichier['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée.',
                UPLOAD_ERR_NO_FILE => 'Veuillez sélectionner un fichier CSV.',
                default => 'Une erreur est survenue pendant l’envoi du fichier.',
            };
        } elseif ((int) $fichier['size'] > 2 * 1024 * 1024) {
            $erreurFichier = 'Le fichier ne doit pas dépasser 2 Mo.';
        } elseif (strtolower(pathinfo((string) $fichier['name'], PATHINFO_EXTENSION)) !== 'csv') {
            $erreurFichier = 'Le fichier doit être au format .csv.';
        } elseif (!is_uploaded_file($fichier['tmp_name'])) {
            $erreurFichier = 'Le fichier envoyé est invalide.';
        } else {
            try {
                $depot = new StagiaireRepository(db());
                $importateur = new ImportEtudiants();
                $resultat = $importateur->importer($fichier['tmp_name'], $depot);
            } catch (RuntimeException $e) {
                $erreurFichier = $e->getMessage();
            } catch (Throwable $e) {
                error_log('Import CSV étudiants : ' . $e->getMessage());
                $erreurFichier = 'Une erreur technique a empêché la lecture du fichier.';
            }
        }
    }
}

$titrePage  = 'Importer des étudiants';
$pageActive = 'etudiants';
require __DIR__ . '/../includes/header.php';
?>
<div class="entete-page">
    <h1>Importer des étudiants</h1>
    <a class="btn btn-clair" href="<?= e(url('etudiants/liste.php')) ?>">‹ Retour à la liste</a>
</div>

<section class="fiche">
    <h2>Fichier CSV</h2>
    <p>Le fichier doit contenir les colonnes obligatoires <strong>matricule, nom, prenom, email</strong>.</p>
    <p>Les colonnes <strong>telephone, date_naissance, statut</strong> sont facultatives. La date accepte jj/mm/aaaa ou aaaa-mm-jj. Le statut accepte actif ou inactif (actif par défaut).</p>
    <p><a href="<?= e(url('etudiants/modele_import.csv')) ?>" download>Télécharger le modèle CSV</a></p>

    <?php if ($erreurFichier !== null): ?>
        <div class="alerte alerte-erreur" role="alert"><?= e($erreurFichier) ?></div>
    <?php endif; ?>

    <?php if ($resultat !== null): ?>
        <div class="alerte <?= $resultat['importes'] > 0 ? 'alerte-succes' : 'alerte-erreur' ?>" role="status">
            <?= (int) $resultat['importes'] ?> étudiant(s) importé(s).
            <?= count($resultat['erreurs']) ?> ligne(s) en erreur.
        </div>
        <?php if ($resultat['erreurs'] !== []): ?>
            <h3>Détails des lignes non importées</h3>
            <ul>
                <?php foreach ($resultat['erreurs'] as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" action="<?= e(url('etudiants/importer.php')) ?>">
        <?= csrf_champ() ?>
        <div class="champ">
            <label for="fichier_csv">Choisir le fichier CSV (2 Mo maximum)</label>
            <input type="file" id="fichier_csv" name="fichier_csv" accept=".csv,text/csv" required>
        </div>
        <div class="boutons">
            <button class="btn btn-primaire" type="submit">Importer les étudiants</button>
            <a class="btn btn-clair" href="<?= e(url('etudiants/liste.php')) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
