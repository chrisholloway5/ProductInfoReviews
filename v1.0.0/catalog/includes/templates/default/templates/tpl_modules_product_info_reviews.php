<?php
/**
 * Product Info Reviews: markup for the reviews block on the product information page.
 *
 * Rendered by Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock, which supplies
 * $productInfoReviews. To customize, copy this file to includes/templates/YOUR_TEMPLATE/templates/.
 *
 * Review text, titles and author names are customer-supplied: keep them wrapped in
 * zen_output_string_protected().
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 *
 * @var array $productInfoReviews
 */
$pirProductsId = (int)$productInfoReviews['productsId'];
$pirTotal = (int)$productInfoReviews['total'];
?>
<div id="productInfoReviews" class="productInfoReviews">
    <h2 class="productInfoReviewsHeading"><?= PRODUCT_INFO_REVIEWS_HEADING ?></h2>
    <p class="productInfoReviewsAverage">
        <?= ($pirTotal === 1) ? sprintf(PRODUCT_INFO_REVIEWS_AVERAGE_ONE, $productInfoReviews['average']) : sprintf(PRODUCT_INFO_REVIEWS_AVERAGE, $productInfoReviews['average'], $pirTotal) ?>
    </p>
<?php
foreach ($productInfoReviews['reviews'] as $pirReview) {
    $pirReviewUrl = zen_href_link(FILENAME_PRODUCT_REVIEWS_INFO, 'products_id=' . $pirProductsId . '&reviews_id=' . (int)$pirReview['id']);
?>
    <div class="productInfoReviewsItem">
<?php
    if ($pirReview['rating'] > 0) {
        $pirRatingText = sprintf(PRODUCT_INFO_REVIEWS_RATING_ALT, $pirReview['rating']);
        // The template's star image, as on the core reviews pages (zen_image() falls back to template_default's);
        // text stars only when no image is found and Image Required is off.
        $pirStars = zen_image(DIR_WS_TEMPLATE_IMAGES . 'stars_' . $pirReview['rating'] . '.png', $pirRatingText);
        if (empty($pirStars)) {
            $pirStars = '<span class="productInfoReviewsStars" role="img" aria-label="' . zen_output_string_protected($pirRatingText) . '">' . str_repeat('&#9733;', $pirReview['rating']) . str_repeat('&#9734;', 5 - $pirReview['rating']) . '</span>';
        }
?>
        <div class="productInfoReviewsRating"><?= $pirStars ?></div>
<?php
    }
    if ($pirReview['title'] !== '') {
?>
        <h3 class="productInfoReviewsTitle"><?= zen_output_string_protected($pirReview['title']) ?></h3>
<?php
    }
    // No date (and no separating comma) for a missing or invalid date_added.
    $pirDate = ($pirReview['dateAdded'] === '') ? false : zen_date_short($pirReview['dateAdded']);
    $pirDateHtml = '';
    if ($pirDate !== false && $pirDate !== '') {
        $pirDateHtml = ', <time datetime="' . zen_output_string_protected(substr($pirReview['dateAdded'], 0, 10)) . '">' . zen_output_string_protected($pirDate) . '</time>';
    }
?>
        <p class="productInfoReviewsMeta">
            <?= sprintf(PRODUCT_INFO_REVIEWS_BY, zen_output_string_protected($pirReview['author'])) . $pirDateHtml ?>
        </p>
<?php
    if ($pirReview['excerpt'] !== '') {
?>
        <p class="productInfoReviewsText"><?= zen_output_string_protected($pirReview['excerpt']) ?></p>
<?php
    }
    if ($pirReview['isTruncated']) {
?>
        <p class="productInfoReviewsReadMore"><a href="<?= $pirReviewUrl ?>"><?= PRODUCT_INFO_REVIEWS_READ_MORE ?></a></p>
<?php
    }
?>
    </div>
<?php
}
?>
    <p class="productInfoReviewsLinks">
        <a class="productInfoReviewsReadAll" href="<?= zen_href_link(FILENAME_PRODUCT_REVIEWS, 'products_id=' . $pirProductsId) ?>"><?= sprintf(PRODUCT_INFO_REVIEWS_READ_ALL, $pirTotal) ?></a>
        <a class="productInfoReviewsWrite" href="<?= zen_href_link(FILENAME_PRODUCT_REVIEWS_WRITE, 'products_id=' . $pirProductsId) ?>"><?= PRODUCT_INFO_REVIEWS_WRITE ?></a>
    </p>
</div>
