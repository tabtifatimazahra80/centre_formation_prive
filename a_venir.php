<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/menu.php';

$utilisateur = exiger_connexion();
$cle = entree($_GET, 'r');

$rubrique = null;
foreach (menu_pour_role($utilisateur['role']) as $element) {
    if ($element['cle'] === $cle) {
        $rubrique = $element;
        break;
    }
}

if ($rubrique === null) {
    rediriger('accueil.php');
}

$notes = [];
$erreurNotes = null;

if ($cle === 'resultats') {
    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT idNote, valeur, idEvaluation
             FROM note
             WHERE idStagiaire = :idStagiaire
             ORDER BY idNote DESC'
        );
        $stmt->execute([':idStagiaire' => (int) $utilisateur['id']]);
        $notes = $stmt->fetchAll();
    } catch (Throwable $e) {
        $erreurNotes = 'Impossible de charger les notes pour le moment.';
    }
}

$titrePage  = $rubrique['libelle'];
$pageActive = $rubrique['cle'];
require __DIR__ . '/includes/header.php';
?>
<h1><?= e($rubrique['libelle']) ?></h1>

<?php if ($cle === 'resultats'): ?>
    <?php if ($erreurNotes !== null): ?>
        <p class="sous-titre"><?= e($erreurNotes) ?></p>
    <?php elseif (empty($notes)): ?>
        <p class="sous-titre">Aucune note enregistrée pour le moment.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Évaluation</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notes as $note): ?>
                    <tr>
                        <td>Évaluation #<?= (int) $note['idEvaluation'] ?></td>
                        <td><?= e((string) $note['valeur']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php else: ?>
    <p class="sous-titre">Cette rubrique sera disponible dans un prochain sprint.</p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>