<?php
declare(strict_types=1);

/** Accès à la base pour les modules (tables module et programmer). Requêtes préparées. */
final class ModuleRepository
{
    private const SELECT = 'SELECT m.idModule AS id, m.codeModule AS code, m.intitule, m.description,
                                   m.volumeHoraire AS volume_horaire, m.idFormateur AS id_formateur,
                                   u.nom AS formateur_nom, u.prenom AS formateur_prenom,
                                   (SELECT GROUP_CONCAT(g.codeGroupe ORDER BY g.codeGroupe SEPARATOR \', \')
                                    FROM programmer p
                                    INNER JOIN groupe g ON g.idGroupe = p.idGroupe
                                    WHERE p.idModule = m.idModule) AS groupes
                            FROM module m
                            LEFT JOIN utilisateur u ON u.idUtilisateur = m.idFormateur';

    public function __construct(private PDO $pdo)
    {
    }

    public function lister(int $limite, int $decalage): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' ORDER BY m.codeModule LIMIT :limite OFFSET :decalage');
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function compter(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM module')->fetchColumn();
    }

    public function trouver(int $id): ?array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE m.idModule = :id');
        $stmt->execute([':id' => $id]);
        $module = $stmt->fetch();

        return $module === false ? null : $module;
    }

    public function codeExiste(string $code, ?int $idExclu = null): bool
    {
        $sql = 'SELECT 1 FROM module WHERE codeModule = :code';
        $parametres = [':code' => $code];

        if ($idExclu !== null) {
            $sql .= ' AND idModule <> :id';
            $parametres[':id'] = $idExclu;
        }

        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($parametres);

        return $stmt->fetchColumn() !== false;
    }

    public function creer(array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO module (codeModule, intitule, description, volumeHoraire)
             VALUES (:code, :intitule, :description, :volume)'
        );
        $stmt->execute([
            ':code'        => $d['code'],
            ':intitule'    => $d['intitule'],
            ':description' => $d['description'],
            ':volume'      => $d['volume_horaire'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $d): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE module
             SET codeModule = :code, intitule = :intitule,
                 description = :description, volumeHoraire = :volume
             WHERE idModule = :id'
        );
        $stmt->execute([
            ':code'        => $d['code'],
            ':intitule'    => $d['intitule'],
            ':description' => $d['description'],
            ':volume'      => $d['volume_horaire'],
            ':id'          => $id,
        ]);
    }

    /** Formateurs actifs (pour choisir le formateur d'un module). */
    public function formateursActifs(): array
    {
        return $this->pdo->query(
            "SELECT u.idUtilisateur AS id, f.matricule, u.nom, u.prenom, f.specialite
             FROM formateur f
             INNER JOIN utilisateur u ON u.idUtilisateur = f.idUtilisateur
             WHERE u.statut = 'actif'
             ORDER BY u.nom, u.prenom"
        )->fetchAll();
    }

    public function formateurActifExiste(int $idFormateur): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM formateur f
             INNER JOIN utilisateur u ON u.idUtilisateur = f.idUtilisateur
             WHERE f.idUtilisateur = :id AND u.statut = 'actif' LIMIT 1"
        );
        $stmt->execute([':id' => $idFormateur]);

        return $stmt->fetchColumn() !== false;
    }

    public function associerFormateur(int $idModule, int $idFormateur): void
    {
        $stmt = $this->pdo->prepare('UPDATE module SET idFormateur = :formateur WHERE idModule = :module');
        $stmt->execute([':formateur' => $idFormateur, ':module' => $idModule]);
    }

    /** Groupes auxquels le module est déjà associé. */
    public function groupesDuModule(int $idModule): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT g.idGroupe AS id, g.codeGroupe AS code, g.nom, g.filiere, g.annee, g.statut
             FROM programmer p
             INNER JOIN groupe g ON g.idGroupe = p.idGroupe
             WHERE p.idModule = :module
             ORDER BY g.codeGroupe'
        );
        $stmt->execute([':module' => $idModule]);

        return $stmt->fetchAll();
    }

    /** Groupes actifs auxquels le module n'est pas encore associé. */
    public function groupesDisponibles(int $idModule): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT g.idGroupe AS id, g.codeGroupe AS code, g.nom
             FROM groupe g
             WHERE g.statut = 'actif'
               AND g.idGroupe NOT IN (SELECT p.idGroupe FROM programmer p WHERE p.idModule = :module)
             ORDER BY g.codeGroupe"
        );
        $stmt->execute([':module' => $idModule]);

        return $stmt->fetchAll();
    }

    /** Associe le module à un groupe actif (false si déjà associé ou groupe inconnu). */
    public function associerGroupe(int $idModule, int $idGroupe): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO programmer (idModule, idGroupe)
             SELECT :module, g.idGroupe
             FROM groupe g
             WHERE g.idGroupe = :groupe AND g.statut = 'actif'
               AND NOT EXISTS (
                   SELECT 1 FROM programmer p
                   WHERE p.idModule = :module2 AND p.idGroupe = g.idGroupe
               )"
        );
        $stmt->bindValue(':module', $idModule, PDO::PARAM_INT);
        $stmt->bindValue(':module2', $idModule, PDO::PARAM_INT);
        $stmt->bindValue(':groupe', $idGroupe, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
