<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/SeanceRepository.php';

$utilisateur = exiger_connexion();
$pdo = db();

$role = strtolower(trim((string) ($utilisateur['role'] ?? $utilisateur['typeRole'] ?? '')));
if (!in_array($role, ['administrateur', 'formateur'], true)) {
    rediriger('precence/mes_presences.php');
}

$depot = new SeanceRepository($pdo);
$toutesSeances = $depot->lister();

$seances = $toutesSeances;
if ($role === 'formateur') {
    $idFormateur = (int) ($utilisateur['idUtilisateur'] ?? 0);
    if ($idFormateur > 0) {
        $filtrees = array_values(array_filter(
            $toutesSeances,
            static fn(array $s): bool => (int) ($s['idFormateur'] ?? 0) === $idFormateur
        ));
        if ($filtrees !== []) {
            $seances = $filtrees;
        }
    }
}

$idSeance = filter_input(INPUT_GET, 'seance_id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'idSeance', FILTER_VALIDATE_INT);

if (!$idSeance && $seances !== []) {
    $idSeance = (int) $seances[0]['idSeance'];
}

$statutsAutorises = ['present', 'absent', 'retard'];
$erreurs = [];
$messageSucces = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $idSeance = filter_input(INPUT_POST, 'seance_id', FILTER_VALIDATE_INT) ?: 0;
    $presences = $_POST['presences'] ?? [];
    $remarques = $_POST['remarques'] ?? [];

    if ($idSeance > 0 && is_array($presences)) {
        try {
            $pdo->beginTransaction();

            $sqlSave = "
                INSERT INTO presences (seance_id, etudiant_id, statut, remarque)
                VALUES (:seance_id, :etudiant_id, :statut, :remarque)
                ON DUPLICATE KEY UPDATE
                    statut = VALUES(statut),
                    remarque = VALUES(remarque)
            ";
            $stmtSave = $pdo->prepare($sqlSave);

            foreach ($presences as $etudiantId => $statut) {
                $etuIdInt = (int) $etudiantId;
                if ($etuIdInt <= 0) {
                    continue;
                }

                $statutClean = strtolower(trim((string) $statut));
                if (!in_array($statutClean, $statutsAutorises, true)) {
                    $statutClean = 'present';
                }

                $remarqueClean = trim((string) ($remarques[$etudiantId] ?? ''));

                $stmtSave->execute([
                    ':seance_id'   => $idSeance,
                    ':etudiant_id' => $etuIdInt,
                    ':statut'      => $statutClean,
                    ':remarque'    => $remarqueClean !== '' ? $remarqueClean : null,
                ]);
            }

            $pdo->commit();
            $messageSucces = 'Les présences ont été enregistrées avec succès.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreurs['general'] = 'Erreur lors de l’enregistrement : ' . $e->getMessage();
        }
    }
}

$etudiants = ($idSeance && $idSeance > 0) ? $depot->etudiantsParSeance((int) $idSeance) : [];

$titrePage = 'Enregistrer les présences';
$pageActive = 'presences';

require __DIR__ . '/../includes/header.php';
?>

<div class="entete-page">
    <h1>Enregistrer les présences</h1>
    <a class="btn btn-contour" href="<?= e(url('seances/listes.php')) ?>">Liste des séances</a>
</div>

<?php if ($messageSucces !== ''): ?>
    <div class="alerte alerte-succes"><?= e($messageSucces) ?></div>
<?php endif; ?>

<?php if (isset($erreurs['general'])): ?>
    <div class="alerte alerte-erreur"><?= e($erreurs['general']) ?></div>
<?php endif; ?>

<form method="GET" action="<?= e(url('precence/enregistrer_presences.php')) ?>" class="carte">
    <label for="seance_id"><strong>Séance :</strong></label>
    <select name="seance_id" id="seance_id" onchange="this.form.submit()">
        <?php if ($seances === []): ?>
            <option value="">-- Aucune séance disponible --</option>
        <?php else: ?>
            <?php foreach ($seances as $seance): ?>
                <?php
                $sid = (int) $seance['idSeance'];
                $dateFmt = !empty($seance['dateSeance']) ? (string) $seance['dateSeance'] : '';
                try {
                    if ($dateFmt !== '') {
                        $dateFmt = (new DateTimeImmutable($dateFmt))->format('d/m/Y H:i');
                    }
                } catch (Throwable $e) {
                }
                $label = trim(
                    $dateFmt . ' | ' . ($seance['codeGroupe'] ?? '') . ' | ' . ($seance['codeModule'] ?? '') . ' - ' . ($seance['nomModule'] ?? ''),
                    ' | -'
                );
                ?>
                <option value="<?= $sid ?>" <?= $sid === (int) $idSeance ? 'selected' : '' ?>>
                    <?= e($label !== '' ? $label : 'Séance #' . $sid) ?>
                </option>
            <?php endforeach; ?>
        <?php endif; ?>
    </select>
</form>

<form method="POST" action="<?= e(url('precence/enregistrer_presences.php')) ?>">
    <?= csrf_champ() ?>
    <input type="hidden" name="seance_id" value="<?= (int) $idSeance ?>">

    <div class="defilement-horizontal">
        <table class="tableau">
            <thead>
                <tr>
                    <th>N° Inscription</th>
                    <th>Étudiant</th>
                    <th>Statut</th>
                    <th>Remarque</th>
                    <th>Modification</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($etudiants === []): ?>
                    <tr>
                        <td colspan="5" class="vide">Aucun étudiant trouvé pour cette séance.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($etudiants as $etudiant): ?>
                        <?php
                        $etuId = (int) ($etudiant['idUtilisateur'] ?? 0);
                        $idPresence = (int) ($etudiant['idPresence'] ?? 0);
                        $statutActuel = strtolower(trim((string) ($etudiant['statutPresence'] ?? 'present')));
                        if (!in_array($statutActuel, $statutsAutorises, true)) {
                            $statutActuel = 'present';
                        }
                        ?>
                        <tr>
                            <td><?= e((string) ($etudiant['numInscription'] ?? '-')) ?></td>
                            <td><?= e(trim(((string) ($etudiant['nom'] ?? '')) . ' ' . ((string) ($etudiant['prenom'] ?? '')))) ?></td>
                            <td>
                                <select name="presences[<?= $etuId ?>]">
                                    <option value="present" <?= $statutActuel === 'present' ? 'selected' : '' ?>>Présent</option>
                                    <option value="absent" <?= $statutActuel === 'absent' ? 'selected' : '' ?>>Absent</option>
                                    <option value="retard" <?= $statutActuel === 'retard' ? 'selected' : '' ?>>Retard</option>
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                       name="remarques[<?= $etuId ?>]"
                                       value="<?= e((string) ($etudiant['remarque'] ?? '')) ?>"
                                       placeholder="Remarque optionnelle">
                            </td>
                            <td>
                                <?php if ($idPresence > 0): ?>
                                    <a class="btn btn-contour" href="<?= e(url('precence/modifier_presence.php?id=' . $idPresence)) ?>">
                                        Modifier
                                    </a>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($etudiants !== []): ?>
        <div style="margin-top: 1rem;">
            <button type="submit" class="btn btn-primaire">Enregistrer les présences</button>
        </div>
    <?php endif; ?>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>