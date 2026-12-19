<?php
// Notification simple pour l'utilisateur connecté
$utilisateurConnecte = !empty($_SESSION['idUtilisateur'])
    || !empty($_SESSION['utilisateur'])
    || !empty($_SESSION['user'])
    || !empty($_SESSION['id']);

$messageNotification = null;

if ($utilisateurConnecte) {
    if (!empty($_SESSION['notification_simple'])) {
        $messageNotification = (string) $_SESSION['notification_simple'];
        unset($_SESSION['notification_simple']);
    } elseif (!empty($_SESSION['notification'])) {
        $messageNotification = (string) $_SESSION['notification'];
        unset($_SESSION['notification']);
    } else {
        $messageNotification = "Bienvenue sur la plateforme du centre de formation : consultez vos dernières mises à jour.";
    }
}
?>

<?php if ($utilisateurConnecte && $messageNotification !== null): ?>
    <div class="alert alert-info notification-simple" role="alert">
        <strong>Notification :</strong>
        <span><?= htmlspecialchars($messageNotification, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>