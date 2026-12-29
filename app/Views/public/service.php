<?php
/**
 * Page d'un service : H1, chapeau, contenu (définition, problèmes résolus, livrables, déroulement),
 * projet lié, FAQ, appel à l'action.
 *
 * @var array      $service  service avec sa traduction 't'
 * @var array|null $project  projet lié publié (jamais un projet de démonstration)
 * @var list<array{q: string, a: string}> $faq
 */
$t = $service['t'];
?>
<section class="page-hero">
    <div class="container">
        <?php $parent = $service['parent'] ?? null; ?>
        <?php if ($parent && $parent['title'] !== ''): ?>
            <p><a class="link-back" href="<?= e(lurl($parent['has_page'] ? $parent['path'] : 'services')) ?>"><?= e($parent['title']) ?></a></p>
        <?php else: ?>
            <p><a class="link-back" href="<?= e(lurl('services')) ?>"><?= e(t('services.back')) ?></a></p>
        <?php endif; ?>
        <h1<?= lang_attrs($t) ?>><?= e((string) $t['title']) ?></h1>
        <?php if (trim((string) $t['summary']) !== ''): ?><p class="lead"<?= lang_attrs($t) ?>><?= e((string) $t['summary']) ?></p><?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container project-detail">
        <?php $row = $t; require BASE_PATH . '/app/Views/partials/fallback.php'; ?>
        <div class="prose"<?= lang_attrs($t) ?>>
            <?= format_content((string) $t['content']) ?>
        </div>
    </div>
</section>
<?php if (!empty($service['children'])): ?>
<section class="section section-soft" aria-labelledby="subservices-title">
    <div class="container">
        <header class="section-head"><h2 id="subservices-title"><?= e(t('services.subservices')) ?></h2></header>
        <div class="service-grid">
            <?php foreach ($service['children'] as $child): ?>
                <?php $parentService = $service; $service = $child; $serviceLink = !empty($child['has_page']) ? lurl($child['path']) : null; $showChildren = false; require BASE_PATH . '/app/Views/partials/service_card.php'; $service = $parentService; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php if ($project): ?>
<section class="section section-soft" aria-labelledby="related-title">
    <div class="container">
        <header class="section-head"><h2 id="related-title"><?= e(t('services.related')) ?></h2></header>
        <div class="grid grid-3">
            <?php require BASE_PATH . '/app/Views/partials/project_card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php if ($faq): ?>
<section class="section" aria-labelledby="faq-title">
    <div class="container project-detail">
        <h2 id="faq-title"><?= e(t('services.faq_title')) ?></h2>
        <div class="faq"<?= lang_attrs($t) ?>>
            <?php foreach ($faq as $item): ?>
                <h3><?= e($item['q']) ?></h3>
                <p><?= e($item['a']) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2><?= e(t('cta.discuss')) ?></h2>
            <p><?= e(t('cta.discuss_text')) ?></p>
        </div>
        <a class="btn btn-primary btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.talk')) ?></a>
    </div>
</section>
