<?php
/** @var array $messages */

$icones = ['succes' => 'coche', 'erreur' => 'alerte', 'info' => 'info'];
?>
<div class="notifications">
    <?php foreach ($messages as $message): ?>
        <div class="notification notification--<?= e($message['type']) ?>"
             role="<?= $message['type'] === 'erreur' ? 'alert' : 'status' ?>"
             data-notification="<?= e($message['type']) ?>">
            <span class="notification__icone"><?= icone($icones[$message['type']] ?? 'info') ?></span>
            <p class="notification__texte"><?= e($message['texte']) ?></p>
            <button type="button" class="notification__fermer" aria-label="Fermer le message" data-fermer>
                <?= icone('croix') ?>
            </button>
            <span class="notification__minuteur" aria-hidden="true"></span>
        </div>
    <?php endforeach; ?>
</div>
