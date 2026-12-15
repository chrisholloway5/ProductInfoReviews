<?php
declare(strict_types=1);
/**
 * Product Info Reviews: pure text helpers used to prepare review data for display.
 *
 * Every method returns plain text; callers must still escape it with
 * zen_output_string_protected() before sending it to the browser.
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Zencart\Plugins\Catalog\ProductInfoReviews;

final class ReviewFormatter
{
    public const ELLIPSIS = '...';

    /**
     * Returns the review's text as a single-line plain-text excerpt of at most $maxLength
     * characters (plus an ellipsis when shortened), broken at a word boundary where possible.
     * A $maxLength of 0 (or less) returns the whole text.
     */
    public static function excerpt(string $text, int $maxLength): string
    {
        $text = self::plainText($text);
        if ($maxLength <= 0 || mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $cut = mb_substr($text, 0, $maxLength);
        $lastSpace = mb_strrpos($cut, ' ');
        // Only back up to a word boundary when that keeps most of the allowed length.
        if ($lastSpace !== false && $lastSpace >= (int)floor($maxLength * 0.6)) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " \t\n\r\0\x0B.,;:!?-") . self::ELLIPSIS;
    }

    /**
     * Returns true when excerpt() would shorten the text.
     */
    public static function isTruncated(string $text, int $maxLength): bool
    {
        return $maxLength > 0 && mb_strlen(self::plainText($text)) > $maxLength;
    }

    /**
     * Strips any markup, decodes HTML entities (e.g. &amp; or &eacute;) to the characters
     * they stand for and collapses runs of whitespace (including line breaks) to single spaces.
     *
     * Decoding happens before any length is measured, so an excerpt never ends part-way through
     * an entity, and the template's escaping does not double-encode an already-encoded '&'.
     * Tags are stripped first so that an encoded '&lt;' in the text stays visible as '<'
     * instead of being taken for the start of a tag.
     */
    public static function plainText(string $text): string
    {
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * Clamps a stored rating to the 0-5 range used by the star images.
     */
    public static function rating(int|string|null $rating): int
    {
        return max(0, min(5, (int)$rating));
    }

    /**
     * Formats an average rating to one decimal place, e.g. 4.333 => '4.3'.
     */
    public static function average(float|string|null $average): string
    {
        return number_format(max(0.0, min(5.0, (float)$average)), 1);
    }
}
