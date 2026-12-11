<?php

declare(strict_types=1);

namespace App\Models;

// Assistant du site : repère le sujet de la question par mots-clés,
// puis répond avec les données de la base (requêtes R1 à R4)
final class Assistant
{
    private const SUGGESTIONS = [
        'Quels sont les prochains événements ?',
        'Comment m\'inscrire ?',
        'C\'est quoi la liste d\'attente ?',
        'Quels événements sont gratuits ?',
    ];

    // Sujet => mots-clés (sans accents, en minuscules)
    private const SUJETS = [
        'bonjour'      => ['bonjour', 'salut', 'hello', 'coucou', 'bonsoir', 'hey'],
        'merci'        => ['merci', 'super', 'parfait', 'genial', 'top', 'au revoir', 'bye'],
        'mes_billets'  => ['mes inscriptions', 'mes billets', 'mon billet', 'suis-je inscrit', 'suis je inscrit', 'je suis inscrit', 'mes reservations'],
        'attente'      => ['attente', 'complet', 'plus de place', 'liste d', 'desiste'],
        'annuler'      => ['annuler', 'annulation', 'desinscri', 'rembourse', 'plus venir'],
        'majeur'       => ['majeur', 'mineur', 'age', '18 ans'],
        'compte'       => ['compte', 'creer', 'inscrire sur le site', 'mot de passe', 'connexion', 'connecter', 'email', 'mail'],
        'inscription'  => ['inscri', 'reserv', 'participer', 'billet', 'place', 'venir', 'comment'],
        'prix'         => ['prix', 'gratuit', 'payant', 'combien', 'cout', 'tarif', 'euro', 'payer'],
        'lieu'         => ['ou se', 'ou a lieu', 'adresse', 'lieu', 'acces', 'aller'],
        'contact'      => ['contact', 'organisateur', 'joindre', 'humain', 'responsable', 'question'],
        'prochains'    => ['prochain', 'agenda', 'evenement', 'programme', 'prevu', 'quoi faire', 'a venir', 'bientot', 'quand'],
    ];

    private const CATEGORIES = [
        'soiree' => 'Soirée', 'fete' => 'Soirée', 'sport' => 'Sport', 'tournoi' => 'Sport',
        'culture' => 'Culture', 'musee' => 'Culture', 'conference' => 'Conférence', 'sortie' => 'Sortie',
    ];

    // Mots trop courants pour reconnaître un événement par son titre
    private const MOTS_VIDES = ['soiree', 'tournoi', 'conference', 'sortie', 'visite', 'guidee', 'annee', 'avec', 'pour', 'dans'];

    private array $evenements;

    public function __construct(private ?array $utilisateur)
    {
        $this->evenements = (new Evenement())->aVenir(); // R1
    }

    /** Réponse : ['texte' => ..., 'liens' => [['texte', 'url']], 'suggestions' => [...]] */
    public function repondre(string $question): array
    {
        $q = self::normaliser($question);
        if ($q === '') {
            return $this->reponse('Posez-moi votre question, je vous réponds tout de suite.');
        }

        // 1. Un événement précis est cité ?
        $evenement = $this->evenementCite($q);
        if ($evenement !== null && !$this->parle($q, ['prochain', 'tous', 'liste'])) {
            return $this->detailEvenement($evenement, $q);
        }

        // 2. Une question d'âge (« j'ai 16 ans ») ?
        if (preg_match('/\b\d{1,2} ?ans\b/', $q) === 1) {
            return $this->majeurs();
        }

        // 3. Une catégorie (soirées, sport...) ?
        foreach (self::CATEGORIES as $mot => $categorie) {
            if (self::contient($q, $mot) && !$this->parle($q, ['attente', 'majeur', 'mineur', 'annul', 'inscri'])) {
                return $this->parCategorie($categorie);
            }
        }

        // 4. Sinon, le sujet qui a le plus de mots-clés dans la question
        $meilleur = null;
        $score = 0;
        foreach (self::SUJETS as $sujet => $mots) {
            $n = count(array_filter($mots, fn(string $mot) => self::contient($q, $mot)));
            if ($n > $score) {
                $meilleur = $sujet;
                $score = $n;
            }
        }

        return match ($meilleur) {
            'bonjour'     => $this->bonjour(),
            'merci'       => $this->reponse('Avec plaisir ! Bonne découverte de l\'agenda, et à bientôt à un événement.'),
            'mes_billets' => $this->mesBillets(),
            'attente'     => $this->listeAttente(),
            'annuler'     => $this->annulation(),
            'majeur'      => $this->majeurs(),
            'compte'      => $this->compte(),
            'inscription' => $this->inscription(),
            'prix'        => $this->prix(),
            'lieu'        => $this->lieux(),
            'contact'     => $this->contact(),
            'prochains'   => $this->prochains(),
            default       => $this->reponse(
                "Je n'ai pas bien compris votre question. Je peux vous renseigner sur les événements à venir, "
                . "les prix, l'inscription, la liste d'attente ou votre compte. Essayez par exemple :"
            ),
        };
    }

    // --- Réponses ---

    private function bonjour(): array
    {
        $prenom = $this->utilisateur['prenom'] ?? null;
        return $this->reponse(
            'Bonjour' . ($prenom ? ' ' . $prenom : '') . ' ! Je suis l\'assistant d\'' . NOM_SITE . '. '
            . 'Je peux vous présenter les prochains événements et vous expliquer comment vous inscrire. Que voulez-vous savoir ?'
        );
    }

    private function prochains(): array
    {
        if (count($this->evenements) === 0) {
            return $this->reponse('Aucun événement n\'est programmé pour le moment. Revenez bientôt, l\'agenda est mis à jour régulièrement.');
        }
        $liste = array_slice($this->evenements, 0, 3);
        $texte = 'Voici les prochains rendez-vous :';
        foreach ($liste as $ev) {
            $texte .= "\n• " . $ev['titre'] . ' : ' . format_date($ev['date_debut']) . ', ' . self::places($ev) . '.';
        }
        $reste = count($this->evenements) - count($liste);
        if ($reste > 0) {
            $texte .= "\n\nEt " . $reste . ' ' . pluriel($reste, 'autre') . ' dans l\'agenda.';
        }
        return $this->reponse($texte, $this->liensEvenements($liste), ['Comment m\'inscrire ?', 'Quels événements sont gratuits ?']);
    }

    private function parCategorie(string $categorie): array
    {
        $liste = array_values(array_filter($this->evenements, fn(array $ev) => $ev['categorie'] === $categorie));
        if (count($liste) === 0) {
            return $this->reponse(
                'Aucun événement « ' . $categorie . ' » n\'est prévu pour le moment. Voulez-vous voir les autres événements ?',
                [], ['Quels sont les prochains événements ?']
            );
        }
        $texte = count($liste) === 1 ? 'Un événement « ' . $categorie . ' » est prévu :' : 'Les événements « ' . $categorie . ' » à venir :';
        foreach ($liste as $ev) {
            $texte .= "\n• " . $ev['titre'] . ' : ' . format_date($ev['date_debut']) . ', ' . mb_strtolower(format_prix($ev['prix'])) . ', ' . self::places($ev) . '.';
        }
        return $this->reponse($texte, $this->liensEvenements($liste));
    }

    private function detailEvenement(array $ev, string $q): array
    {
        $detail = (new Evenement())->trouver((int) $ev['id_evenement']); // R2
        $places = (int) $ev['places_restantes'];

        $texte = $ev['titre']
            . "\nDate : " . format_date($ev['date_debut'])
            . "\nLieu : " . $detail['lieu'] . ', ' . $detail['adresse'] . ', ' . $detail['ville']
            . "\nPrix : " . format_prix($ev['prix'])
            . "\n" . ($places > 0
                ? 'Il reste ' . $places . ' ' . pluriel($places, 'place') . '.'
                : 'C\'est complet, mais vous pouvez rejoindre la liste d\'attente.');

        if ((bool) $detail['reserve_majeurs']) {
            $texte .= "\nAttention : cet événement est réservé aux personnes majeures.";
        }
        if ($this->parle($q, ['contact', 'organis', 'qui'])) {
            $texte .= "\nOrganisateur : " . $detail['organisateur_prenom'] . ' ' . $detail['organisateur_nom']
                . ' (' . $detail['organisateur_email'] . ').';
        }

        return $this->reponse($texte, [['Voir l\'événement', url('/evenement/' . $ev['id_evenement'])]], ['Comment m\'inscrire ?']);
    }

    private function inscription(): array
    {
        $texte = "C'est simple :\n1. Ouvrez l'événement qui vous intéresse dans l'agenda.\n"
            . "2. Cliquez sur « Je m'inscris ».\n"
            . "S'il reste des places, votre inscription est confirmée tout de suite. Sinon, vous êtes placé(e) sur liste d'attente.";

        if ($this->utilisateur === null) {
            $texte .= "\n\nIl faut d'abord un compte : la création ne prend qu'une minute.";
            return $this->reponse($texte, [['Créer un compte', url('/creer-compte')], ['Se connecter', url('/connexion')]]);
        }
        return $this->reponse($texte, [['Voir l\'agenda', url('/#agenda')]], ['Quels sont les prochains événements ?']);
    }

    private function listeAttente(): array
    {
        $texte = "Quand toutes les places sont prises, vous pouvez quand même vous inscrire : vous êtes alors placé(e) sur la liste d'attente. "
            . "Les places qui se libèrent sont attribuées dans l'ordre d'arrivée, et votre statut apparaît dans « Mes inscriptions ».";

        $complets = (new Evenement())->complets(); // R3
        if (count($complets) > 0) {
            $texte .= "\n\nComplet en ce moment : " . implode(', ', array_column($complets, 'titre')) . '.';
        }
        return $this->reponse($texte, [], ['Quels sont les prochains événements ?']);
    }

    private function annulation(): array
    {
        return $this->reponse(
            "L'annulation ne se fait pas encore en ligne. Prévenez l'organisateur de l'événement par email : "
            . "son adresse est indiquée sur la page de l'événement. Votre place sera alors proposée à la première personne en liste d'attente.",
            [], ['Qui contacter ?']
        );
    }

    private function majeurs(): array
    {
        $reserves = [];
        $modele = new Evenement();
        foreach ($this->evenements as $ev) {
            if ((bool) ($modele->trouver((int) $ev['id_evenement'])['reserve_majeurs'] ?? false)) {
                $reserves[] = $ev['titre'];
            }
        }
        $texte = "Certains événements sont réservés aux personnes majeures. L'âge est calculé à la date de l'événement, "
            . "à partir de la date de naissance indiquée dans votre compte : l'inscription est refusée aux moins de 18 ans.";
        if (count($reserves) > 0) {
            $texte .= "\n\nRéservés aux majeurs : " . implode(', ', $reserves) . '.';
        }
        return $this->reponse($texte);
    }

    private function compte(): array
    {
        if ($this->utilisateur !== null) {
            return $this->reponse(
                'Vous êtes connecté(e) en tant que ' . $this->utilisateur['prenom'] . ' ' . $this->utilisateur['nom']
                . '. Vos inscriptions se trouvent dans « Mes inscriptions ».',
                [['Mes inscriptions', url('/mes-inscriptions')]]
            );
        }
        return $this->reponse(
            "Pour créer un compte, il suffit de votre nom, prénom, email, date de naissance et d'un mot de passe (8 caractères minimum). "
            . "Un email de confirmation vous est envoyé, puis vous pouvez vous inscrire aux événements.",
            [['Créer un compte', url('/creer-compte')], ['Se connecter', url('/connexion')]]
        );
    }

    private function mesBillets(): array
    {
        if ($this->utilisateur === null) {
            return $this->reponse('Connectez-vous pour voir vos inscriptions.', [['Se connecter', url('/connexion')]]);
        }
        $inscriptions = (new Inscription())->duUtilisateur((int) $this->utilisateur['id']); // R4
        if (count($inscriptions) === 0) {
            return $this->reponse('Vous n\'avez aucune inscription à venir pour le moment.', [['Voir l\'agenda', url('/#agenda')]]);
        }
        $texte = 'Vous avez ' . count($inscriptions) . ' ' . pluriel(count($inscriptions), 'inscription') . ' à venir :';
        foreach ($inscriptions as $inscription) {
            $texte .= "\n• " . $inscription['titre'] . ', ' . format_date($inscription['date_debut'], false)
                . ' (' . mb_strtolower(libelle_statut($inscription['statut_inscription'])) . ')';
        }
        return $this->reponse($texte, [['Mes inscriptions', url('/mes-inscriptions')]]);
    }

    private function prix(): array
    {
        $gratuits = array_filter($this->evenements, fn(array $ev) => (float) $ev['prix'] == 0);
        $payants = array_filter($this->evenements, fn(array $ev) => (float) $ev['prix'] > 0);

        $texte = 'Les prix sont indiqués sur chaque événement.';
        if (count($gratuits) > 0) {
            $texte .= "\n\nGratuits : " . implode(', ', array_column($gratuits, 'titre')) . '.';
        }
        if (count($payants) > 0) {
            $texte .= "\nPayants : " . implode(', ', array_map(
                fn(array $ev) => $ev['titre'] . ' (' . format_prix($ev['prix']) . ')', $payants
            )) . '.';
        }
        return $this->reponse($texte, [], ['Comment m\'inscrire ?']);
    }

    private function lieux(): array
    {
        $lieux = array_unique(array_column($this->evenements, 'lieu'));
        return $this->reponse(
            "Le lieu exact et l'adresse sont indiqués sur la page de chaque événement. "
            . (count($lieux) > 0 ? 'Les prochains rendez-vous ont lieu : ' . implode(', ', $lieux) . '.' : ''),
            [], ['Quels sont les prochains événements ?']
        );
    }

    private function contact(): array
    {
        return $this->reponse(
            "Chaque événement a un organisateur, dont le nom et l'email figurent sur la page de l'événement. "
            . "Écrivez-lui directement pour toute question précise. Vous pouvez aussi me demander le détail d'un événement, par exemple « Gala ».",
            [['Voir l\'agenda', url('/#agenda')]]
        );
    }

    // --- Outils ---

    private function reponse(string $texte, array $liens = [], ?array $suggestions = null): array
    {
        return [
            'texte'       => $texte,
            'liens'       => array_map(fn(array $l) => ['texte' => $l[0], 'url' => $l[1]], $liens),
            'suggestions' => $suggestions ?? self::SUGGESTIONS,
        ];
    }

    /** Événement dont un mot significatif du titre apparaît dans la question */
    private function evenementCite(string $q): ?array
    {
        $mots = preg_split('/[^a-z0-9]+/', $q, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($this->evenements as $ev) {
            foreach (preg_split('/[^a-z0-9]+/', self::normaliser($ev['titre']), -1, PREG_SPLIT_NO_EMPTY) as $motTitre) {
                if (strlen($motTitre) >= 4 && !in_array($motTitre, self::MOTS_VIDES, true) && in_array($motTitre, $mots, true)) {
                    return $ev;
                }
            }
        }
        return null;
    }

    private function liensEvenements(array $liste): array
    {
        return array_map(fn(array $ev) => [$ev['titre'], url('/evenement/' . $ev['id_evenement'])], array_slice($liste, 0, 3));
    }

    private function parle(string $q, array $mots): bool
    {
        foreach ($mots as $mot) {
            if (self::contient($q, $mot)) {
                return true;
            }
        }
        return false;
    }

    /** Mot-clé au début d'un mot : « inscri » trouve « inscription », « age » ne trouve pas « page » */
    private static function contient(string $q, string $mot): bool
    {
        return preg_match('/(?<![a-z0-9])' . preg_quote($mot, '/') . '/', $q) === 1;
    }

    private static function places(array $ev): string
    {
        $n = max(0, (int) $ev['places_restantes']);
        return $n === 0 ? 'complet' : $n . ' ' . pluriel($n, 'place') . ' ' . pluriel($n, 'restante');
    }

    /** « Où est le Gala ? » => « ou est le gala ? » */
    private static function normaliser(string $texte): string
    {
        $texte = strtr(mb_strtolower(trim($texte)), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
            '’' => "'",
        ]);
        return (string) preg_replace('/\s+/', ' ', $texte);
    }
}
