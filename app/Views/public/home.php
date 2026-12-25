<?php
/**
 * Accueil — hero dynamique : la première diapositive porte le titre de la page (h1),
 * les suivantes présentent les services administrables, chacune avec son visuel animé.
 * Sans JavaScript, seule la première diapositive est affichée et les contrôles restent masqués.
 *
 * @var array $page
 * @var array $services
 * @var array $projects
 * @var array $clients
 * @var array $posts
 */
$slides = array_slice($services, 0, 5);
$total = count($slides) + 1;
$two = static fn(int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
?>
<section class="hero" data-hero aria-roledescription="<?= e(t('hero.roledesc')) ?>" aria-label="<?= e(t('home.expertise_title')) ?>">
    <div class="hero-visuals">
        <?php $visual = 'orbit'; $active = true; require BASE_PATH . '/app/Views/partials/hero_visual.php'; ?>
        <?php foreach ($slides as $service): ?>
            <?php $visual = (string) $service['icon']; $active = false; require BASE_PATH . '/app/Views/partials/hero_visual.php'; ?>
        <?php endforeach; ?>
    </div>
    <div class="hero-scrim" aria-hidden="true"></div>
    <div class="hero-floor" aria-hidden="true"></div>

    <div class="hero-slides" data-hero-slides>
        <div class="hero-slide is-active" data-slide id="hero-slide-1" aria-roledescription="<?= e(t('hero.slide')) ?>" aria-label="<?= e('1 / ' . $total) ?>">
            <p class="eyebrow">Persomy // Digital Solutions</p>
            <h1 class="hero-title"<?= lang_attrs($page) ?>><?= e($page['title']) ?></h1>
            <?php if (trim((string) $page['intro']) !== ''): ?>
                <p class="lead"<?= lang_attrs($page) ?>><?= e($page['intro']) ?></p>
            <?php endif; ?>
            <div class="hero-actions">
                <a class="btn btn-primary btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.contact')) ?></a>
                <a class="btn btn-ghost" href="<?= e(lurl('portfolio')) ?>"><?= e(t('cta.projects')) ?></a>
            </div>
            <?php $row = $page; require BASE_PATH . '/app/Views/partials/fallback.php'; ?>
        </div>
        <?php foreach ($slides as $i => $service): $st = $service['t']; ?>
            <div class="hero-slide" data-slide id="hero-slide-<?= $i + 2 ?>" aria-roledescription="<?= e(t('hero.slide')) ?>" aria-label="<?= e(($i + 2) . ' / ' . $total) ?>">
                <p class="eyebrow"><?= e($two($i + 1) . ' / ' . $two(count($slides))) ?> — <?= e(t('home.expertise_title')) ?></p>
                <h2 class="hero-title"<?= lang_attrs($st) ?>><?= e($st['title']) ?></h2>
                <?php if ($st['summary'] !== ''): ?><p class="lead"<?= lang_attrs($st) ?>><?= e($st['summary']) ?></p><?php endif; ?>
                <div class="hero-actions">
                    <a class="btn btn-primary btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.contact')) ?></a>
                    <a class="btn btn-ghost" href="<?= e(lurl('services')) ?>"><?= e(t('hero.discover')) ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($slides): ?>
        <div class="hero-controls" data-hero-controls hidden>
            <ul class="hero-tabs" aria-label="<?= e(t('hero.choose')) ?>">
                <li>
                    <button class="hero-tab" type="button" data-slide-to="0" aria-controls="hero-slide-1" aria-current="true">
                        <span class="hero-track"><span class="hero-progress"></span></span>
                        <span class="hero-tab-no"><?= e($two(0)) ?></span><span class="hero-tab-label">Persomy</span>
                    </button>
                </li>
                <?php foreach ($slides as $i => $service): ?>
                    <li>
                        <button class="hero-tab" type="button" data-slide-to="<?= $i + 1 ?>" aria-controls="hero-slide-<?= $i + 2 ?>" aria-current="false">
                            <span class="hero-track"><span class="hero-progress"></span></span>
                            <span class="hero-tab-no"><?= e($two($i + 1)) ?></span><span class="hero-tab-label"<?= lang_attrs($service['t']) ?>><?= e($service['t']['title']) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <button class="hero-toggle" type="button" data-hero-toggle aria-label="<?= e(t('hero.pause')) ?>" data-label-pause="<?= e(t('hero.pause')) ?>" data-label-play="<?= e(t('hero.play')) ?>">
                <svg class="i-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>
                <svg class="i-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M7 4l13 8-13 8z"/></svg>
            </button>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($clients)): ?>
<section class="logos" aria-labelledby="clients-title">
    <div class="container">
        <div class="logos-head"><h2 id="clients-title" class="logos-title">// <?= e(t('home.clients_title')) ?></h2></div>
        <ul class="logo-grid">
            <?php foreach ($clients as $client): ?>
                <li class="logo-item">
                    <img src="<?= e('/uploads/clients/' . $client['logo']) ?>" alt="<?= e($client['name']) ?>" height="48" loading="lazy" decoding="async">
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($services): ?>
<div class="ticker" aria-hidden="true">
    <div class="ticker-track">
        <?php for ($g = 0; $g < 2; $g++): ?>
            <?php foreach ($services as $service): ?>
                <span<?= $g ? ' class="dup"' : '' ?>><?= e($service['t']['title']) ?></span><span class="dup">/</span>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>

<section class="section">
    <div class="container">
        <header class="section-head section-head-row">
            <div>
                <p class="kicker">// 01 — <?= e(t('home.label_expertise')) ?></p>
                <h2><?= e(t('home.expertise_title')) ?></h2>
            </div>
            <p><?= e(t('home.expertise_intro')) ?></p>
        </header>
        <div class="bento">
            <?php foreach ($services as $service): ?>
                <?php require BASE_PATH . '/app/Views/partials/service_card.php'; ?>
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
