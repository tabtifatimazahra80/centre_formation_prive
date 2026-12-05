<?php
declare(strict_types=1);

class SeanceRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo =$pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private function requeteSeances(string $where = ''): string
    {
        $condition = $where !== '' ? "WHERE $where" : '';

        return "
            SELECT
                s.idSeance,
                s.dateSeance,
                s.typeSeance,
                s.idGroupe,
                s.idModule,
                s.idFormateur,

                g.codeGroupe,
                g.nom AS nomGroupe,

                m.codeModule,
                m.intitule AS nomModule,

                u.nom AS nomFormateur,
                u.prenom AS prenomFormateur

            FROM seance s

            INNER JOIN groupe g
                ON s.idGroupe = g.idGroupe

            INNER JOIN module m
                ON s.idModule = m.idModule

            INNER JOIN formateur f
                ON s.idFormateur = f.idUtilisateur

            INNER JOIN utilisateur u
                ON f.idUtilisateur = u.idUtilisateur

            $condition
        ";
    }

    public function lister(?int $idGroupe = null, ?int $idModule = null): array
    {
        $conditions = [];$params = [];

        if ($idGroupe !== null && $idGroupe > 0) {$conditions[] = 's.idGroupe = :idGroupe';
            $params[':idGroupe'] =$idGroupe;
        }

        if ($idModule !== null && $idModule > 0) {$conditions[] = 's.idModule = :idModule';
            $params[':idModule'] =$idModule;
        }

        $whereSql =$conditions !== [] ? implode(' AND ', $conditions) : '';$sql = $this->requeteSeances($whereSql) . "
            ORDER BY s.dateSeance DESC, s.idSeance DESC
        ";

        if ($params === []) {$stmt = $this->pdo->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function parGroupe(int $idGroupe): array
    {
        if ($idGroupe <= 0) {
            return [];
        }
        return $this->lister($idGroupe, null);
    }

    public function parModule(int $idModule): array
    {
        if ($idModule <= 0) {
            return [];
        }
        return $this->lister(null,$idModule);
    }

    public function trouver(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql =$this->requeteSeances('s.idSeance = :id') . '
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' =>$id]);
        $seance =$stmt->fetch(PDO::FETCH_ASSOC);

        return $seance ?: null;
    }

    public function creer(array $donnees): bool
    {
        $sql = "
            INSERT INTO seance
            (
                dateSeance,
                typeSeance,
                idGroupe,
                idModule,
                idFormateur
            )
            VALUES
            (
                :dateSeance,
                :typeSeance,
                :idGroupe,
                :idModule,
                :idFormateur
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':dateSeance'  => $donnees['dateSeance'],
            ':typeSeance'  => $donnees['typeSeance'],
            ':idGroupe'    => $donnees['idGroupe'],
            ':idModule'    => $donnees['idModule'],
            ':idFormateur' => $donnees['idFormateur']
        ]);
    }

    public function modifier(int $id, array$donnees): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
            UPDATE seance
            SET
                dateSeance = :dateSeance,
                typeSeance = :typeSeance,
                idGroupe = :idGroupe,
                idModule = :idModule,
                idFormateur = :idFormateur

            WHERE idSeance = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':dateSeance'  => $donnees['dateSeance'],
            ':typeSeance'  => $donnees['typeSeance'],
            ':idGroupe'    => $donnees['idGroupe'],
            ':idModule'    => $donnees['idModule'],
            ':idFormateur' => $donnees['idFormateur'],
            ':id'          => $id
        ]);
    }

    public function supprimer(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
            DELETE FROM seance
            WHERE idSeance = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' =>$id]);
    }

    public function groupesActifs(): array
    {
        $sql = "
            SELECT
                idGroupe,
                codeGroupe,
                nom

            FROM groupe

            WHERE statut = 'actif'

            ORDER BY codeGroupe ASC
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function modulesDisponibles(): array
    {
        $sql = "
            SELECT
                idModule,
                codeModule,
                intitule

            FROM module

            ORDER BY codeModule ASC
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function formateursActifs(): array
    {
        $sql = "
            SELECT
                f.idUtilisateur,
                u.nom,
                u.prenom

            FROM formateur f

            INNER JOIN utilisateur u
                ON f.idUtilisateur = u.idUtilisateur

            WHERE u.statut = 'actif'

            ORDER BY u.nom ASC
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function etudiantsParSeance(int $idSeance): array
    {
        if ($idSeance <= 0) {
            return [];
        }

        $sql = "
            SELECT
                st.idUtilisateur AS idStagiaire,
                st.idUtilisateur,
                st.numInscription,
                st.idGroupe,
                u.nom,
                u.prenom,
                u.email,
                COALESCE(p.id, 0) AS idPresence,
                COALESCE(p.statut, 'present') AS statutPresence,
                COALESCE(p.remarque, '') AS remarque
            FROM seance s
            INNER JOIN stagiaire st
                ON st.idGroupe = s.idGroupe
            INNER JOIN utilisateur u
                ON u.idUtilisateur = st.idUtilisateur
            LEFT JOIN presences p
                ON p.seance_id = s.idSeance
                AND p.etudiant_id = st.idUtilisateur
            WHERE s.idSeance = :idSeance
              AND u.statut = 'actif'
            ORDER BY u.nom ASC, u.prenom ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':idSeance' =>$idSeance]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}