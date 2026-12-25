<?php
/**
 * Section « Certifications » (accueil, À propos). Masquée s'il n'y a aucune certification active et valide.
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
            <?php foreach ($certifications as $cert): $ct = $cert['t']; ?>
                <li class="card cert-card">
                    <div class="cert-logo">
                        <?php if (!empty($cert['logo'])): ?>
                            <img src="<?= e('/uploads/certifications/' . $cert['logo']) ?>" alt="" width="96" height="96" loading="lazy" decoding="async">
                        <?php else: ?>
                            <?= icon('shield') ?>
                        <?php endif; ?>
                    </div>
                    <div class="cert-body"<?= lang_attrs($ct) ?>>
                        <h3 class="card-title"><?= e($ct['title']) ?></h3>
                        <?php if (trim((string) $ct['issuer']) !== ''): ?><p class="cert-issuer"><?= e($ct['issuer']) ?></p><?php endif; ?>
                        <?php if (trim((string) $ct['description']) !== ''): ?><p><?= e($ct['description']) ?></p><?php endif; ?>
                        <?php if (!empty($cert['year_obtained']) || !empty($cert['valid_until'])): ?>
                            <p class="cert-meta">
                                <?php if (!empty($cert['year_obtained'])): ?><span><?= e(t('certs.year')) ?> <?= (int) $cert['year_obtained'] ?></span><?php endif; ?>
                                <?php if (!empty($cert['valid_until'])): ?><span><?= e(t('certs.valid')) ?> <?= e(date('d/m/Y', (int) strtotime((string) $cert['valid_until']))) ?></span><?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <?php if (!empty($cert['url'])): ?>
                            <a class="link-arrow" href="<?= e((string) $cert['url']) ?>" rel="noopener" target="_blank"><?= e(t('certs.verify')) ?><span class="sr-only"> : <?= e($ct['title']) ?> (<?= e(t('common.new_window')) ?>)</span></a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
