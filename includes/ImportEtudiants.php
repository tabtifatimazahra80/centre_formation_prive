<?php
declare(strict_types=1);

require_once __DIR__ . '/StagiaireForm.php';

/** Import des étudiants depuis un fichier CSV. */
final class ImportEtudiants
{
    private const COLONNES_OBLIGATOIRES = ['matricule', 'nom', 'prenom', 'email'];
    private const MAX_LIGNES = 1000;

    /**
     * Lit et importe un CSV. Chaque ligne est traitée séparément : une ligne
     * invalide n'empêche pas les autres lignes correctes d'être importées.
     *
     * @return array{importes:int, erreurs:array<int,string>}
     */
    public function importer(string $chemin, StagiaireRepository $depot): array
    {
        $fichier = fopen($chemin, 'rb');
        if ($fichier === false) {
            throw new RuntimeException('Impossible de lire le fichier CSV.');
        }

        try {
            $premiereLigne = fgets($fichier);
            if ($premiereLigne === false) {
                throw new RuntimeException('Le fichier CSV est vide.');
            }
            rewind($fichier);

            $separateur = $this->detecterSeparateur($premiereLigne);
            $entetes = fgetcsv($fichier, 0, $separateur, '"', '');
            if ($entetes === false) {
                throw new RuntimeException('La ligne des colonnes est absente.');
            }

            $entetes = array_map([$this, 'normaliserEntete'], $entetes);
            foreach (self::COLONNES_OBLIGATOIRES as $colonne) {
                if (!in_array($colonne, $entetes, true)) {
                    throw new RuntimeException(
                        'Colonne obligatoire absente : ' . $colonne . '. Téléchargez le modèle CSV.'
                    );
                }
            }

            $index = array_flip($entetes);
            $importes = 0;
            $erreurs = [];
            $numeroLigne = 1;

            while (($ligne = fgetcsv($fichier, 0, $separateur, '"', '')) !== false) {
                $numeroLigne++;

                if ($ligne === [null] || (count($ligne) === 1 && trim((string) $ligne[0]) === '')) {
                    continue;
                }

                if ($numeroLigne > self::MAX_LIGNES + 1) {
                    $erreurs[] = 'Le fichier dépasse la limite de ' . self::MAX_LIGNES . ' lignes de données.';
                    break;
                }

                $valeur = static function (string $colonne) use ($index, $ligne): string {
                    if (!isset($index[$colonne])) {
                        return '';
                    }
                    return trim((string) ($ligne[$index[$colonne]] ?? ''));
                };

                $dateNaissance = $this->normaliserDate($valeur('date_naissance'));
                if ($dateNaissance === null) {
                    $erreurs[] = 'Ligne ' . $numeroLigne . ' : date_naissance invalide (utilisez jj/mm/aaaa ou aaaa-mm-jj).';
                    continue;
                }

                $post = [
                    'matricule'      => $valeur('matricule'),
                    'nom'            => $valeur('nom'),
                    'prenom'         => $valeur('prenom'),
                    'email'          => $valeur('email'),
                    'telephone'      => $valeur('telephone'),
                    'date_naissance' => $dateNaissance,
                    'statut'         => $valeur('statut') !== '' ? strtolower($valeur('statut')) : 'actif',
                ];

                try {
                    $validation = StagiaireForm::valider($post, $depot);
                    if ($validation['erreurs'] !== []) {
                        $erreurs[] = 'Ligne ' . $numeroLigne . ' : ' . implode(' ', array_values($validation['erreurs']));
                        continue;
                    }

                    $depot->creer($validation['donnees']);
                    $importes++;
                } catch (Throwable $e) {
                    // Ne pas afficher les détails SQL internes à l'utilisateur.
                    $erreurs[] = 'Ligne ' . $numeroLigne . ' : impossible d’enregistrer cet étudiant (email ou matricule peut-être déjà utilisé).';
                }
            }

            return ['importes' => $importes, 'erreurs' => $erreurs];
        } finally {
            fclose($fichier);
        }
    }

    private function detecterSeparateur(string $ligne): string
    {
        $separateurs = [';' , ',', "\t"];
        $meilleur = ';';
        $maximum = 0;

        foreach ($separateurs as $separateur) {
            $nombre = count(str_getcsv($ligne, $separateur, '"', '\\'));
            if ($nombre > $maximum) {
                $maximum = $nombre;
                $meilleur = $separateur;
            }
        }

        return $meilleur;
    }

    private function normaliserEntete(string $entete): string
    {
        $entete = preg_replace('/^\xEF\xBB\xBF/', '', $entete) ?? $entete;
        $entete = strtolower(trim($entete));
        $entete = str_replace([' ', '-'], '_', $entete);

        return $entete;
    }

    /** Retourne une date au format jj/mm/aaaa, ou null si elle est invalide. */
    private function normaliserDate(string $date): ?string
    {
        if ($date === '') {
            return '';
        }

        $date = trim($date);
        $formats = ['!d/m/Y' => 'd/m/Y', '!Y-m-d' => 'Y-m-d'];
        foreach ($formats as $format => $controle) {
            $objet = DateTimeImmutable::createFromFormat($format, $date);
            if ($objet !== false && $objet->format($controle) === $date) {
                return $objet->format('d/m/Y');
            }
        }

        return null;
    }
}
