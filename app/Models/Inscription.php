<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Inscription extends Model
{
    /** R4 : inscriptions à venir (non annulées) d'un utilisateur */
    public function duUtilisateur(int $idUtilisateur): array
    {
        $requete = $this->bdd->prepare(
            "SELECT e.id_evenement, e.titre, e.date_debut,
                    l.nom_lieu AS lieu, l.ville,
                    i.statut_inscription, i.date_inscription
             FROM s_inscrire AS i
             JOIN evenement AS e ON e.id_evenement = i.id_evenement
             JOIN lieu      AS l ON l.id_lieu      = e.id_lieu
             WHERE i.id_utilisateur = :id_utilisateur
               AND i.statut_inscription <> :annulee
               AND e.date_debut > NOW()
             ORDER BY e.date_debut ASC"
        );
        $requete->execute(['id_utilisateur' => $idUtilisateur, 'annulee' => 'annulee']);
        return $requete->fetchAll();
    }
}
