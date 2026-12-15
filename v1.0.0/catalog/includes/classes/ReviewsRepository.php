<?php
declare(strict_types=1);
/**
 * Product Info Reviews: database lookups.
 *
 * Only reviews that are approved (status = 1) and written in the customer's current language
 * are returned, as on the storefront's product_reviews page. Reviews of a disabled product
 * (products_status other than 1) are excluded too, unless the store's "Disabled Product Status
 * for Search Engines" setting (DISABLED_PRODUCTS_TRIGGER_HTTP200) is 'true': the product
 * information page then still displays a disabled product, together with its review count,
 * and the plugin follows that page.
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Zencart\Plugins\Catalog\ProductInfoReviews;

final class ReviewsRepository
{
    /**
     * @param ?bool $includeDisabledProducts true to also return reviews of disabled products;
     *        null (the default) follows the DISABLED_PRODUCTS_TRIGGER_HTTP200 setting.
     */
    public function __construct(private readonly \queryFactory $db, private ?bool $includeDisabledProducts = null)
    {
        $this->includeDisabledProducts ??= (zen_config('DISABLED_PRODUCTS_TRIGGER_HTTP200', 'false') === 'true');
    }

    /**
     * Returns ['total' => int, 'average' => float] for a product's approved reviews in a language.
     *
     * The total counts every such review; the average uses each rating clamped to 0-5, the range
     * the star images show, so an out-of-range stored value cannot skew it.
     */
    public function getSummary(int $productsId, int $languagesId): array
    {
        $sql =
            "SELECT COUNT(*) AS total, AVG(LEAST(GREATEST(r.reviews_rating, 0), 5)) AS average
               FROM " . TABLE_REVIEWS . " r
                    INNER JOIN " . TABLE_REVIEWS_DESCRIPTION . " rd
                        ON rd.reviews_id = r.reviews_id
                       AND rd.languages_id = :languagesId
                    INNER JOIN " . TABLE_PRODUCTS . " p
                        ON p.products_id = r.products_id
              WHERE r.products_id = :productsId
                AND r.status = 1" .
            $this->productStatusCondition();
        $sql = $this->db->bindVars($sql, ':productsId', $productsId, 'integer');
        $sql = $this->db->bindVars($sql, ':languagesId', $languagesId, 'integer');
        $result = $this->db->Execute($sql);

        return [
            'total' => (int)($result->fields['total'] ?? 0),
            'average' => (float)($result->fields['average'] ?? 0),
        ];
    }

    /**
     * Returns up to $limit of a product's most recent approved reviews in a language, newest first.
     *
     * @return list<array{id: int, author: string, rating: int, dateAdded: string, title: string, text: string}>
     */
    public function getRecent(int $productsId, int $languagesId, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }

        $sql =
            "SELECT r.reviews_id, r.customers_name, r.reviews_rating, r.date_added, rd.reviews_title, rd.reviews_text
               FROM " . TABLE_REVIEWS . " r
                    INNER JOIN " . TABLE_REVIEWS_DESCRIPTION . " rd
                        ON rd.reviews_id = r.reviews_id
                       AND rd.languages_id = :languagesId
                    INNER JOIN " . TABLE_PRODUCTS . " p
                        ON p.products_id = r.products_id
              WHERE r.products_id = :productsId
                AND r.status = 1" .
            $this->productStatusCondition() . "
              ORDER BY r.date_added DESC, r.reviews_id DESC
              LIMIT " . (int)$limit;
        $sql = $this->db->bindVars($sql, ':productsId', $productsId, 'integer');
        $sql = $this->db->bindVars($sql, ':languagesId', $languagesId, 'integer');

        $reviews = [];
        foreach ($this->db->Execute($sql) as $row) {
            $reviews[] = [
                'id' => (int)$row['reviews_id'],
                'author' => (string)$row['customers_name'],
                'rating' => ReviewFormatter::rating($row['reviews_rating']),
                'dateAdded' => (string)$row['date_added'],
                'title' => (string)($row['reviews_title'] ?? ''),
                'text' => (string)$row['reviews_text'],
            ];
        }

        return $reviews;
    }

    private function productStatusCondition(): string
    {
        return $this->includeDisabledProducts ? '' : "\n                AND p.products_status = 1";
    }
}
