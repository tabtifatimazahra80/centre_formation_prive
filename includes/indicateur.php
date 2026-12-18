<?php
declare(strict_types=1);

$roleUtilisateur = $_SESSION['role']
    ?? $_SESSION['utilisateur']['role']
    ?? $_SESSION['user']['role']
    ?? '';

$estAdmin = strtolower((string) $roleUtilisateur) === 'administrateur';
$indicateurNbSeances = 0;

if ($estAdmin) {
    try {
        $stmt = db()->query("SELECT COUNT(*) AS total FROM seance");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $indicateurNbSeances = (int) ($row['total'] ?? 0);
    } catch (PDOException $e) {
        $indicateurNbSeances = 0;
    }
}
?>

<?php if ($estAdmin): ?>
    <div class="cartes" style="margin-bottom: 1.5rem;">
        <div class="carte">
            <strong>Nombre total de séances</strong>
            <span><?= htmlspecialchars((string) $indicateurNbSeances, ENT_QUOTES, 'UTF-8') ?> séance(s) enregistrée(s)</span>
        </div>
    </div>
<?php endif; ?>