<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/StagiaireRepository.php';

final class StagiaireRepositoryTest extends TestCase
{
    private PDO $pdo;
    private StagiaireRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = new PDO('sqlite::memory:');

        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->pdo->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );

        $this->pdo->exec('PRAGMA foreign_keys = ON');

        $this->pdo->exec("
            CREATE TABLE role (
                idRole INTEGER PRIMARY KEY AUTOINCREMENT,
                libelle TEXT NOT NULL UNIQUE
            )
        ");

        $this->pdo->exec("
            CREATE TABLE utilisateur (
                idUtilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                telephone TEXT,
                motDePasse TEXT NOT NULL,
                statut TEXT NOT NULL,
                idRole INTEGER NOT NULL,
                FOREIGN KEY (idRole) REFERENCES role(idRole)
            )
        ");

        $this->pdo->exec("
            CREATE TABLE groupe (
                idGroupe INTEGER PRIMARY KEY AUTOINCREMENT,
                codeGroupe TEXT NOT NULL UNIQUE
            )
        ");

        $this->pdo->exec("
            CREATE TABLE stagiaire (
                idUtilisateur INTEGER PRIMARY KEY,
                numInscription TEXT NOT NULL UNIQUE,
                dateNaissance TEXT,
                idGroupe INTEGER NULL,
                FOREIGN KEY (idUtilisateur)
                    REFERENCES utilisateur(idUtilisateur),
                FOREIGN KEY (idGroupe)
                    REFERENCES groupe(idGroupe)
            )
        ");

        $this->pdo->exec("
            INSERT INTO role (libelle)
            VALUES ('stagiaire')
        ");

        $this->repository = new StagiaireRepository($this->pdo);
    }

    private function donneesEtudiant(): array
    {
        return [
            'nom' => 'TEST',
            'prenom' => 'MOHAMED',
            'email' => 'mohamed.test@example.com',
            'telephone' => '0600000000',
            'statut' => 'actif',
            'matricule' => 'TEST-0001',
            'date_naissance' => '2000-01-15'
        ];
    }

    public function testCreerEtudiant(): void
    {
        $donnees = $this->donneesEtudiant();

        $id = $this->repository->creer($donnees);

        self::assertGreaterThan(0, $id);

        $etudiant = $this->repository->trouver($id);

        self::assertNotNull($etudiant);
        self::assertSame($donnees['email'], $etudiant['email']);
        self::assertSame($donnees['matricule'], $etudiant['matricule']);
    }

    public function testRechercherEtudiantParPrenom(): void
    {
        $donnees = $this->donneesEtudiant();

        $this->repository->creer($donnees);

        $resultats = $this->repository->rechercher(
            'MOHAMED',
            'tous',
            10,
            0
        );

        self::assertCount(1, $resultats);
        self::assertSame(
            $donnees['email'],
            $resultats[0]['email']
        );
    }
}