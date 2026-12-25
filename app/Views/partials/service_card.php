<?php
/**
 * @var array $service   service localisé (clé 't')
 * @var string|null $serviceLink  URL de destination : toute la carte devient cliquable (lien étiré sur le titre)
 */
$t = $service['t'];
$serviceLink ??= null;
?>
<article class="card service-card<?= $serviceLink ? ' is-link' : '' ?>" id="service-<?= e((string) $service['slug']) ?>">
    <div class="card-icon"><?= icon((string) $service['icon']) ?></div>
    <h3 class="card-title"<?= lang_attrs($t) ?>>
        <?php if ($serviceLink): ?><a class="stretched" href="<?= e($serviceLink) ?>"><?= e($t['title']) ?></a><?php else: ?><?= e($t['title']) ?><?php endif; ?>
    </h3>
    <?php if ($t['summary'] !== ''): ?><p<?= lang_attrs($t) ?>><?= e($t['summary']) ?></p><?php endif; ?>
</article>
