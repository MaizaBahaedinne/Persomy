<?php
/**
 * Un avis client (texte d'origine, dans la langue du client).
 *
 * @var array $review
 */
$rating = max(1, min(5, (int) $review['rating']));
$caption = array_filter([(string) ($review['author_role'] ?? ''), (string) ($review['company_name'] ?? '')], static fn(string $v): bool => trim($v) !== '');
?>
<figure class="review-card">
    <p class="review-stars" role="img" aria-label="<?= e(t('reviews.rating', ['n' => (string) $rating])) ?>"><span aria-hidden="true"><?= str_repeat('★', $rating) ?><span class="review-stars-off"><?= str_repeat('★', 5 - $rating) ?></span></span></p>
    <blockquote lang="<?= e((string) $review['locale']) ?>" dir="auto"><p><?= nl2br(e((string) $review['body'])) ?></p></blockquote>
    <figcaption>
        <strong><?= e((string) $review['author_name']) ?></strong>
        <?php if ($caption): ?><span><?= e(implode(' · ', $caption)) ?></span><?php endif; ?>
    </figcaption>
</figure>
