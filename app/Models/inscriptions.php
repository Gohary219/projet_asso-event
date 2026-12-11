<?php
// Modèle : requêtes SQL des inscriptions
// Code d'Ethan Rousseau-Filippini, complété par Enayatullah Gohary

// Inscrit une personne et renvoie son statut (confirmee ou liste_attente)
function inscrire_utilisateur(PDO $pdo, int $idUtilisateur, int $idEvenement): string
{
    try {
        $pdo->beginTransaction();

        $requete = $pdo->prepare("
            SELECT nb_places, statut, date_debut, reserve_majeurs
            FROM evenement WHERE id_evenement = ? FOR UPDATE
        ");
        $requete->execute([$idEvenement]);
        $evenement = $requete->fetch();

        // Si l'évènement n'est pas publique :
        if ($evenement === false || $evenement["statut"] !== "publie") {
            throw new RuntimeException("Cet évènement n'est pas ouvert aux inscriptions.");
        }

        // Si l'évènement a déjà commencé :
        $debut = new DateTime($evenement["date_debut"]);
        if ($debut <= new DateTime()) {
            throw new RuntimeException("Cet évènement a déjà commencé.");
        }

        // Si mineur à la date de l'évnènement :
        if ($evenement["reserve_majeurs"]) {
            $requete = $pdo->prepare("SELECT date_naissance FROM utilisateur WHERE id_utilisateur = ?");
            $requete->execute([$idUtilisateur]);
            $naissance = $requete->fetchColumn();

            if ($naissance === false || (new DateTime($naissance))->diff($debut)->y < 18) {
                throw new RuntimeException("Cet évènement est réservé aux personnes majeures.");
            }
        }

        // Si déjà inscrit (hors annulation) :
        $requete = $pdo->prepare("SELECT statut_inscription AS statut FROM s_inscrire WHERE id_utilisateur = ? AND id_evenement = ?");
        $requete->execute([$idUtilisateur, $idEvenement]);
        $existante = $requete->fetch();

        if ($existante !== false && $existante["statut"] !== "annulee") {
            throw new RuntimeException("Vous êtes déjà inscrit à cet évènement.");
        }

        // Ajouté : règle RG23, pas de réinscription après une annulation
        if ($existante !== false) {
            throw new RuntimeException("Vous avez annulé cette inscription : elle ne peut pas être refaite.");
        }

        // Si il reste des places : confirmee, sinon : attente
        $requete = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
        $requete->execute([$idEvenement]);
        $statut = ((int) $requete->fetchColumn() < $evenement["nb_places"]) ? "confirmee" : "liste_attente";

            $requete = $pdo->prepare("
                INSERT INTO s_inscrire (id_utilisateur, id_evenement, date_inscription, statut_inscription)
                VALUES (?, ?, NOW(), ?)
            ");
            $requete->execute([$idUtilisateur, $idEvenement, $statut]);

        $pdo->commit();
        return $statut;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Annule l'inscription, puis donne la place au premier de la liste d'attente
function annuler_inscription(PDO $pdo, int $idUtilisateur, int $idEvenement): void
{
    $pdo->beginTransaction();

    $requete = $pdo->prepare("SELECT date_debut FROM evenement WHERE id_evenement = ? FOR UPDATE");
    $requete->execute([$idEvenement]);
    $dateDebut = $requete->fetchColumn();

    // Impossible d'annuler si évènement déjà commencé :
    if ($dateDebut === false || new DateTime($dateDebut) <= new DateTime()) {
        $pdo->rollBack();
        throw new RuntimeException("Impossible d'annuler : l'évènement a déjà commencé.");
    }

    $requete = $pdo->prepare("
        SELECT statut_inscription AS statut FROM s_inscrire
        WHERE id_utilisateur = ? AND id_evenement = ? AND statut_inscription <> 'annulee'
    ");
    $requete->execute([$idUtilisateur, $idEvenement]);
    $inscription = $requete->fetch();

    if ($inscription === false) {
        $pdo->rollBack();
        throw new RuntimeException("Inscription introuvable.");
    }

    $requete = $pdo->prepare("UPDATE s_inscrire SET statut_inscription = 'annulee' WHERE id_utilisateur = ? AND id_evenement = ?");
    $requete->execute([$idUtilisateur, $idEvenement]);

    // La place libérée va au premier de la liste d'attente (règle RG36, requête 11)
    if ($inscription["statut"] === "confirmee") {
        $requete = $pdo->prepare("
            SELECT id_utilisateur FROM s_inscrire
            WHERE id_evenement = ? AND statut_inscription = 'liste_attente'
            ORDER BY date_inscription ASC, id_utilisateur ASC
            LIMIT 1
        ");
        $requete->execute([$idEvenement]);
        $suivant = $requete->fetchColumn();

        if ($suivant !== false) {
            $requete = $pdo->prepare("
                UPDATE s_inscrire SET statut_inscription = 'confirmee'
                WHERE id_utilisateur = ? AND id_evenement = ?
            ");
            $requete->execute([$suivant, $idEvenement]);
        }
    }

    $pdo->commit();
}

// Les inscriptions d'une personne, avec sa position en liste d'attente
function mes_inscriptions(PDO $pdo, int $idUtilisateur): array
{
    $requete = $pdo->prepare("
        SELECT i.id_evenement, i.statut_inscription AS statut, i.date_inscription,
               e.titre, e.date_debut, l.nom_lieu, l.ville,
               (SELECT COUNT(*) FROM s_inscrire a
                WHERE a.id_evenement = i.id_evenement AND a.statut_inscription = 'liste_attente'
                  AND (a.date_inscription < i.date_inscription
                       OR (a.date_inscription = i.date_inscription AND a.id_utilisateur <= i.id_utilisateur))
               ) AS position
        FROM s_inscrire AS i
        INNER JOIN evenement AS e ON e.id_evenement = i.id_evenement
        INNER JOIN lieu AS l ON l.id_lieu = e.id_lieu
        WHERE i.id_utilisateur = ?
        ORDER BY e.date_debut DESC
    ");
    $requete->execute([$idUtilisateur]);
    return $requete->fetchAll();
}
