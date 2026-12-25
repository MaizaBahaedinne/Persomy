<?php
/**
 * @var array $page
 * @var bool  $pending  page incomplète : un message neutre remplace les marqueurs « à compléter »
 */
?>
<section class="page-hero">
    <div class="container">
        <h1<?= lang_attrs($page) ?>><?= e($page['title']) ?></h1>
        <?php if (trim((string) $page['intro']) !== ''): ?><p class="lead"<?= lang_attrs($page) ?>><?= e($page['intro']) ?></p><?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container prose"<?= lang_attrs($page) ?>>
        <?php if (!empty($pending)): ?>
            <p><?= e(t('legal.pending')) ?></p>
            <p><a class="btn btn-outline btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.contact')) ?></a></p>
        <?php else: ?>
            <?php $row = $page; require BASE_PATH . '/app/Views/partials/fallback.php'; ?>
            <?= format_content((string) $page['content']) ?>
        <?php endif; ?>
    </div>
</section>
