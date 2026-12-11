<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\ClaudeClient;

// Assistant conversationnel : donne à Claude les événements de la base,
// puis lui transmet la conversation
final class AssistantIA
{
    private array $evenements;

    public function __construct(private ?array $utilisateur, private ClaudeClient $claude = new ClaudeClient())
    {
        $this->evenements = (new Evenement())->aVenir(); // R1
    }

    /** Même format de réponse que Assistant::repondre() */
    public function repondre(array $conversation): array
    {
        $texte = $this->claude->demander($this->consignes(), $conversation);

        return [
            'texte'       => str_replace(['**', '`'], '', $texte),
            'liens'       => $this->liens($texte),
            'suggestions' => [],
        ];
    }

    private function consignes(): string
    {
        return <<<TEXTE
            Tu es l'assistant du site Asso'Event, la billetterie d'une association étudiante. Tu es une IA, et tu le dis si on te le demande.

            Ta façon de parler :
            - Tu discutes naturellement, avec chaleur et simplicité, comme dans une vraie conversation. Tu vouvoies, sauf si la personne te tutoie.
            - Tu réponds à toutes les questions, même sans rapport avec le site : culture générale, cours, conseils, cuisine, blagues. Dans ce cas tu réponds vraiment à la question, sans dire qu'elle est hors sujet et sans ramener la discussion aux événements.
            - Tu réponds dans la langue de la personne.
            - Tu écris dans une petite fenêtre : quelques phrases suffisent, sauf si on te demande plus de détails. Texte simple, sans Markdown ni titres ; pour une liste, commence les lignes par « • ».

            Sur l'association :
            - Pour les événements, utilise uniquement les données ci-dessous. Si une information n'y est pas, dis-le au lieu de l'inventer.
            - Cite les événements par leur titre exact : le site ajoute le lien tout seul.
            - Tu ne peux pas inscrire quelqu'un toi-même, ni modifier un compte.
            - Tu n'as pas accès à Internet : dis-le pour l'actualité ou la météo.

            Fonctionnement du site :
            - S'inscrire : se connecter ou créer un compte, ouvrir un événement dans l'agenda, cliquer sur « Je m'inscris ».
            - Créer un compte : prénom, nom, email, date de naissance et mot de passe d'au moins 8 caractères.
            - Événement complet : l'inscription est placée en liste d'attente, dans l'ordre d'arrivée.
            - Événement réservé aux majeurs : il faut avoir 18 ans à la date de l'événement.
            - Annuler : page « Mes inscriptions », bouton « Annuler ». On ne peut pas se réinscrire ensuite au même événement.
            - Ses inscriptions : page « Mes inscriptions ».

            Nous sommes le {$this->aujourdhui()}.

            Événements à venir :
            {$this->listeEvenements()}

            La personne : {$this->personne()}
            TEXTE;
    }

    private function aujourdhui(): string
    {
        return format_date(date('Y-m-d H:i:s'));
    }

    private function listeEvenements(): string
    {
        if ($this->evenements === []) {
            return 'aucun pour le moment.';
        }
        $modele = new Evenement();
        $lignes = [];
        foreach ($this->evenements as $ev) {
            $detail = $modele->trouver((int) $ev['id_evenement']); // R2
            $places = max(0, (int) $ev['places_restantes']);
            $lignes[] = '- ' . $ev['titre'] . ' (' . $ev['categorie'] . ') : ' . format_date($ev['date_debut'])
                . ', ' . $detail['lieu'] . ', ' . $detail['adresse'] . ', ' . $detail['ville']
                . '. Prix : ' . format_prix($ev['prix'])
                . '. ' . ($places > 0 ? $places . ' places restantes' : 'COMPLET, liste d\'attente')
                . ($detail['reserve_majeurs'] ? '. Réservé aux majeurs' : '')
                . '. ' . $detail['description'];
        }
        return implode("\n", $lignes);
    }

    // Ni nom ni email : seulement ce qui sert à répondre
    private function personne(): string
    {
        if ($this->utilisateur === null) {
            return 'visiteur non connecté.';
        }
        $inscriptions = (new Inscription())->duUtilisateur((int) $this->utilisateur['id']); // R4
        if ($inscriptions === []) {
            return 'connectée, aucune inscription à venir.';
        }
        return 'connectée, inscrite à : ' . implode(', ', array_map(
            fn(array $i) => $i['titre'] . ' (' . libelle_statut($i['statut_inscription']) . ')',
            $inscriptions
        )) . '.';
    }

    /** Un lien par événement cité dans la réponse (3 au maximum) */
    private function liens(string $texte): array
    {
        $texte = str_replace('’', "'", $texte);
        $liens = [];
        foreach ($this->evenements as $ev) {
            if (mb_stripos($texte, $ev['titre']) !== false) {
                $liens[] = ['texte' => $ev['titre'], 'url' => url('/evenement/' . $ev['id_evenement'])];
            }
        }
        return array_slice($liens, 0, 3);
    }
}
