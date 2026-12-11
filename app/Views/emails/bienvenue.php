<?php
/**
 * @var string $prenom
 * @var string $nom
 * @var string $email
 */
// Styles écrits dans les balises : les messageries ignorent les feuilles CSS
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bienvenue sur <?= e(NOM_SITE) ?></title>
</head>
<body style="margin:0; padding:0; background:#faf8f4;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf8f4;">
    <tr>
        <td align="center" style="padding:40px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #e8e2d7; border-radius:18px; overflow:hidden;">
                <tr>
                    <td style="background:#1b2a4a; padding:28px 40px; font-family:Georgia, 'Times New Roman', serif; font-size:24px; color:#ffffff;">
                        Asso<em style="color:#ecdfc8;">'Event</em>
                    </td>
                </tr>
                <tr>
                    <td style="padding:40px 40px 8px; font-family:Arial, Helvetica, sans-serif; color:#141a2b;">
                        <p style="margin:0 0 12px; font-size:12px; letter-spacing:2px; text-transform:uppercase; color:#b08a52;">Compte créé</p>
                        <h1 style="margin:0 0 20px; font-family:Georgia, 'Times New Roman', serif; font-weight:normal; font-size:30px; line-height:1.2;">
                            Bienvenue <?= e($prenom) ?> !
                        </h1>
                        <p style="margin:0 0 16px; font-size:16px; line-height:1.6; color:#5d6274;">
                            Votre compte <?= e(NOM_SITE) ?> est prêt. Vous pouvez dès maintenant
                            vous inscrire aux soirées, tournois, conférences et sorties de l'association.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 40px 24px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3efe7; border-radius:12px; font-family:Arial, Helvetica, sans-serif; font-size:14px;">
                            <tr>
                                <td style="padding:16px 20px 6px; color:#8d91a0;">Nom</td>
                                <td style="padding:16px 20px 6px; color:#141a2b; text-align:right;"><?= e($prenom . ' ' . $nom) ?></td>
                            </tr>
                            <tr>
                                <td style="padding:6px 20px 16px; color:#8d91a0;">Identifiant de connexion</td>
                                <td style="padding:6px 20px 16px; color:#141a2b; text-align:right;"><?= e($email) ?></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:8px 40px 40px;">
                        <a href="<?= e(url_absolue('/')) ?>" target="_top" style="display:inline-block; padding:14px 30px; background:#1b2a4a; color:#ffffff; border-radius:999px; font-family:Arial, Helvetica, sans-serif; font-size:15px; font-weight:bold; text-decoration:none;">
                            Découvrir l'agenda
                        </a>
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 40px; border-top:1px solid #e8e2d7; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:1.5; color:#8d91a0;">
                        Vous recevez cet email car un compte a été créé avec cette adresse sur <?= e(NOM_SITE) ?>.
                        Si ce n'est pas vous, ignorez simplement ce message.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
