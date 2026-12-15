<?php
declare(strict_types=1);
/**
 * Product Info Reviews: storefront observer.
 *
 * - NOTIFY_HTML_HEAD_END: links the plugin's stylesheet on product information pages.
 * - NOTIFY_PRODUCT_INFO_DISPLAY_DETAILS: when Placement is 'Details', appends the reviews
 *   block to the product details list (no template edits required).
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

use Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock;
use Zencart\Traits\InteractsWithPlugins;

class zcObserverProductInfoReviews extends base
{
    use InteractsWithPlugins;

    public const STYLESHEET = 'product_info_reviews.css';

    public function __construct()
    {
        if (!ReviewsBlock::isEnabled()) {
            return;
        }

        $this->detectZcPluginDetails(__DIR__);

        $this->attach($this, [
            'NOTIFY_HTML_HEAD_END',
            'NOTIFY_PRODUCT_INFO_DISPLAY_DETAILS',
        ]);
    }

    public function updateNotifyHtmlHeadEnd(&$class, $eventID, $current_page_base): void
    {
        $productsId = (int)($_GET['products_id'] ?? 0);
        if ($productsId < 1 || !is_string($current_page_base) || zen_get_info_page($productsId) !== $current_page_base) {
            return;
        }

        $this->linkCatalogStylesheet(self::STYLESHEET, $current_page_base);
    }

    public function updateNotifyProductInfoDisplayDetails(&$class, $eventID, $unused, &$additional_details): void
    {
        if (!is_array($additional_details)) {
            return;
        }

        $html = ReviewsBlock::html(ReviewsBlock::PLACEMENT_DETAILS);
        if ($html !== '') {
            $additional_details[] = $html;
        }
    }
}
