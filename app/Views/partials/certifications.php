<?php
/**
 * Section « Certifications » (accueil, À propos) : tuiles carrées (logo, nom, organisme · année), cliquables vers le lien de vérification. Masquée s'il n'y a aucune certification active et valide.
 *
 * @var list<array> $certifications  certifications localisées (clé 't')
 * @var string      $certClass       classes de la section (fond)
 */
if (empty($certifications)) {
    return;
}
$certClass ??= 'section';
?>
<section class="<?= e($certClass) ?> certs" aria-labelledby="certs-title">
    <div class="container">
        <header class="section-head">
            <p class="kicker">// <?= e(t('certs.kicker')) ?></p>
            <h2 id="certs-title"><?= e(t('certs.title')) ?></h2>
        </header>
        <ul class="cert-grid">
            <?php foreach ($certifications as $cert): $ct = $cert['t']; $url = (string) ($cert['url'] ?? ''); ?>
                <li class="cert-tile<?= $url !== '' ? ' is-link' : '' ?>">
                    <div class="cert-logo">
                        <?php if (!empty($cert['logo'])): ?>
                            <img src="<?= e('/uploads/certifications/' . $cert['logo']) ?>" alt="" width="120" height="120" loading="lazy" decoding="async">
                        <?php else: ?>
                            <?= icon('shield') ?>
                        <?php endif; ?>
                    </div>
                    <h3 class="cert-name"<?= lang_attrs($ct) ?>>
                        <?php if ($url !== ''): ?>
                            <a class="stretched" href="<?= e($url) ?>" rel="noopener" target="_blank"><?= e($ct['title']) ?><span class="sr-only"> — <?= e(t('certs.verify')) ?> (<?= e(t('common.new_window')) ?>)</span></a>
                        <?php else: ?><?= e($ct['title']) ?><?php endif; ?>
                    </h3>
                    <?php if (trim((string) $ct['issuer']) !== '' || !empty($cert['year_obtained'])): ?>
                        <p class="cert-meta"<?= lang_attrs($ct) ?>><?= e(trim((string) $ct['issuer'])) ?><?= trim((string) $ct['issuer']) !== '' && !empty($cert['year_obtained']) ? ' · ' : '' ?><?= !empty($cert['year_obtained']) ? (int) $cert['year_obtained'] : '' ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
