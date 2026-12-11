<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDOException;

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

    /** R5 : inscrits d'un événement (confirmés, liste d'attente, annulés) */
    public function inscritsA(int $idEvenement): array
    {
        $requete = $this->bdd->prepare(
            "SELECT u.nom, u.prenom, u.email, i.statut_inscription, i.date_inscription
             FROM s_inscrire AS i
             JOIN utilisateur AS u ON u.id_utilisateur = i.id_utilisateur
             WHERE i.id_evenement = :id_evenement
             ORDER BY FIELD(i.statut_inscription, 'confirmee', 'liste_attente', 'annulee'),
                      i.date_inscription ASC"
        );
        $requete->execute(['id_evenement' => $idEvenement]);
        return $requete->fetchAll();
    }

    /** R6 : personne en tête de la liste d'attente */
    public function teteListeAttente(int $idEvenement): ?array
    {
        $requete = $this->bdd->prepare(
            "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, i.date_inscription
             FROM s_inscrire AS i
             JOIN utilisateur AS u ON u.id_utilisateur = i.id_utilisateur
             WHERE i.id_evenement = :id_evenement
               AND i.statut_inscription = :liste_attente
             ORDER BY i.date_inscription ASC
             LIMIT 1"
        );
        $requete->execute(['id_evenement' => $idEvenement, 'liste_attente' => 'liste_attente']);
        $personne = $requete->fetch();

        return $personne === false ? null : $personne;
    }

    /**
     * R10 : inscription, « confirmee » s'il reste des places, sinon « liste_attente » (RG27).
     * Retourne le statut obtenu, ou null si l'inscription est refusée.
     */
    public function inscrire(int $idUtilisateur, int $idEvenement): ?string
    {
        try {
            $this->bdd->beginTransaction();

            // Verrou sur l'événement : deux inscriptions simultanées ne peuvent
            // pas prendre la même dernière place
            $verrou = $this->bdd->prepare(
                'SELECT id_evenement, nb_places
                 FROM evenement
                 WHERE id_evenement = :id_evenement
                 FOR UPDATE'
            );
            $verrou->execute(['id_evenement' => $idEvenement]);

            // Insertion seulement si : publié, à venir, majeur si besoin (RG32), pas déjà inscrit (RG23)
            $insertion = $this->bdd->prepare(
                "INSERT INTO s_inscrire (id_utilisateur, id_evenement, date_inscription, statut_inscription)
                 SELECT u.id_utilisateur, e.id_evenement, NOW(),
                        CASE
                            WHEN (SELECT COUNT(*)
                                  FROM s_inscrire AS i
                                  WHERE i.id_evenement = e.id_evenement
                                    AND i.statut_inscription = 'confirmee') < e.nb_places
                            THEN 'confirmee'
                            ELSE 'liste_attente'
                        END
                 FROM evenement AS e
                 CROSS JOIN utilisateur AS u
                 WHERE e.id_evenement = :id_evenement
                   AND u.id_utilisateur = :id_utilisateur
                   AND e.statut = 'publie'
                   AND e.date_debut > NOW()
                   AND (e.reserve_majeurs = FALSE
                        OR TIMESTAMPDIFF(YEAR, u.date_naissance, e.date_debut) >= 18)
                   AND NOT EXISTS (SELECT 1
                                   FROM s_inscrire AS d
                                   WHERE d.id_utilisateur = u.id_utilisateur
                                     AND d.id_evenement   = e.id_evenement)"
            );
            $insertion->execute(['id_evenement' => $idEvenement, 'id_utilisateur' => $idUtilisateur]);
            $inscrit = $insertion->rowCount() === 1;

            $this->bdd->commit();
        } catch (PDOException $erreur) {
            if ($this->bdd->inTransaction()) {
                $this->bdd->rollBack();
            }
            // 23000 : double inscription bloquée par la clé primaire
            if ($erreur->getCode() === '23000') {
                return null;
            }
            throw $erreur;
        }

        if (!$inscrit) {
            return null;
        }

        $statut = $this->bdd->prepare(
            'SELECT statut_inscription
             FROM s_inscrire
             WHERE id_utilisateur = :id_utilisateur AND id_evenement = :id_evenement'
        );
        $statut->execute(['id_utilisateur' => $idUtilisateur, 'id_evenement' => $idEvenement]);

        return (string) $statut->fetchColumn();
    }
}
