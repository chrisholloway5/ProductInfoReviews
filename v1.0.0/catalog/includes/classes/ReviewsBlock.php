<?php
declare(strict_types=1);
/**
 * Product Info Reviews: builds and renders the reviews block for the current product.
 *
 * The markup lives in tpl_modules_product_info_reviews.php, which a store's template can
 * override by placing a copy in includes/templates/YOUR_TEMPLATE/templates/.
 *
 * Templates that want to choose the block's position themselves set the plugin's
 * Placement setting to 'Template' and output:
 *
 *   <?php if (class_exists('Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock')) { echo \Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock::html('Template'); } ?>
 *
 * The class_exists() guard keeps that template working when the plugin is disabled or removed.
 * A template that already knows the product can pass it explicitly:
 * ReviewsBlock::html('Template', (int)$products_id_current).
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Zencart\Plugins\Catalog\ProductInfoReviews;

final class ReviewsBlock
{
    public const PLACEMENT_DETAILS = 'Details';
    public const PLACEMENT_TEMPLATE = 'Template';
    public const TEMPLATE_FILE = 'tpl_modules_product_info_reviews.php';

    private static bool $rendered = false;

    public static function isEnabled(): bool
    {
        return zen_config('PRODUCT_INFO_REVIEWS_STATUS', 'false') === 'true';
    }

    public static function placement(): string
    {
        return zen_config('PRODUCT_INFO_REVIEWS_LOCATION', self::PLACEMENT_DETAILS) === self::PLACEMENT_TEMPLATE
            ? self::PLACEMENT_TEMPLATE
            : self::PLACEMENT_DETAILS;
    }

    /**
     * Returns the block's HTML for a product, or an empty string when the block is disabled,
     * configured for another placement, already output on this page, or the product has no
     * approved reviews in the current language.
     *
     * $productsId defaults to the product whose information page is being displayed.
     */
    public static function html(string $placement = self::PLACEMENT_TEMPLATE, int $productsId = 0): string
    {
        if (self::$rendered || !self::isEnabled() || $placement !== self::placement()) {
            return '';
        }

        $data = self::build($productsId > 0 ? $productsId : self::currentProductId());
        if ($data === null) {
            return '';
        }

        self::$rendered = true;

        return self::render($data);
    }

    /**
     * Collects the data the template needs, or null when nothing should be shown.
     */
    public static function build(int $productsId): ?array
    {
        global $db;

        if ($productsId < 1 || zen_get_show_product_switch($productsId, 'reviews') !== '1') {
            return null;
        }

        $languagesId = (int)($_SESSION['languages_id'] ?? 0);
        $repository = new ReviewsRepository($db);
        $summary = $repository->getSummary($productsId, $languagesId);
        if ($summary['total'] === 0) {
            return null;
        }

        $maxDisplay = max(1, min(20, (int)zen_config('PRODUCT_INFO_REVIEWS_MAX_DISPLAY', 3)));
        $excerptLength = max(0, (int)zen_config('PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH', 200));

        $reviews = [];
        foreach ($repository->getRecent($productsId, $languagesId, $maxDisplay) as $review) {
            $review['excerpt'] = ReviewFormatter::excerpt($review['text'], $excerptLength);
            $review['isTruncated'] = ReviewFormatter::isTruncated($review['text'], $excerptLength);
            $reviews[] = $review;
        }

        return [
            'productsId' => $productsId,
            'total' => $summary['total'],
            'average' => ReviewFormatter::average($summary['average']),
            'reviews' => $reviews,
        ];
    }

    private static function render(array $productInfoReviews): string
    {
        global $template, $current_page_base;

        $directory = $template->get_template_dir(self::TEMPLATE_FILE, DIR_WS_TEMPLATE, (string)$current_page_base, 'templates');
        $file = $directory . '/' . self::TEMPLATE_FILE;
        if (!is_file($file)) {
            return '';
        }

        ob_start();
        require $file;

        return (string)ob_get_clean();
    }

    /**
     * The product whose information page is being displayed: the page's $products_id_current
     * (set by every product-info page module from the request), else the request's products_id.
     *
     * The shared $product_info global is deliberately not used: modules such as the
     * also-purchased and featured-products centerboxes reassign it to other products while
     * building their own lists.
     */
    public static function currentProductId(): int
    {
        $productsId = (int)($GLOBALS['products_id_current'] ?? 0);
        if ($productsId > 0) {
            return $productsId;
        }

        return (int)($_GET['products_id'] ?? 0);
    }
}
