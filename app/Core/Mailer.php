<?php

declare(strict_types=1);

namespace App\Core;

// Envoi d'emails en SMTP, sans bibliothèque (réglages dans config/config.php)
final class Mailer
{
    private const DOSSIER_LOCAL = RACINE . '/storage/emails/';

    /** Envoie un email. Renvoie true seulement si le serveur SMTP l'a accepté. */
    public static function envoyer(string $destinataire, string $sujet, string $html, string $texte): bool
    {
        $message = self::composer($destinataire, $sujet, $html, $texte);

        try {
            if (SMTP_HOTE === '') {
                self::enregistrer($destinataire, $sujet, $html);
                return false;
            }
            self::envoyerSmtp($destinataire, $message);
            return true;
        } catch (\Throwable $erreur) {
            // L'action de l'utilisateur ne doit pas échouer à cause de l'email
            error_log("[Asso'Event] Email non envoyé à $destinataire : " . $erreur->getMessage());
            return false;
        }
    }

    private static function expediteur(): string
    {
        // Gmail et la plupart des serveurs exigent l'adresse du compte comme expéditeur
        return SMTP_UTIL !== '' ? SMTP_UTIL : MAIL_EXPEDITEUR;
    }

    /** Message au format MIME : en-têtes, puis les deux versions encodées en base64 */
    private static function composer(string $destinataire, string $sujet, string $html, string $texte): string
    {
        $separateur = 'part_' . bin2hex(random_bytes(8));
        $encoder = fn(string $t) => '=?UTF-8?B?' . base64_encode($t) . '?=';

        $entetes = [
            'Date: ' . date('r'),
            'From: ' . $encoder(NOM_SITE) . ' <' . self::expediteur() . '>',
            'To: <' . $destinataire . '>',
            'Subject: ' . $encoder($sujet),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@asso-event>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $separateur . '"',
        ];

        $partie = fn(string $type, string $contenu) =>
            "--$separateur\r\n"
            . "Content-Type: $type; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($contenu));

        return implode("\r\n", $entetes) . "\r\n\r\n"
            . $partie('text/plain', $texte)
            . $partie('text/html', $html)
            . "--$separateur--\r\n";
    }

    /** Mode développement : l'email est écrit dans un fichier qu'on ouvre dans le navigateur */
    private static function enregistrer(string $destinataire, string $sujet, string $html): void
    {
        if (!is_dir(self::DOSSIER_LOCAL) && !mkdir(self::DOSSIER_LOCAL, 0775, true)) {
            throw new \RuntimeException('dossier storage/emails/ impossible à créer');
        }
        $fichier = self::DOSSIER_LOCAL . date('Y-m-d_H-i-s') . '_' . slug($destinataire) . '.html';
        $entete = '<!-- À : ' . $destinataire . ' | Sujet : ' . $sujet . ' -->' . "\n";

        if (file_put_contents($fichier, $entete . $html) === false) {
            throw new \RuntimeException("écriture impossible : $fichier");
        }
    }

    /** Dialogue SMTP : chaque commande attend une réponse avec le bon code */
    private static function envoyerSmtp(string $destinataire, string $message): void
    {
        $prefixe = SMTP_PORT === 465 ? 'ssl://' : 'tcp://';
        $flux = @stream_socket_client($prefixe . SMTP_HOTE . ':' . SMTP_PORT, $num, $texteErreur, 10);
        if ($flux === false) {
            throw new \RuntimeException("connexion à " . SMTP_HOTE . " impossible : $texteErreur");
        }
        stream_set_timeout($flux, 10);

        try {
            self::attendre($flux, 220);
            self::commande($flux, 'EHLO localhost', 250);

            // Port 587 : la connexion devient chiffrée après STARTTLS
            if (SMTP_PORT === 587) {
                self::commande($flux, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($flux, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('chiffrement TLS impossible');
                }
                self::commande($flux, 'EHLO localhost', 250);
            }

            if (SMTP_UTIL !== '') {
                self::commande($flux, 'AUTH LOGIN', 334);
                self::commande($flux, base64_encode(SMTP_UTIL), 334);
                self::commande($flux, base64_encode(SMTP_MDP), 235);
            }

            self::commande($flux, 'MAIL FROM:<' . self::expediteur() . '>', 250);
            self::commande($flux, 'RCPT TO:<' . $destinataire . '>', 250);
            self::commande($flux, 'DATA', 354);
            // Le message se termine par une ligne contenant seulement un point
            self::commande($flux, $message . "\r\n.", 250);
            fwrite($flux, "QUIT\r\n"); // l'email est déjà accepté
        } finally {
            fclose($flux);
        }
    }

    private static function commande($flux, string $ligne, int $codeAttendu): void
    {
        fwrite($flux, $ligne . "\r\n");
        self::attendre($flux, $codeAttendu);
    }

    /** Lit la réponse du serveur ("250-..." = une ligne de plus suit, "250 ..." = dernière ligne) */
    private static function attendre($flux, int $codeAttendu): void
    {
        $reponse = '';
        while (($ligne = fgets($flux, 515)) !== false) {
            $reponse .= $ligne;
            if (isset($ligne[3]) && $ligne[3] === ' ') {
                break;
            }
        }
        if ((int) substr($reponse, 0, 3) !== $codeAttendu) {
            throw new \RuntimeException("réponse SMTP inattendue (attendu $codeAttendu) : " . trim($reponse));
        }
    }
}
