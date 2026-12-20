<?php
declare(strict_types=1);

/**
 * Menu latéral selon le rôle.
 * Les rubriques fonctionnelles sont accessibles directement.
 */
function menu_pour_role(string $role): array
{
    $roleNormalise = strtolower(trim($role));
    if (in_array($roleNormalise, ['etudiant', 'étudiant'], true)) {
        $roleNormalise = 'stagiaire';
    }

    switch ($roleNormalise) {
        case 'administrateur':
            return [
                ['cle' => 'accueil',      'libelle' => 'Tableau de bord', 'page' => 'accueil.php'],
                ['cle' => 'statistiques', 'libelle' => 'Statistiques',    'page' => 'statistiques/statistiques.php', 'description' => 'Vue globale et taux de présence'], // AJOUT
                ['cle' => 'etudiants',    'libelle' => 'Étudiants',       'page' => 'etudiants/liste.php', 'description' => 'Gérer les étudiants'],
                ['cle' => 'formateurs',   'libelle' => 'Formateurs',      'page' => 'formateurs/liste.php', 'description' => 'Gérer les formateurs'],
                ['cle' => 'groupes',      'libelle' => 'Groupes',         'page' => 'groupes/liste.php', 'description' => 'Gérer les groupes'],
                ['cle' => 'modules',      'libelle' => 'Modules',         'page' => 'modules/liste.php', 'description' => 'Gérer les modules'],
                ['cle' => 'seances',      'libelle' => 'Séances',         'page' => 'seances/listes.php', 'description' => 'Gérer les séances'],
                ['cle' => 'presences',    'libelle' => 'Présences',       'page' => 'precence/enregistrer_presences.php', 'description' => 'Gérer les présences'],
                ['cle' => 'resultats',    'libelle' => 'Résultats',       'page' => 'evaluation/resultats.php', 'description' => 'Consulter les résultats'],
            ];

        case 'formateur':
            return [
                ['cle' => 'mes_groupes',  'libelle' => 'Mes groupes et modules', 'page' => 'formateur/mes_groupes.php'],
                ['cle' => 'seances',      'libelle' => 'Séances',                'page' => 'seances/listes.php'],
                ['cle' => 'presences',    'libelle' => 'Présences',              'page' => 'precence/enregistrer_presences.php'],
                ['cle' => 'evaluations',  'libelle' => 'Évaluations',            'page' => 'evaluation/creer_evaluation.php'],
                ['cle' => 'statistiques', 'libelle' => 'Indicateurs évaluations', 'page' => 'statistiques/statistiques.php', 'description' => 'Suivre les performances'], // AJOUT
                ['cle' => 'resultats',    'libelle' => 'Résultats',       'page' => 'evaluation/resultats.php', 'description' => 'Consulter les résultats'],
                ];

        case 'stagiaire':
            return [
                ['cle' => 'informations', 'libelle' => 'Mes informations', 'page' => 'a_venir.php?r=informations'],
                ['cle' => 'presences',    'libelle' => 'Mes présences',    'page' => 'precence/mes_presences.php'],
                ['cle' => 'resultats',    'libelle' => 'Mes résultats',    'page' => 'a_venir.php?r=resultats'],
            ];

        default:
            return [];
    }
}
