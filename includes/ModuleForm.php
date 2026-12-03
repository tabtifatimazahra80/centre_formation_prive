<?php
declare(strict_types=1);

require_once __DIR__ . '/ModuleRepository.php';

/** Validation et conversion des données du formulaire module. */
final class ModuleForm
{
    /** Valeurs d'un formulaire vide (création). */
    public static function valeursVides(): array
    {
        return [
            'code'           => '',
            'intitule'       => '',
            'description'    => '',
            'volume_horaire' => '',
        ];
    }

    /** Valeurs d'affichage à partir d'un module de la base (modification). */
    public static function valeursDepuisModule(array $module): array
    {
        return [
            'code'           => $module['code'],
            'intitule'       => $module['intitule'],
            'description'    => $module['description'] ?? '',
            'volume_horaire' => (string) $module['volume_horaire'],
        ];
    }

    /**
     * Valide les données postées.
     * Retourne ['valeurs' => à réafficher, 'donnees' => prêtes pour la base, 'erreurs' => par champ].
     * $idExclu : module en cours de modification (ignoré dans le contrôle d'unicité du code).
     */
    public static function valider(array $post, ModuleRepository $depot, ?int $idExclu = null): array
    {
        $valeurs = [
            'code'           => entree($post, 'code'),
            'intitule'       => entree($post, 'intitule'),
            'description'    => entree($post, 'description'),
            'volume_horaire' => entree($post, 'volume_horaire'),
        ];
        $erreurs = [];

        if ($valeurs['code'] === '') {
            $erreurs['code'] = 'Le code est obligatoire.';
        } elseif (mb_strlen($valeurs['code']) > 50) {
            $erreurs['code'] = 'Le code ne doit pas dépasser 50 caractères.';
        } elseif ($depot->codeExiste($valeurs['code'], $idExclu)) {
            $erreurs['code'] = 'Ce code est déjà utilisé.';
        }

        if ($valeurs['intitule'] === '') {
            $erreurs['intitule'] = "L'intitulé est obligatoire.";
        } elseif (mb_strlen($valeurs['intitule']) > 150) {
            $erreurs['intitule'] = "L'intitulé ne doit pas dépasser 150 caractères.";
        }

        if (mb_strlen($valeurs['description']) > 2000) {
            $erreurs['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }

        $volume = $valeurs['volume_horaire'];
        if ($volume === '') {
            $erreurs['volume_horaire'] = 'Le volume horaire est obligatoire.';
        } elseif (!ctype_digit($volume) || strlen($volume) > 5 || (int) $volume < 1) {
            $erreurs['volume_horaire'] = 'Le volume horaire doit être un nombre entier positif.';
        }

        $donnees = $valeurs;
        $donnees['description'] = $valeurs['description'] === '' ? null : $valeurs['description'];
        $donnees['volume_horaire'] = isset($erreurs['volume_horaire']) ? 0 : (int) $volume;

        return ['valeurs' => $valeurs, 'donnees' => $donnees, 'erreurs' => $erreurs];
    }
}
