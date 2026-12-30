<?php
/**
 * Accueil — message fixe (titre et introduction administrables : page « home »), un seul visuel animé.
 *
 * @var array $page
 * @var array $services
 * @var array $projects
 * @var array $clients
 * @var array $posts
 * @var array $certifications
 */
$two = static fn(int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
?>
<section class="hero">
    <div class="hero-visuals"><?php require BASE_PATH . '/app/Views/partials/hero_visual.php'; ?></div>
    <div class="hero-scrim" aria-hidden="true"></div>
    <div class="hero-floor" aria-hidden="true"></div>
    <div class="hero-content">
        <p class="eyebrow"><?= e(t('hero.eyebrow')) ?></p>
        <h1 class="hero-title"<?= lang_attrs($page) ?>><?= e($page['title']) ?></h1>
        <?php if (trim((string) $page['intro']) !== ''): ?>
            <p class="lead"<?= lang_attrs($page) ?>><?= e($page['intro']) ?></p>
        <?php endif; ?>
        <div class="hero-actions">
            <a class="btn btn-primary btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.talk')) ?></a>
            <a class="btn btn-ghost" href="<?= e(lurl('portfolio')) ?>"><?= e(t('cta.projects')) ?></a>
        </div>
        <?php $row = $page; require BASE_PATH . '/app/Views/partials/fallback.php'; ?>
    </div>
</section>

<?php if (!empty($clients)):
    // Carrousel continu : la série est répétée jusqu'à remplir la largeur, puis doublée pour une boucle sans saut.
    // Seule la 1re série est lue par les lecteurs d'écran ; les copies sont décoratives (aria-hidden, alt vide).
    $copies = max(1, (int) ceil(8 / count($clients)));
    ?>
<section class="logos" aria-labelledby="clients-title">
    <div class="container">
        <div class="logos-head"><h2 id="clients-title" class="logos-title">// <?= e(t('home.clients_title')) ?></h2></div>
    </div>
    <div class="marquee">
        <div class="marquee-track">
            <?php for ($half = 0; $half < 2; $half++): ?>
                <ul class="marquee-group"<?= $half === 1 ? ' aria-hidden="true"' : '' ?>>
                    <?php for ($c = 0; $c < $copies; $c++): ?>
                        <?php foreach ($clients as $client): $copy = $half > 0 || $c > 0; ?>
                            <li class="logo-tile<?= $copy && $half === 0 ? ' is-copy' : '' ?>"<?= $copy && $half === 0 ? ' aria-hidden="true"' : '' ?>>
                                <img src="<?= e('/uploads/clients/' . $client['logo']) ?>" alt="<?= $copy ? '' : e($client['name']) ?>" width="120" height="120" loading="lazy" decoding="async">
                            </li>
                        <?php endforeach; ?>
                    <?php endfor; ?>
                </ul>
            <?php endfor; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($services): ?>
<section class="section">
    <div class="container">
        <header class="section-head section-head-row">
            <div>
                <p class="kicker">// 01 — <?= e(t('home.label_expertise')) ?></p>
                <h2><?= e(t('home.expertise_title')) ?></h2>
            </div>
            <p class="definition"><?= e(t('brand.definition')) ?></p>
        </header>
        <div class="service-grid">
            <?php foreach ($services as $service): ?>
                <?php $serviceLink = !empty($service['has_page']) ? lurl($service['path']) : lurl('services') . '#service-' . $service['slug']; require BASE_PATH . '/app/Views/partials/service_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($projects): ?>
<section class="section section-soft">
    <div class="container">
        <header class="section-head section-head-row">
            <div>
                <p class="kicker">// 02 — <?= e(t('home.label_work')) ?></p>
                <h2><?= e(t('home.featured_title')) ?></h2>
            </div>
            <a class="btn btn-outline btn-arrow" href="<?= e(lurl('portfolio')) ?>"><?= e(t('cta.all_projects')) ?></a>
        </header>
        <div class="grid grid-3">
            <?php foreach ($projects as $project): ?>
                <?php require BASE_PATH . '/app/Views/partials/project_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php $certClass = 'section'; require BASE_PATH . '/app/Views/partials/certifications.php'; ?>

<?php require BASE_PATH . '/app/Views/partials/testimonials.php'; ?>

<section class="section section-dark">
    <div class="container">
        <header class="section-head">
            <p class="kicker">// 03 — <?= e(t('home.label_method')) ?></p>
            <h2><?= e(t('home.method_title')) ?></h2>
            <p><?= e(t('home.method_intro')) ?></p>
        </header>
        <div class="timeline">
            <ol class="steps">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                    <li class="step">
                        <span class="step-no"><?= e(t('home.step') . ' ' . $two($i)) ?></span>
                        <h3><?= e(t('home.step' . $i . '.title')) ?></h3>
                        <p><?= e(t('home.step' . $i . '.text')) ?></p>
                    </li>
                <?php endfor; ?>
            </ol>
        </div>
    </div>
</section>

<?php if (!empty($posts)): ?>
<section class="section section-soft">
    <div class="container">
        <header class="section-head section-head-row">
            <div>
                <p class="kicker">// 04 — <?= e(t('home.label_blog')) ?></p>
                <h2><?= e(t('blog.latest_title')) ?></h2>
            </div>
            <a class="btn btn-outline btn-arrow" href="<?= e(lurl('blog')) ?>"><?= e(t('blog.all_posts')) ?></a>
        </header>
        <div class="grid grid-3">
            <?php foreach ($posts as $post): ?>
                <?php require BASE_PATH . '/app/Views/partials/post_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="cta-band">
    <div class="container cta-inner cta-center">
        <p class="kicker">// <?= e(t('cta.ready')) ?></p>
        <h2><?= e(t('cta.discuss')) ?></h2>
        <p><?= e(t('cta.discuss_text')) ?></p>
        <a class="btn btn-beam beam btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.contact')) ?></a>
    </div>
</section>
