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

/** @var PDO $pdo */
$pdo = db();

$message = "";

// 1. Traitement du formulaire d'enregistrement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer_notes'])) {
    $id_evaluation = intval($_POST['id_evaluation'] ?? 0);
    $notes = $_POST['notes'] ?? [];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO note (idStagiaire, idEvaluation, valeur)
            VALUES (:id_stagiaire, :id_evaluation, :note)
            ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)
        ");

        foreach ($notes as $id_stagiaire => $valeur_note) {
            $valeur_note = trim((string)$valeur_note);
            if ($valeur_note !== '') {
                $note_float = floatval(str_replace(',', '.', $valeur_note));
                if ($note_float >= 0 && $note_float <= 20) {
                    $stmt->execute([
                        ':id_stagiaire' => intval($id_stagiaire),
                        ':id_evaluation' => $id_evaluation,
                        ':note' => $note_float
                    ]);
                }
            }
        }
        $pdo->commit();
        $message = "<p style='color: green;'>Les notes ont été enregistrées avec succès.</p>";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "<p style='color: red;'>Erreur lors de l'enregistrement : " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// 2. Récupération des évaluations disponibles
$evaluations = $pdo->query("
    SELECT e.idSeance AS id_evaluation, e.intitule AS titre, s.dateSeance AS date_evaluation
    FROM evaluation e
    INNER JOIN seance s ON s.idSeance = e.idSeance
    ORDER BY s.dateSeance DESC
")->fetchAll(PDO::FETCH_ASSOC);

// 3. Si une évaluation est sélectionnée, récupérer les stagiaires
$stagiaires = [];
$selected_eval = isset($_GET['id_evaluation'])
    ? intval($_GET['id_evaluation'])
    : (isset($_POST['id_evaluation']) ? intval($_POST['id_evaluation']) : 0);

if ($selected_eval > 0) {
    $stmt = $pdo->prepare("
        SELECT u.idUtilisateur AS id_stagiaire, u.nom, u.prenom, n.valeur AS note
        FROM evaluation e
        INNER JOIN seance s ON s.idSeance = e.idSeance
        INNER JOIN stagiaire st ON st.idGroupe = s.idGroupe
        INNER JOIN utilisateur u ON u.idUtilisateur = st.idUtilisateur
        LEFT JOIN note n ON u.idUtilisateur = n.idStagiaire AND n.idEvaluation = e.idSeance
        WHERE e.idSeance = :id_eval
        ORDER BY u.nom, u.prenom
    ");
    $stmt->execute([':id_eval' => $selected_eval]);
    $stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Saisir les notes</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2>Saisir les notes d'une évaluation</h2>
        <?= $message ?>

        <!-- Sélection de l'évaluation -->
        <form method="GET" action="saisirNote.php">
            <label for="id_evaluation">Choisir une évaluation :</label>
            <select name="id_evaluation" id="id_evaluation" onchange="this.form.submit()" required>
                <option value="">-- Sélectionner --</option>
                <?php foreach ($evaluations as $eval): ?>
                    <option value="<?= (int)$eval['id_evaluation'] ?>" <?= ($selected_eval === (int)$eval['id_evaluation']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($eval['titre']) ?> (<?= htmlspecialchars($eval['date_evaluation']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- Formulaire de saisie des notes -->
        <?php if ($selected_eval > 0 && !empty($stagiaires)): ?>
            <form method="POST" action="saisirNote.php">
                <input type="hidden" name="id_evaluation" value="<?= $selected_eval ?>">
                <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; margin-top: 20px;">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Note (/20)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stagiaires as $st): ?>
                            <tr>
                                <td><?= htmlspecialchars($st['nom']) ?></td>
                                <td><?= htmlspecialchars($st['prenom']) ?></td>
                                <td>
                                    <input
                                        type="number"
                                        step="0.25"
                                        min="0"
                                        max="20"
                                        name="notes[<?= (int)$st['id_stagiaire'] ?>]"
                                        value="<?= $st['note'] !== null ? htmlspecialchars((string)$st['note']) : '' ?>"
                                        placeholder="Ex: 15.5"
                                    >
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <br>
                <button type="submit" name="enregistrer_notes">Enregistrer les notes</button>
            </form>
        <?php elseif ($selected_eval > 0): ?>
            <p>Aucun stagiaire trouvé pour cette évaluation.</p>
        <?php endif; ?>

        <br>
        <a href="editNote.php<?= $selected_eval > 0 ? '?id_evaluation=' . $selected_eval : '' ?>">Modifier les notes</a> |
        <a href="../accueil.php">Retour à l'accueil</a>
    </div>
</body>
</html>