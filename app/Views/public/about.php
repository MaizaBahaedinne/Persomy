<?php
/**
 * Page « À propos », dans le langage visuel de l'accueil. Le contenu (administrable) est découpé en sections
 * « ## Titre » et mis en forme selon sa nature et son ordre :
 *  - texte avant le premier « ## » : approche (deux colonnes) ;
 *  - 1re section sans puces : bandeau sombre « manifeste » ;
 *  - 1re liste à puces : frise des étapes (comme la méthode de l'accueil, sur fond clair) ;
 *  - 2e section sans puces : Paris – Tunis (panneau des bureaux) ;
 *  - 2e liste à puces : réalisations, en cartes projets réelles s'il y en a (sinon les puces) ;
 *  - dernière section sans puces : appel à l'action.
 *
 * @var array      $page
 * @var list<array> $projects  projets publiés réels (jamais de démonstration)
 * @var list<array> $certifications  certifications actives et valides
 */
$projects ??= [];
$split = split_sections(clean_markup((string) $page['content'], (string) $page['title']));
$story = parse_blocks($split['intro']);
$storyTitle = '';
$sections = array_map(static fn(array $s): array => $s + ['b' => parse_blocks($s['body'])], $split['sections']);
$cta = null;
if (count($sections) >= 2 && !$sections[count($sections) - 1]['b']['items']) {
    $cta = array_pop($sections);
}
// Contenu qui commence directement par une section texte (sans introduction) : elle devient l'approche.
if (!$story['paragraphs'] && $sections && !$sections[0]['b']['items'] && count($sections[0]['b']['paragraphs']) > 0) {
    $first = array_shift($sections);
    $story = $first['b'];
    $storyTitle = $first['title'];
}

$cities = ['Paris', 'Tunis'];
$langs = ['FR', 'EN', 'AR'];
$para = static fn(string $text, string $class = ''): string => '<p' . ($class !== '' ? ' class="' . $class . '"' : '') . '>'
    . str_replace("\n", '<br>', format_inline($text)) . '</p>';
$two = static fn(int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
$no = 0;          // numéro des repères « // 01 »
$texts = 0;       // sections texte rencontrées
$lists = 0;       // listes rencontrées
$la = lang_attrs($page);
?>
<section class="page-hero about-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('hero.eyebrow')) ?></p>
        <h1<?= $la ?>><?= e($page['title']) ?></h1>
        <?php if (trim((string) $page['intro']) !== ''): ?><p class="lead"<?= $la ?>><?= e($page['intro']) ?></p><?php endif; ?>
        <p class="definition"><?= e(t('brand.definition')) ?></p>
        <?php $row = $page; require BASE_PATH . '/app/Views/partials/fallback.php'; ?>
    </div>
</section>

<?php if ($story['paragraphs']): $no++; ?>
<section class="section about-story">
    <div class="container story"<?= $la ?>>
        <div class="story-lead">
            <p class="kicker">// <?= $two($no) ?><?= $storyTitle !== '' ? ' — ' . e($storyTitle) : '' ?></p>
            <?= $para($story['paragraphs'][0]) ?>
        </div>
        <?php if (count($story['paragraphs']) > 1): ?>
            <div class="story-more">
                <?php foreach (array_slice($story['paragraphs'], 1) as $text): ?><?= $para($text) ?><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php foreach ($sections as $section):
    $b = $section['b'];
    $no++;
    $kicker = '// ' . $two($no);
    if ($b['items']):
        $lists++;
        if ($lists === 1): ?>
<section class="section section-soft">
    <div class="container"<?= $la ?>>
        <header class="section-head">
            <p class="kicker"><?= e($kicker) ?></p>
            <h2><?= e($section['title']) ?></h2>
            <?php if ($b['paragraphs']): ?><?= $para(implode(' ', $b['paragraphs'])) ?><?php endif; ?>
        </header>
        <div class="timeline">
            <ol class="steps">
                <?php foreach ($b['items'] as $i => [$title, $desc]): ?>
                    <li class="step">
                        <span class="step-no"><?= e(t('home.step') . ' ' . $two($i + 1)) ?></span>
                        <?php if ($title !== ''): ?><h3><?= e($title) ?></h3><?php endif; ?>
                        <?= $para($desc) ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>
        <?php else: ?>
<section class="section section-soft">
    <div class="container"<?= $la ?>>
        <header class="section-head section-head-row">
            <div>
                <p class="kicker"><?= e($kicker) ?></p>
                <h2><?= e($section['title']) ?></h2>
            </div>
            <?php if ($projects): ?>
                <a class="btn btn-outline btn-arrow" href="<?= e(lurl('portfolio')) ?>"><?= e(t('cta.all_projects')) ?></a>
            <?php elseif ($b['paragraphs']): ?>
                <?= $para(implode(' ', $b['paragraphs'])) ?>
            <?php endif; ?>
        </header>
        <?php if ($projects): ?>
            <div class="grid grid-3">
                <?php foreach ($projects as $project): ?>
                    <?php require BASE_PATH . '/app/Views/partials/project_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($b['items'] as [$title, $desc]): ?>
                    <article class="card card-body">
                        <?php if ($title !== ''): ?><h3 class="card-title"><?= e($title) ?></h3><?php endif; ?>
                        <?= $para($desc) ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
        <?php endif; ?>
    <?php else:
        $texts++;
        if ($texts === 1): ?>
<section class="section section-dark manifesto">
    <div class="container"<?= $la ?>>
        <p class="kicker"><?= e($kicker . ' — ' . $section['title']) ?></p>
        <?php foreach ($b['paragraphs'] as $text): ?><?= $para($text, 'manifesto-text') ?><?php endforeach; ?>
    </div>
</section>
        <?php elseif ($texts === 2): ?>
<section class="section">
    <div class="container presence"<?= $la ?>>
        <div class="presence-text">
            <p class="kicker"><?= e($kicker) ?></p>
            <h2><?= e($section['title']) ?></h2>
            <?php foreach ($b['paragraphs'] as $text): ?><?= $para($text) ?><?php endforeach; ?>
        </div>
        <div class="offices" aria-label="<?= e(t('footer.offices')) ?>">
            <ul class="offices-list">
                <?php foreach ($cities as $i => $city): ?>
                    <li class="office">
                        <span class="office-node" aria-hidden="true"></span>
                        <span class="office-tag"><?= e(t('footer.offices')) ?> · <?= $two($i + 1) ?></span>
                        <span class="office-city"><?= e($city) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="offices-langs"><?php foreach ($langs as $l): ?><span class="chip"><?= e($l) ?></span><?php endforeach; ?></p>
        </div>
    </div>
</section>
        <?php else: ?>
<section class="section">
    <div class="container"<?= $la ?>>
        <header class="section-head"><p class="kicker"><?= e($kicker) ?></p><h2><?= e($section['title']) ?></h2></header>
        <div class="prose"><?php foreach ($b['paragraphs'] as $text): ?><?= $para($text) ?><?php endforeach; ?></div>
    </div>
</section>
        <?php endif; ?>
    <?php endif; ?>
<?php endforeach; ?>

<?php $certClass = 'section'; require BASE_PATH . '/app/Views/partials/certifications.php'; ?>

<section class="cta-band">
    <div class="container cta-inner cta-center"<?= $cta ? $la : '' ?>>
        <?php if ($cta): ?>
            <h2><?= e($cta['title']) ?></h2>
            <?php foreach ($cta['b']['paragraphs'] as $text): ?><?= $para($text) ?><?php endforeach; ?>
        <?php else: ?>
            <h2><?= e(t('cta.discuss')) ?></h2>
            <p><?= e(t('cta.discuss_text')) ?></p>
        <?php endif; ?>
        <a class="btn btn-primary btn-arrow" href="<?= e(lurl('contact')) ?>"><?= e(t('cta.talk')) ?></a>
    </div>
</section>
