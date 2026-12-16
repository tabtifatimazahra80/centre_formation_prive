<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/config.php';
if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
} else {
    require_once __DIR__ . '/../config/db_exemple.php';
}
require_once __DIR__ . '/../includes/auth.php';

$utilisateur = exiger_connexion();
/** @var PDO $pdo */
$pdo = db();

$message = "";
$idFormateur = (int) (
    $utilisateur['idUtilisateur']
    ?? $utilisateur['id']
    ?? $_SESSION['idUtilisateur']
    ?? $_SESSION['user_id']
    ?? $_SESSION['id']
    ?? 2
);

// 1. Enregistrer la nouvelle évaluation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $intitule = trim($_POST['intitule'] ?? '');
    $idModule = (int) ($_POST['id_module'] ?? 0);
    $idGroupe = (int) ($_POST['id_groupe'] ?? 0);
    $dateSeance = str_replace('T', ' ', $_POST['date_seance'] ?? '') . ':00';
    $typeSeance = $_POST['type_seance'] ?? 'Presentiel';

    if ($intitule !== '' && $idModule > 0 && $idGroupe > 0 && $_POST['date_seance'] !== '' && $idFormateur > 0) {
        // Créer la séance liée au module et au groupe
        $stmt = $pdo->prepare("
            INSERT INTO seance (dateSeance, typeSeance, idModule, idGroupe, idFormateur)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$dateSeance, $typeSeance, $idModule, $idGroupe, $idFormateur]);

        $idSeance = $pdo->lastInsertId();

        // Créer l'évaluation liée à cette séance
        $stmtEval = $pdo->prepare("
            INSERT INTO evaluation (idSeance, intitule)
            VALUES (?, ?)
        ");
        $stmtEval->execute([$idSeance, $intitule]);

        $message = "Évaluation créée avec succès !";
    } else {
        $message = "Veuillez remplir tous les champs.";
    }
}

// 2. Récupérer les modules et les groupes
$modules = $pdo->query("SELECT idModule, codeModule, intitule FROM module")->fetchAll();
$groupes = $pdo->query("SELECT idGroupe, codeGroupe FROM groupe")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer une évaluation</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Créer une évaluation</h2>
    <?php if ($message): ?><p><?= htmlspecialchars($message) ?></p><?php endif; ?>

    <form method="POST">
        <p>
            <label>Titre de l'évaluation :</label><br>
            <input type="text" name="intitule" required>
        </p>

        <p>
            <label>Module :</label><br>
            <select name="id_module" required>
                <option value="">-- Choisir un module --</option>
                <?php foreach ($modules as $m): ?>
                    <option value="<?= $m['idModule'] ?>">
                        <?= htmlspecialchars($m['codeModule'] . ' - ' . $m['intitule']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label>Groupe :</label><br>
            <select name="id_groupe" required>
                <option value="">-- Choisir un groupe --</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= $g['idGroupe'] ?>">
                        <?= htmlspecialchars($g['codeGroupe']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label>Date et heure :</label><br>
            <input type="datetime-local" name="date_seance" required>
        </p>

        <p>
            <label>Type :</label><br>
            <select name="type_seance">
                <option value="Presentiel">Présentiel</option>
                <option value="Distanciel">Distanciel</option>
            </select>
        </p>

        <button type="submit">Créer</button>
    </form>

    <br>
    <a href="saisirNote.php">Saisir les notes</a>
    <a href="../accueil.php">Accueil</a>
</div>
</body>
</html>