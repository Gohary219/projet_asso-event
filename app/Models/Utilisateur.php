<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Utilisateur extends Model
{
    /** Compte correspondant à l'email (RG2), avec le hash du mot de passe */
    public function trouverParEmail(string $email): ?array
    {
        $requete = $this->bdd->prepare(
            'SELECT id_utilisateur, nom, prenom, email, mot_de_passe, role
             FROM utilisateur
             WHERE email = :email'
        );
        $requete->execute(['email' => $email]);
        $compte = $requete->fetch();

        return $compte === false ? null : $compte;
    }

    /** Crée un compte membre (rôle et date de création par défaut, RG5 et RG6) */
    public function creer(string $nom, string $prenom, string $email, string $motDePasse, string $dateNaissance): int
    {
        $requete = $this->bdd->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, date_naissance)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :date_naissance)'
        );
        $requete->execute([
            'nom'            => $nom,
            'prenom'         => $prenom,
            'email'          => $email,
            'mot_de_passe'   => password_hash($motDePasse, PASSWORD_BCRYPT), // RG3
            'date_naissance' => $dateNaissance,
        ]);

        return (int) $this->bdd->lastInsertId();
    }
}
