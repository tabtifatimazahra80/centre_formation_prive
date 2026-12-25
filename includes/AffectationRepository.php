<?php
declare(strict_types=1);

/**
 * Affectation des étudiants aux groupes (colonne stagiaire.idGroupe).
 * La capacité est contrôlée dans une transaction en verrouillant le groupe,
 * afin d'éviter que deux administrateurs dépassent la capacité simultanément.
 */
final class AffectationRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Étudiants appartenant à un groupe, triés par matricule. */
    public function etudiantsDuGroupe(int $idGroupe): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.idUtilisateur AS id, s.numInscription AS matricule,
                    u.nom, u.prenom, u.email, u.statut
             FROM stagiaire s
             INNER JOIN utilisateur u ON u.idUtilisateur = s.idUtilisateur
             WHERE s.idGroupe = :groupe
             ORDER BY s.numInscription'
        );
        $stmt->execute([':groupe' => $idGroupe]);

        return $stmt->fetchAll();
    }

    /** Nombre actuel d'étudiants affectés au groupe. */
    public function compterEtudiantsDuGroupe(int $idGroupe): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM stagiaire WHERE idGroupe = :groupe');
        $stmt->execute([':groupe' => $idGroupe]);

        return (int) $stmt->fetchColumn();
    }

    /** Étudiants actifs qui n'ont pas encore de groupe (candidats à l'ajout). */
    public function etudiantsSansGroupe(): array
    {
        return $this->pdo->query(
            "SELECT u.idUtilisateur AS id, s.numInscription AS matricule, u.nom, u.prenom
             FROM stagiaire s
             INNER JOIN utilisateur u ON u.idUtilisateur = s.idUtilisateur
             WHERE s.idGroupe IS NULL AND u.statut = 'actif'
             ORDER BY s.numInscription"
        )->fetchAll();
    }

    /**
     * Ajoute un étudiant et retourne un statut explicite :
     * ajoute, groupe_complet, groupe_introuvable ou etudiant_indisponible.
     */
    public function ajouterAvecResultat(int $idEtudiant, int $idGroupe): string
    {
        if ($idEtudiant <= 0 || $idGroupe <= 0) {
            return 'etudiant_indisponible';
        }

        $this->pdo->beginTransaction();

        try {
            // Le verrou du groupe sérialise les ajouts au même groupe.
            $stmt = $this->pdo->prepare(
                'SELECT capacite FROM groupe WHERE idGroupe = :groupe FOR UPDATE'
            );
            $stmt->execute([':groupe' => $idGroupe]);
            $capacite = $stmt->fetchColumn();

            if ($capacite === false) {
                $this->pdo->commit();
                return 'groupe_introuvable';
            }

            $effectif = $this->compterEtudiantsDuGroupe($idGroupe);
            if ($effectif >= (int) $capacite) {
                $this->pdo->commit();
                return 'groupe_complet';
            }

            $stmt = $this->pdo->prepare(
                "UPDATE stagiaire s
                 INNER JOIN utilisateur u ON u.idUtilisateur = s.idUtilisateur
                 SET s.idGroupe = :groupe
                 WHERE s.idUtilisateur = :id
                   AND s.idGroupe IS NULL
                   AND u.statut = 'actif'"
            );
            $stmt->execute([':groupe' => $idGroupe, ':id' => $idEtudiant]);
            $ajoute = $stmt->rowCount() > 0;

            $this->pdo->commit();

            return $ajoute ? 'ajoute' : 'etudiant_indisponible';
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Compatibilité avec l'ancienne méthode : true uniquement si l'ajout réussit. */
    public function ajouter(int $idEtudiant, int $idGroupe): bool
    {
        return $this->ajouterAvecResultat($idEtudiant, $idGroupe) === 'ajoute';
    }

    /** Retire un étudiant du groupe (il reste dans la base, sans groupe). */
    public function retirer(int $idEtudiant, int $idGroupe): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE stagiaire SET idGroupe = NULL
             WHERE idUtilisateur = :id AND idGroupe = :groupe'
        );
        $stmt->execute([':id' => $idEtudiant, ':groupe' => $idGroupe]);

        return $stmt->rowCount() > 0;
    }
}
