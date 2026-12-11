<?php

declare(strict_types=1);

namespace App\Core;

// Appel de l'API Claude en HTTP. La clé reste sur le serveur (config/prive.php).
final class ClaudeClient
{
    public function __construct(
        private string $cle = CLAUDE_CLE,
        private string $adresse = 'https://api.anthropic.com/v1/messages'
    ) {
    }

    /**
     * Envoie la conversation, renvoie le texte de la réponse.
     * $messages : [['role' => 'user' ou 'assistant', 'content' => '...'], ...]
     */
    public function demander(string $consignes, array $messages): string
    {
        $corps = json_encode([
            'model'         => CLAUDE_MODELE,
            'max_tokens'    => 4000,
            'output_config' => ['effort' => 'low'], // réponses rapides
            'system'        => $consignes,
            'messages'      => $messages,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $curl = curl_init($this->adresse);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $corps,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_SSL_OPTIONS    => CURLSSLOPT_NATIVE_CA, // certificats de Windows (Wamp n'en fournit pas)
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-api-key: ' . $this->cle,
                'anthropic-version: 2026-10-21',
            ],
        ]);
        $resultat = curl_exec($curl);
        $statut = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($resultat === false) {
            throw new \RuntimeException('API Claude injoignable : ' . curl_error($curl));
        }
        $donnees = json_decode($resultat, true);
        if ($statut !== 200 || !is_array($donnees)) {
            throw new \RuntimeException("API Claude, erreur $statut : " . ($donnees['error']['message'] ?? 'réponse illisible'));
        }
        if (($donnees['stop_reason'] ?? '') === 'refusal') {
            return 'Désolé, je ne peux pas répondre à cette question.';
        }

        // La réponse peut contenir d'autres blocs (réflexion) : on ne garde que le texte
        $texte = '';
        foreach ($donnees['content'] ?? [] as $bloc) {
            if (($bloc['type'] ?? '') === 'text') {
                $texte .= $bloc['text'];
            }
        }
        if (trim($texte) === '') {
            throw new \RuntimeException('API Claude : réponse vide');
        }
        return trim($texte);
    }
}
