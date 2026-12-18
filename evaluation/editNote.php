<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
} elseif (file_exists(__DIR__ . '/../config/db_exemple.php')) {
    require_once __DIR__ . '/../config/db_exemple.php';
} else {
    http_response_code(500);
    exit('Fichier de connexion base de données introuvable.');
}
require_once __DIR__ . '/../includes/auth.php';

$utilisateur = exiger_connexion();
/** @var PDO $pdo */
$pdo = db();

$message = "";

// 1. Mise à jour d'une note spécifique
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier_note'])) {
    $id_note = intval($_POST['id_note'] ?? 0);
    $nouvelle_note = floatval(str_replace(',', '.', (string)($_POST['note'] ?? '')));

    if ($id_note > 0 && $nouvelle_note >= 0 && $nouvelle_note <= 20) {
        $stmt = $pdo->prepare("UPDATE note SET valeur = :note WHERE idNote = :id_note");
        if ($stmt->execute([':note' => $nouvelle_note, ':id_note' => $id_note])) {
            $message = "<p style='color: green;'>Note mise à jour avec succès.</p>";
        } else {
            $message = "<p style='color: red;'>Erreur lors de la mise à jour.</p>";
        }
    } else {
        $message = "<p style='color: red;'>La note doit être comprise entre 0 et 20.</p>";
    }
}

// 2. Récupération des évaluations
$evaluations = $pdo->query("
    SELECT e.idSeance AS id_evaluation, e.intitule AS titre, s.dateSeance AS date_evaluation
    FROM evaluation e
    INNER JOIN seance s ON s.idSeance = e.idSeance
    ORDER BY s.dateSeance DESC
")->fetchAll(PDO::FETCH_ASSOC);

$selected_eval = isset($_GET['id_evaluation'])
    ? intval($_GET['id_evaluation'])
    : (isset($_POST['id_evaluation']) ? intval($_POST['id_evaluation']) : 0);

$notes_existantes = [];

if ($selected_eval > 0) {
    $stmt = $pdo->prepare("
        SELECT n.idNote AS id_note, n.valeur AS note, u.nom, u.prenom
        FROM note n
        INNER JOIN utilisateur u ON n.idStagiaire = u.idUtilisateur
        WHERE n.idEvaluation = :id_eval
        ORDER BY u.nom, u.prenom
    ");
    $stmt->execute([':id_eval' => $selected_eval]);
    $notes_existantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier les notes</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2>Modifier les notes déjà saisies</h2>
        <?= $message ?>

        <!-- Filtre par évaluation -->
        <form method="GET" action="editNote.php">
            <label for="id_evaluation">Filtrer par évaluation :</label>
            <select name="id_evaluation" id="id_evaluation" onchange="this.form.submit()" required>
                <option value="">-- Sélectionner --</option>
                <?php foreach ($evaluations as $eval): ?>
                    <option value="<?= (int)$eval['id_evaluation'] ?>" <?= ($selected_eval === (int)$eval['id_evaluation']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($eval['titre'] . ' (' . $eval['date_evaluation'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- Liste des notes modifiables -->
        <?php if ($selected_eval > 0 && !empty($notes_existantes)): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; margin-top: 20px;">
                <thead>
                    <tr>
                        <th>Stagiaire</th>
                        <th>Note actuelle (/20)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes_existantes as $row): ?>
                        <?php $formId = "form_note_" . (int)$row['id_note']; ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nom'] . ' ' . $row['prenom']) ?></td>
                            <td>
                                <form id="<?= $formId ?>" method="POST" action="editNote.php">
                                    <input type="hidden" name="id_evaluation" value="<?= $selected_eval ?>">
                                    <input type="hidden" name="id_note" value="<?= (int)$row['id_note'] ?>">
                                </form>
                                <input
                                    type="number"
                                    step="0.25"
                                    min="0"
                                    max="20"
                                    name="note"
                                    form="<?= $formId ?>"
                                    value="<?= htmlspecialchars((string)$row['note']) ?>"
                                    required
                                >
                            </td>
                            <td>
                                <button type="submit" name="modifier_note" form="<?= $formId ?>">Modifier</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($selected_eval > 0): ?>
            <p>Aucune note enregistrée pour cette évaluation.</p>
        <?php endif; ?>

        <br>
        <a href="saisirNote.php<?= $selected_eval > 0 ? '?id_evaluation=' . $selected_eval : '' ?>">Saisir les notes</a> |
        <a href="../accueil.php">Retour à l'accueil</a>
    </div>
</body>
</html>