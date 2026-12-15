<?php
declare(strict_types=1);
/**
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Tests\Plugins\ProductInfoReviews\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\zcUnitTestCase;
use Zencart\Plugins\Catalog\ProductInfoReviews\ReviewFormatter;

#[Group('parallel-candidate')]
class ReviewFormatterTest extends zcUnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2) . '/catalog/includes/classes/ReviewFormatter.php';
    }

    public function testShortTextIsReturnedUnchanged(): void
    {
        $this->assertSame('Great product.', ReviewFormatter::excerpt('Great product.', 200));
        $this->assertFalse(ReviewFormatter::isTruncated('Great product.', 200));
    }

    public function testZeroLengthReturnsTheFullText(): void
    {
        $text = str_repeat('word ', 300);
        $this->assertSame(trim($text), ReviewFormatter::excerpt($text, 0));
        $this->assertFalse(ReviewFormatter::isTruncated($text, 0));
    }

    public function testLongTextIsCutAtAWordBoundaryWithEllipsis(): void
    {
        $text = 'The quick brown fox jumps over the lazy dog and keeps on running';
        $excerpt = ReviewFormatter::excerpt($text, 20);

        $this->assertSame('The quick brown fox...', $excerpt);
        $this->assertTrue(ReviewFormatter::isTruncated($text, 20));
    }

    public function testTextWithoutSpacesIsCutAtTheLimit(): void
    {
        $this->assertSame('abcdefghij...', ReviewFormatter::excerpt(str_repeat('abcdefghij', 5), 10));
    }

    public function testMultibyteTextIsNotSplitMidCharacter(): void
    {
        $excerpt = ReviewFormatter::excerpt('Ñandú ñandú ñandú ñandú', 8);

        $this->assertSame('Ñandú...', $excerpt);
        $this->assertTrue(mb_check_encoding($excerpt, 'UTF-8'));
    }

    public function testMarkupAndLineBreaksAreFlattened(): void
    {
        $this->assertSame(
            'Line one alert(1) line two',
            ReviewFormatter::plainText("<b>Line one</b>\r\n<script>alert(1)</script>\n\n  line two ")
        );
    }

    public function testExcerptDoesNotEscape(): void
    {
        // Escaping is the template's job (zen_output_string_protected); the excerpt stays plain text.
        $this->assertSame('Tom & Jerry "quoted"', ReviewFormatter::excerpt('Tom & Jerry "quoted"', 200));
    }

    public function testEntitiesAreDecodedBeforeMeasuringAndCutting(): void
    {
        // 'caf&eacute;' is 4 characters once decoded; the excerpt must never end inside an entity.
        $text = 'Caf&eacute; &amp; cr&egrave;me &mdash; tr&egrave;s bon, vraiment tr&egrave;s bon';
        $this->assertSame('Café & crème — très bon, vraiment très bon', ReviewFormatter::plainText($text));

        $excerpt = ReviewFormatter::excerpt($text, 14);
        $this->assertSame('Café & crème...', $excerpt);
        $this->assertTrue(ReviewFormatter::isTruncated($text, 14));
        $this->assertFalse(ReviewFormatter::isTruncated('Tom &amp; Jerry', 11));
    }

    public function testEncodedAmpersandIsNotLeftEncoded(): void
    {
        // The template escapes the excerpt once; a stored '&amp;' must reach it as a plain '&'.
        $this->assertSame('Tom & Jerry', ReviewFormatter::excerpt('Tom &amp; Jerry', 200));
        $this->assertSame("It's \"great\"", ReviewFormatter::excerpt('It&#039;s &quot;great&quot;', 200));
    }

    public function testEncodedLessThanSignIsKeptAsText(): void
    {
        $this->assertSame('I <3 this & that', ReviewFormatter::plainText('<p>I &lt;3 this &amp; that</p>'));
    }

    public function testNonBreakingSpacesCollapseLikeOtherWhitespace(): void
    {
        $this->assertSame('one two', ReviewFormatter::plainText('one&nbsp;&nbsp; two'));
    }

    #[DataProvider('ratingProvider')]
    public function testRatingIsClampedToZeroThroughFive(int|string|null $input, int $expected): void
    {
        $this->assertSame($expected, ReviewFormatter::rating($input));
    }

    public static function ratingProvider(): array
    {
        return [
            'null' => [null, 0],
            'negative' => [-3, 0],
            'string' => ['4', 4],
            'five' => [5, 5],
            'too high' => [9, 5],
        ];
    }

    public function testAverageIsFormattedToOneDecimal(): void
    {
        $this->assertSame('4.3', ReviewFormatter::average('4.3333'));
        $this->assertSame('5.0', ReviewFormatter::average(5));
        $this->assertSame('0.0', ReviewFormatter::average(null));
    }
}
