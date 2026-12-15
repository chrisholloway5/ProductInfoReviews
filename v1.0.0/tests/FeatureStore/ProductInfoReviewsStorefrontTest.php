<?php
declare(strict_types=1);
/**
 * Storefront coverage for the Product Info Reviews plugin: rendering, review-selection rules,
 * escaping, configuration changes and both bundled storefront templates.
 *
 * Plugin Manager only writes plugin_control from the admin context, so this storefront test
 * registers the plugin with a direct plugin_control insert (test-only) and runs the plugin's own
 * ScriptedInstaller for its settings. The admin test covers the real Plugin Manager install/uninstall.
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Tests\Plugins\ProductInfoReviews\FeatureStore;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\Database\TestDb;
use Tests\Support\Traits\PluginLocalTestConcerns;
use Tests\Support\zcInProcessFeatureTestCaseStore;
use Zencart\PluginSupport\PluginErrorContainer;
use Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsRepository;

#[Group('serial')]
#[Group('plugin-filesystem')]
#[RunTestsInSeparateProcesses]
class ProductInfoReviewsStorefrontTest extends zcInProcessFeatureTestCaseStore
{
    use PluginLocalTestConcerns;

    private const PLUGIN = 'ProductInfoReviews';
    private const VERSION = 'v1.0.0';
    private const PRODUCT_ID = 2;            // Matrox G400 32MB in the demo data
    private const PRODUCT_WITHOUT_REVIEWS = 3;
    private const DEMO_PRODUCT_WITH_REVIEW = 19; // has one approved review in the demo data

    private array $pluginsEnabled = [];
    private ?string $originalTemplate = null;

    public function setUp(): void
    {
        parent::setUp();
        $this->bootPluginLocalTest(__FILE__);
        $this->ensurePluginInstallerRuntime();
        $this->enablePlugin(self::PLUGIN, self::VERSION);
        $this->runScriptedInstaller(true);

        TestDb::pdo()->exec('DELETE FROM ' . TABLE_REVIEWS_DESCRIPTION . ' WHERE reviews_id IN (SELECT reviews_id FROM ' . TABLE_REVIEWS . ' WHERE products_id = ' . self::PRODUCT_ID . ')');
        TestDb::pdo()->exec('DELETE FROM ' . TABLE_REVIEWS . ' WHERE products_id = ' . self::PRODUCT_ID);
        $this->seedReviews();
    }

    protected function tearDown(): void
    {
        if ($this->originalTemplate !== null) {
            TestDb::update(TABLE_TEMPLATE_SELECT, ['template_dir' => $this->originalTemplate], 'template_id = 1');
        }
        if ($this->pluginsEnabled !== []) {
            if (in_array(self::PLUGIN, $this->pluginsEnabled, true)) {
                $this->runScriptedInstaller(false);
            }
            foreach ($this->pluginsEnabled as $plugin) {
                $this->disablePlugin($plugin);
            }
        }
        parent::tearDown();
    }

    public function testInstallerAddsTheSettings(): void
    {
        $this->assertSame('true', $this->getConfigurationSetting('PRODUCT_INFO_REVIEWS_STATUS'));
        $this->assertSame('3', $this->getConfigurationSetting('PRODUCT_INFO_REVIEWS_MAX_DISPLAY'));
        $this->assertSame('200', $this->getConfigurationSetting('PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH'));
        $this->assertSame('Details', $this->getConfigurationSetting('PRODUCT_INFO_REVIEWS_LOCATION'));
    }

    public function testShowsRecentApprovedReviewsInTheCurrentLanguageOnResponsiveClassic(): void
    {
        $response = $this->visitProduct(self::PRODUCT_ID)->assertOk();

        $this->assertMostRecentReviewsShown($response->content);
    }

    public function testShowsReviewsOnTheEncapsulatedResponsiveClassicTemplate(): void
    {
        $this->enablePlugin('ResponsiveClassicPlugin', 'v1.0.0', 'template');
        $this->switchTemplate('responsive_classic_plugin');

        $response = $this->visitProduct(self::PRODUCT_ID)->assertOk();

        $this->assertStringContainsString('responsive_classic_plugin', $response->content);
        $this->assertMostRecentReviewsShown($response->content);
    }

    public function testDemoDataReviewIsShown(): void
    {
        $response = $this->visitProduct(self::DEMO_PRODUCT_WITH_REVIEW)->assertOk();

        $response->assertSee('id="productInfoReviews"')
            ->assertSee('Average rating: 5.0 of 5 (1 review)')
            ->assertSee('Read all reviews (1)')
            ->assertSee('This really is a very funny but old movie!');
    }

    public function testNumberToShowSettingIsApplied(): void
    {
        $this->setConfiguration('PRODUCT_INFO_REVIEWS_MAX_DISPLAY', '1');

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;

        $this->assertStringContainsString('Newest approved review', $content);
        $this->assertStringNotContainsString('Middle approved review', $content);
        $this->assertStringNotContainsString('Oldest approved review', $content);
        $this->assertStringContainsString('Read all reviews (3)', $content);
    }

    public function testExcerptLengthSettingIsApplied(): void
    {
        $this->setConfiguration('PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH', '0');
        $full = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;
        $this->assertStringContainsString('END-OF-LONG-REVIEW', $full);
        $this->assertStringNotContainsString('Read full review', $full);

        $this->setConfiguration('PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH', '40');
        $short = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;
        $this->assertStringNotContainsString('END-OF-LONG-REVIEW', $short);
        $this->assertStringContainsString('Read full review', $short);
        $this->assertStringContainsString('main_page=product_reviews_info', $short);
    }

    public function testDisablingThePluginSettingHidesTheBlock(): void
    {
        $this->setConfiguration('PRODUCT_INFO_REVIEWS_STATUS', 'false');

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;

        $this->assertStringNotContainsString('id="productInfoReviews"', $content);
        $this->assertStringNotContainsString('product_info_reviews.css', $content);
    }

    public function testTemplatePlacementDoesNotRenderAutomatically(): void
    {
        $this->setConfiguration('PRODUCT_INFO_REVIEWS_LOCATION', 'Template');

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;

        $this->assertStringNotContainsString('id="productInfoReviews"', $content);
        // The stylesheet is still linked so a template-placed block is styled.
        $this->assertStringContainsString('product_info_reviews.css', $content);
    }

    public function testProductTypeReviewsSwitchIsRespected(): void
    {
        TestDb::update(TABLE_PRODUCT_TYPE_LAYOUT, ['configuration_value' => '0'], "configuration_key = 'SHOW_PRODUCT_INFO_REVIEWS'");
        try {
            $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;
        } finally {
            TestDb::update(TABLE_PRODUCT_TYPE_LAYOUT, ['configuration_value' => '1'], "configuration_key = 'SHOW_PRODUCT_INFO_REVIEWS'");
        }

        $this->assertStringNotContainsString('id="productInfoReviews"', $content);
    }

    public function testProductWithoutReviewsShowsNoBlock(): void
    {
        $content = $this->visitProduct(self::PRODUCT_WITHOUT_REVIEWS)->assertOk()->content;

        $this->assertStringNotContainsString('id="productInfoReviews"', $content);
    }

    public function testUninstallRemovesTheSettingsAndTheBlock(): void
    {
        $this->runScriptedInstaller(false);
        $this->disablePlugin(self::PLUGIN);

        $count = TestDb::selectValue("SELECT COUNT(*) FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'PRODUCT\\_INFO\\_REVIEWS\\_%'");
        $this->assertSame(0, (int)$count);

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;
        $this->assertStringNotContainsString('id="productInfoReviews"', $content);
        $this->assertStringNotContainsString('product_info_reviews.css', $content);
    }

    public function testAttributeBreakingMarkupInTitleAndAuthorIsEscaped(): void
    {
        $payload = '"><img src=x onerror=alert(1)>';
        TestDb::update(TABLE_REVIEWS, ['customers_name' => $payload], 'products_id = ' . self::PRODUCT_ID);
        TestDb::pdo()->prepare(
            'UPDATE ' . TABLE_REVIEWS_DESCRIPTION . ' SET reviews_title = ? WHERE reviews_id IN (SELECT reviews_id FROM ' . TABLE_REVIEWS . ' WHERE products_id = ?)'
        )->execute([$payload, self::PRODUCT_ID]);

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;

        $this->assertStringContainsString('id="productInfoReviews"', $content);
        $escaped = '&quot;&gt;&lt;img src=x onerror=alert(1)&gt;';
        $this->assertStringContainsString('<h3 class="productInfoReviewsTitle">' . $escaped . '</h3>', $content);
        $this->assertStringContainsString('by ' . $escaped, $content);
        $this->assertStringNotContainsString('<img src=x onerror', $content);
    }

    public function testReviewsOfADisabledProductAreHidden(): void
    {
        global $db;

        TestDb::update(TABLE_PRODUCTS, ['products_status' => 0], 'products_id = ' . self::PRODUCT_ID);
        try {
            $this->setConfiguration('DISABLED_PRODUCTS_TRIGGER_HTTP200', 'false');
            $content = $this->visitProduct(self::PRODUCT_ID)->content;
            $this->assertStringNotContainsString('id="productInfoReviews"', $content);

            // The lookups themselves exclude a disabled product's reviews, wherever the block is placed.
            require_once dirname(__DIR__, 2) . '/catalog/includes/classes/ReviewFormatter.php';
            require_once dirname(__DIR__, 2) . '/catalog/includes/classes/ReviewsRepository.php';
            $repository = new ReviewsRepository($db, false);
            $this->assertSame(0, $repository->getSummary(self::PRODUCT_ID, 1)['total']);
            $this->assertSame([], $repository->getRecent(self::PRODUCT_ID, 1, 3));
            $this->assertSame(3, (new ReviewsRepository($db, true))->getSummary(self::PRODUCT_ID, 1)['total']);
        } finally {
            TestDb::update(TABLE_PRODUCTS, ['products_status' => 1], 'products_id = ' . self::PRODUCT_ID);
        }
    }

    public function testDisabledProductStillShowsReviewsWhenItsPageIsKeptAvailable(): void
    {
        // With "Disabled Product Status for Search Engines" on, core keeps showing the product
        // information page and its review count, so the block is shown there as well.
        TestDb::update(TABLE_PRODUCTS, ['products_status' => 0], 'products_id = ' . self::PRODUCT_ID);
        try {
            $this->setConfiguration('DISABLED_PRODUCTS_TRIGGER_HTTP200', 'true');
            $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;
        } finally {
            TestDb::update(TABLE_PRODUCTS, ['products_status' => 1], 'products_id = ' . self::PRODUCT_ID);
            $this->setConfiguration('DISABLED_PRODUCTS_TRIGGER_HTTP200', 'false');
        }

        $this->assertStringContainsString('id="productInfoReviews"', $content);
        $this->assertStringContainsString('Average rating: 4.0 of 5 (3 reviews)', $content);
    }

    public function testOutOfRangeRatingsAreClampedInTheAverage(): void
    {
        // 5, 4 and 3 plus a stored 99 (counted as 5): 17 / 4 = 4.25.
        $this->addReview('Out of range rating review', 'Odd rating.', 99, '-60 days', 1);

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;

        $this->assertStringContainsString('Average rating: 4.3 of 5 (4 reviews)', $content);
        $this->assertStringContainsString('Read all reviews (4)', $content);
    }

    public function testMissingDateAndEmptyTextAreLeftOut(): void
    {
        $this->setConfiguration('PRODUCT_INFO_REVIEWS_MAX_DISPLAY', '20');
        $this->addReview('Dateless empty review', '', 4, '-90 days', 1, 1, 'Dateless Person');
        TestDb::update(TABLE_REVIEWS, ['date_added' => '0001-01-01 00:00:00'], "customers_name = 'Dateless Person'");

        $content = $this->visitProduct(self::PRODUCT_ID)->assertOk()->content;

        $this->assertStringContainsString('Dateless empty review', $content);
        $this->assertMatchesRegularExpression('~by Dateless Person\s*</p>~', $content);
        $this->assertDoesNotMatchRegularExpression('~<p class="productInfoReviewsText">\s*</p>~', $content);
        // The other reviews still show their dates.
        $this->assertMatchesRegularExpression('~by Test Customer, <time datetime="\d{4}-\d{2}-\d{2}">~', $content);
    }

    private function assertMostRecentReviewsShown(string $content): void
    {
        $this->assertStringContainsString('id="productInfoReviews"', $content);
        $this->assertStringContainsString('product_info_reviews.css', $content);
        $this->assertStringContainsString('Customer Reviews', $content);
        $this->assertStringContainsString('Average rating: 4.0 of 5 (3 reviews)', $content);

        // Newest first.
        $newest = strpos($content, 'Newest approved review');
        $middle = strpos($content, 'Middle approved review');
        $oldest = strpos($content, 'Oldest approved review');
        $this->assertNotFalse($newest);
        $this->assertNotFalse($middle);
        $this->assertNotFalse($oldest);
        $this->assertLessThan($middle, $newest);
        $this->assertLessThan($oldest, $middle);

        // Unapproved and other-language reviews are excluded.
        $this->assertStringNotContainsString('Pending review', $content);
        $this->assertStringNotContainsString('Other language review', $content);

        // Customer-supplied values are escaped.
        $this->assertStringNotContainsString('<script>alert(', $content);
        $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt; &amp; Co', $content);
        $this->assertStringContainsString('5 of 5 Stars', $content);
        $this->assertStringContainsString('main_page=product_reviews&amp;products_id=' . self::PRODUCT_ID, $content);
        $this->assertStringContainsString('Read all reviews (3)', $content);
    }

    private function seedReviews(): void
    {
        $longText = '<script>alert("x")</script>Newest review text that keeps going for quite a while so that it is longer than a short excerpt END-OF-LONG-REVIEW';
        $this->addReview('Newest approved review', $longText, 5, '-1 day', 1, 1, '<b>Bold</b> & Co');
        $this->addReview('Middle approved review', 'Solid card.', 4, '-5 days', 1);
        $this->addReview('Oldest approved review', 'It works.', 3, '-30 days', 1);
        $this->addReview('Pending review', 'Not approved yet.', 1, 'now', 0);
        $this->addReview('Other language review', 'Only in another language.', 1, 'now', 1, 99);
    }

    private function addReview(string $title, string $text, int $rating, string $age, int $status, int $languageId = 1, string $author = 'Test Customer'): void
    {
        $reviewId = TestDb::insert(TABLE_REVIEWS, [
            'products_id' => self::PRODUCT_ID,
            'customers_id' => 0,
            'customers_name' => $author,
            'reviews_rating' => $rating,
            'date_added' => date('Y-m-d H:i:s', strtotime($age)),
            'status' => $status,
        ]);
        TestDb::insert(TABLE_REVIEWS_DESCRIPTION, [
            'reviews_id' => $reviewId,
            'languages_id' => $languageId,
            'reviews_title' => $title,
            'reviews_text' => $text,
        ]);
    }

    private function switchTemplate(string $templateDir): void
    {
        $this->originalTemplate ??= (string)TestDb::selectValue('SELECT template_dir FROM ' . TABLE_TEMPLATE_SELECT . ' WHERE template_id = 1');
        TestDb::update(TABLE_TEMPLATE_SELECT, ['template_dir' => $templateDir], 'template_id = 1');
    }

    private function enablePlugin(string $plugin, string $version, string $type = ''): void
    {
        $manifest = require ROOTCWD . 'zc_plugins/' . $plugin . '/' . $version . '/manifest.php';
        TestDb::insert(TABLE_PLUGIN_CONTROL, [
            'unique_key' => $plugin,
            'name' => $manifest['pluginName'],
            'description' => $manifest['pluginDescription'],
            'type' => $type,
            'managed' => 0,
            'status' => 1,
            'author' => $manifest['pluginAuthor'],
            'version' => $version,
            'zc_versions' => '*',
            'infs' => 1,
        ]);
        TestDb::insert(TABLE_PLUGIN_CONTROL_VERSIONS, [
            'unique_key' => $plugin,
            'version' => $version,
            'author' => $manifest['pluginAuthor'],
            'zc_versions' => '*',
            'infs' => 1,
        ]);
        $this->pluginsEnabled[] = $plugin;
    }

    private function disablePlugin(string $plugin): void
    {
        $pdo = TestDb::pdo();
        $pdo->prepare('DELETE FROM ' . TABLE_PLUGIN_CONTROL . ' WHERE unique_key = ?')->execute([$plugin]);
        $pdo->prepare('DELETE FROM ' . TABLE_PLUGIN_CONTROL_VERSIONS . ' WHERE unique_key = ?')->execute([$plugin]);
        $this->pluginsEnabled = array_values(array_diff($this->pluginsEnabled, [$plugin]));
    }

    private function runScriptedInstaller(bool $install): void
    {
        global $db;

        require_once dirname(__DIR__, 2) . '/Installer/ScriptedInstaller.php';

        /**
         * Runs the plugin's own install/uninstall steps. Core's post-uninstall housekeeping
         * (modules-cache refresh) needs the full admin bootstrap and is covered by the admin test.
         */
        $installer = new class($db, new PluginErrorContainer()) extends \ScriptedInstaller {
            public function run(bool $install): bool
            {
                return (bool)($install ? $this->executeInstall() : $this->executeUninstall());
            }
        };
        $installer->setVersionDetails([
            'pluginKey' => self::PLUGIN,
            'pluginDir' => dirname(__DIR__, 2) . '/',
            'version' => self::VERSION,
            'oldVersion' => null,
        ]);
        $this->assertTrue($installer->run($install));
    }
}
