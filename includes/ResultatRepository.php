<?php
declare(strict_types=1);

class ResultatRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function resultatsFormateur(int $idFormateur): array
    {
        if ($idFormateur <= 0) {
            return [];
        }

        $sql = "
            SELECT
                u.prenom,
                u.nom,
                st.numInscription AS matricule,
                m.intitule AS module,
                ev.intitule AS evaluation,
                s.dateSeance,
                n.valeur
            FROM note n
            INNER JOIN evaluation ev
                ON n.idEvaluation = ev.idSeance
            INNER JOIN seance s
                ON ev.idSeance = s.idSeance
            INNER JOIN module m
                ON s.idModule = m.idModule
            INNER JOIN stagiaire st
                ON n.idStagiaire = st.idUtilisateur
            INNER JOIN utilisateur u
                ON st.idUtilisateur = u.idUtilisateur
            WHERE s.idFormateur = :idFormateur
            ORDER BY s.dateSeance DESC, u.nom ASC, u.prenom ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':idFormateur' => $idFormateur]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function resultatsStagiaire(int $idStagiaire): array
    {
        if ($idStagiaire <= 0) {
            return [];
        }

        $sql = "
            SELECT
                m.intitule AS module,
                ev.intitule AS evaluation,
                s.dateSeance,
                n.valeur
            FROM note n
            INNER JOIN evaluation ev
                ON n.idEvaluation = ev.idSeance
            INNER JOIN seance s
                ON ev.idSeance = s.idSeance
            INNER JOIN module m
                ON s.idModule = m.idModule
            WHERE n.idStagiaire = :idStagiaire
            ORDER BY s.dateSeance DESC, ev.intitule ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':idStagiaire' => $idStagiaire]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}