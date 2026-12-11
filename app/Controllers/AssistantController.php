<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Assistant;
use App\Models\AssistantIA;

final class AssistantController extends Controller
{
    private const QUESTIONS_PAR_HEURE = 30;   // par visiteur
    private const QUESTIONS_PAR_JOUR  = 300;  // pour tout le site
    private const MEMOIRE             = 20;   // messages gardés dans la conversation

    // Appelé en JavaScript (fetch) : renvoie la réponse en JSON, pas une page
    public function repondre(): void
    {
        if (!$this->csrfValide()) {
            $this->json(['texte' => 'Votre session a expiré. Rechargez la page pour continuer.', 'liens' => [], 'suggestions' => []], 403);
            return;
        }

        $question = mb_substr(trim(mb_scrub((string) ($_POST['question'] ?? ''))), 0, 1000);
        $utilisateur = Session::utilisateur();
        $accueil = isset($_POST['accueil']); // message de bienvenue : pas besoin de l'IA

        if ($accueil) {
            unset($_SESSION['assistant']); // nouvelle conversation
        }
        if ($accueil || $question === '' || CLAUDE_CLE === '') {
            $this->json((new Assistant($utilisateur))->repondre($question));
            return;
        }
        if (!$this->quotaVisiteur()) {
            $this->json(['texte' => 'Vous avez posé beaucoup de questions ! Faisons une pause, revenez un peu plus tard.', 'liens' => [], 'suggestions' => []]);
            return;
        }

        $conversation = $_SESSION['assistant'] ?? [];
        $conversation[] = ['role' => 'user', 'content' => $question];
        session_write_close(); // libère la session : les autres pages n'attendent pas la réponse

        try {
            if (!$this->quotaSite()) {
                throw new \RuntimeException('limite quotidienne atteinte');
            }
            $reponse = (new AssistantIA($utilisateur))->repondre($conversation);

            session_start();
            $conversation[] = ['role' => 'assistant', 'content' => $reponse['texte']];
            $_SESSION['assistant'] = array_slice($conversation, -self::MEMOIRE);
        } catch (\Throwable $erreur) {
            // IA indisponible : l'assistant à mots-clés prend le relais
            error_log("[Asso'Event] Assistant : " . $erreur->getMessage());
            $reponse = (new Assistant($utilisateur))->repondre($question);
        }

        $this->json($reponse);
    }

    private function quotaVisiteur(): bool
    {
        $recentes = array_filter($_SESSION['assistant_dates'] ?? [], fn(int $date) => $date > time() - 3600);
        if (count($recentes) >= self::QUESTIONS_PAR_HEURE) {
            return false;
        }
        $recentes[] = time();
        $_SESSION['assistant_dates'] = array_values($recentes);
        return true;
    }

    // Compteur du jour dans un fichier, verrouillé pendant la mise à jour
    private function quotaSite(): bool
    {
        $fichier = fopen(RACINE . '/storage/assistant-quota.txt', 'c+');
        if ($fichier === false || !flock($fichier, LOCK_EX)) {
            return false;
        }
        [$jour, $nombre] = explode(' ', trim((string) stream_get_contents($fichier)) . ' 0');
        $nombre = $jour === date('Y-m-d') ? (int) $nombre : 0;
        $permis = $nombre < self::QUESTIONS_PAR_JOUR;
        if ($permis) {
            ftruncate($fichier, 0);
            rewind($fichier);
            fwrite($fichier, date('Y-m-d') . ' ' . ($nombre + 1));
        }
        fclose($fichier);
        return $permis;
    }

    private function json(array $reponse, int $statut = 200): void
    {
        http_response_code($statut);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($reponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
