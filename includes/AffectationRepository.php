<?php
declare(strict_types=1);

/**
 * Affectation des étudiants aux groupes (colonne stagiaire.idGroupe).
 * Requêtes préparées.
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

    /** Ajoute un étudiant actif, sans groupe, au groupe. Retourne false si impossible. */
    public function ajouter(int $idEtudiant, int $idGroupe): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE stagiaire s
             INNER JOIN utilisateur u ON u.idUtilisateur = s.idUtilisateur
             SET s.idGroupe = :groupe
             WHERE s.idUtilisateur = :id AND s.idGroupe IS NULL AND u.statut = 'actif'"
        );
        $stmt->execute([':groupe' => $idGroupe, ':id' => $idEtudiant]);

        return $stmt->rowCount() > 0;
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
