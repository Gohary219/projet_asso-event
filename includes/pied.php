<?php
// Pied de toutes les pages (chargé par app/Views/layout.php)
// Code de Francia Mpemba, complété par Enayatullah Gohary
?>
<footer class="pied">
    <div class="conteneur">
        <?php // Ajouté : slogan et liens utiles ?>
        <div class="pied__appel" data-reveal>
            <p class="surtitre surtitre--clair">On se retrouve bientôt ?</p>
            <p class="pied__slogan">Chaque semaine, <em>une nouvelle raison</em> de sortir.</p>
            <a class="bouton bouton--clair" href="<?= e(url('/#agenda')) ?>" data-magnetique>
                Voir l'agenda
            </a>
        </div>

        <div class="pied__colonnes">
            <div>
                <p class="pied__logo">Asso<em>'Event</em></p>
                <p class="pied__texte">La billetterie de l'association étudiante : soirées, sport, culture, conférences et sorties.</p>
            </div>
            <nav aria-label="Liens du pied de page">
                <p class="pied__titre">Explorer</p>
                <ul class="pied__liens">
                    <li><a href="<?= e(url('/')) ?>">Agenda</a></li>
                    <?php if ($utilisateurConnecte !== null): ?>
                        <li><a href="<?= e(url('/mes-inscriptions')) ?>">Mes inscriptions</a></li>
                    <?php else: ?>
                        <li><a href="<?= e(url('/connexion')) ?>">Connexion</a></li>
                        <li><a href="<?= e(url('/creer-compte')) ?>">Créer un compte</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div>
                <p class="pied__titre">L'association</p>
                <p class="pied__texte">Des événements imaginés par des étudiants, pour des étudiants. Places limitées, souvenirs illimités.</p>
            </div>
        </div>

        <div class="pied__bas">
            <p>&copy; <?= e(date('Y')) ?></p>
    <p>Asso'Event – Association des étudiants · Projet PHP – Bachelor 1</p>
        </div>
    </div>
    <p class="pied__geant" aria-hidden="true">Asso'Event</p>
</footer>
<?php // Ajouté : les messages et l'assistant ?>
<?php require RACINE . '/app/Views/partials/notifications.php'; ?>
<?php require RACINE . '/app/Views/partials/assistant.php'; ?>
</body>
</html>