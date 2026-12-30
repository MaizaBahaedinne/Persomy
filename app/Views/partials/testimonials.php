<?php
/**
 * Section « Avis clients » de l'accueil : avis réels, publiés après relecture avec l'accord du client.
 * Masquée tant qu'aucun avis n'est publié.
 *
 * @var list<array> $testimonials
 */
if (empty($testimonials)) {
    return;
}
?>
<section class="section reviews" aria-labelledby="reviews-title">
    <div class="container">
        <header class="section-head">
            <p class="kicker">// <?= e(t('reviews.kicker')) ?></p>
            <h2 id="reviews-title"><?= e(t('reviews.title')) ?></h2>
        </header>
        <div class="review-grid">
            <?php foreach ($testimonials as $review): ?>
                <?php require BASE_PATH . '/app/Views/partials/testimonial.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
