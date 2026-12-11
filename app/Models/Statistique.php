<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Statistique extends Model
{
    /** R7 : recette des événements passés (prix × confirmés) */
    public function recettes(): array
    {
        $requete = $this->bdd->prepare(
            "SELECT e.id_evenement, e.titre, e.date_debut, e.prix,
                    COUNT(i.id_utilisateur)          AS nb_confirmees,
                    e.prix * COUNT(i.id_utilisateur) AS recette
             FROM evenement AS e
             LEFT JOIN s_inscrire AS i
                    ON i.id_evenement = e.id_evenement
                   AND i.statut_inscription = :confirmee
             WHERE e.statut = :publie
               AND e.date_fin < NOW()
             GROUP BY e.id_evenement, e.titre, e.date_debut, e.prix
             ORDER BY recette DESC"
        );
        $requete->execute(['confirmee' => 'confirmee', 'publie' => 'publie']);
        return $requete->fetchAll();
    }

    /** R8 : taux de remplissage par catégorie */
    public function tauxRemplissage(): array
    {
        $requete = $this->bdd->prepare(
            "SELECT c.nom_categorie AS categorie,
                    SUM(t.nb_confirmees) AS inscriptions_confirmees,
                    SUM(t.nb_places)     AS places_proposees,
                    ROUND(100 * SUM(t.nb_confirmees) / SUM(t.nb_places), 1) AS taux_remplissage
             FROM (
                 SELECT e.id_evenement, e.id_categorie, e.nb_places,
                        COUNT(i.id_utilisateur) AS nb_confirmees
                 FROM evenement AS e
                 LEFT JOIN s_inscrire AS i
                        ON i.id_evenement = e.id_evenement
                       AND i.statut_inscription = :confirmee
                 WHERE e.statut = :publie
                 GROUP BY e.id_evenement, e.id_categorie, e.nb_places
             ) AS t
             JOIN categorie AS c ON c.id_categorie = t.id_categorie
             GROUP BY c.id_categorie, c.nom_categorie
             ORDER BY taux_remplissage DESC"
        );
        $requete->execute(['confirmee' => 'confirmee', 'publie' => 'publie']);
        return $requete->fetchAll();
    }

    /** R9 : mineurs inscrits à un événement réservé aux majeurs (RG32) */
    public function mineursAuxEvenementsMajeurs(): array
    {
        $requete = $this->bdd->prepare(
            "SELECT u.id_utilisateur, u.nom, u.prenom, u.date_naissance,
                    e.id_evenement, e.titre, e.date_debut,
                    TIMESTAMPDIFF(YEAR, u.date_naissance, e.date_debut) AS age_le_jour_j,
                    i.statut_inscription
             FROM s_inscrire AS i
             JOIN utilisateur AS u ON u.id_utilisateur = i.id_utilisateur
             JOIN evenement   AS e ON e.id_evenement   = i.id_evenement
             WHERE e.reserve_majeurs = TRUE
               AND i.statut_inscription <> :annulee
               AND TIMESTAMPDIFF(YEAR, u.date_naissance, e.date_debut) < 18"
        );
        $requete->execute(['annulee' => 'annulee']);
        return $requete->fetchAll();
    }
}
