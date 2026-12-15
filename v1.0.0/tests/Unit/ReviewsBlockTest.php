<?php
declare(strict_types=1);
/**
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Tests\Plugins\ProductInfoReviews\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\zcUnitTestCase;
use Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock;

#[Group('parallel-candidate')]
#[RunTestsInSeparateProcesses]
class ReviewsBlockTest extends zcUnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2) . '/catalog/includes/classes/ReviewsBlock.php';
    }

    public function testCurrentProductIgnoresAReassignedProductInfoGlobal(): void
    {
        $_GET['products_id'] = '2';
        $GLOBALS['products_id_current'] = 2;
        // Centerbox modules such as also_purchased_products reassign $product_info to other products.
        $GLOBALS['product_info'] = new class {
            public function getID(): int
            {
                return 27;
            }
        };

        $this->assertSame(2, ReviewsBlock::currentProductId());
    }

    public function testCurrentProductFallsBackToTheRequest(): void
    {
        unset($GLOBALS['products_id_current']);
        $_GET['products_id'] = '5:0a1b2c3d4e5f';
        $GLOBALS['product_info'] = new class {
            public function getID(): int
            {
                return 27;
            }
        };

        $this->assertSame(5, ReviewsBlock::currentProductId());
    }

    public function testNoProductResolvesToZero(): void
    {
        unset($GLOBALS['products_id_current'], $_GET['products_id']);

        $this->assertSame(0, ReviewsBlock::currentProductId());
    }
}
