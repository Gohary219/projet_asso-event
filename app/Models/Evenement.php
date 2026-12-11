<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Evenement extends Model
{
    /** R1 : événements publiés à venir, avec les places restantes */
    public function aVenir(): array
    {
        $requete = $this->bdd->prepare(
            "SELECT e.id_evenement, e.titre, e.date_debut,
                    l.nom_lieu AS lieu, c.nom_categorie AS categorie, e.prix,
                    e.nb_places - COUNT(i.id_utilisateur) AS places_restantes
             FROM evenement AS e
             JOIN lieu      AS l ON l.id_lieu      = e.id_lieu
             JOIN categorie AS c ON c.id_categorie = e.id_categorie
             LEFT JOIN s_inscrire AS i
                    ON i.id_evenement = e.id_evenement
                   AND i.statut_inscription = :statut_inscription
             WHERE e.statut = :statut
               AND e.date_debut > NOW()
             GROUP BY e.id_evenement, e.titre, e.date_debut, l.nom_lieu, c.nom_categorie, e.prix, e.nb_places
             ORDER BY e.date_debut ASC"
        );
        $requete->execute(['statut_inscription' => 'confirmee', 'statut' => 'publie']);
        return $requete->fetchAll();
    }

    /** R2 : détail d'un événement (null si inexistant ou brouillon, RG17) */
    public function trouver(int $idEvenement): ?array
    {
        $requete = $this->bdd->prepare(
            "SELECT e.id_evenement, e.titre, e.description, e.date_debut, e.date_fin,
                    e.prix, e.nb_places, e.reserve_majeurs, e.statut,
                    c.nom_categorie AS categorie,
                    l.nom_lieu AS lieu, l.adresse, l.ville,
                    u.prenom AS organisateur_prenom, u.nom AS organisateur_nom,
                    u.email  AS organisateur_email
             FROM evenement AS e
             JOIN categorie   AS c ON c.id_categorie   = e.id_categorie
             JOIN lieu        AS l ON l.id_lieu        = e.id_lieu
             JOIN utilisateur AS u ON u.id_utilisateur = e.id_utilisateur
             WHERE e.id_evenement = :id
               AND e.statut <> :brouillon"
        );
        $requete->execute(['id' => $idEvenement, 'brouillon' => 'brouillon']);
        $evenement = $requete->fetch();

        return $evenement === false ? null : $evenement;
    }

    /** R3 : événements publiés à venir qui sont complets */
    public function complets(): array
    {
        $requete = $this->bdd->prepare(
            "SELECT e.id_evenement, e.titre, e.date_debut, e.nb_places,
                    COUNT(i.id_utilisateur) AS nb_confirmees
             FROM evenement AS e
             JOIN s_inscrire AS i
               ON i.id_evenement = e.id_evenement
              AND i.statut_inscription = :statut_inscription
             WHERE e.statut = :statut
               AND e.date_debut > NOW()
             GROUP BY e.id_evenement, e.titre, e.date_debut, e.nb_places
             HAVING COUNT(i.id_utilisateur) >= e.nb_places
             ORDER BY e.date_debut ASC"
        );
        $requete->execute(['statut_inscription' => 'confirmee', 'statut' => 'publie']);
        return $requete->fetchAll();
    }
}
