<?php
declare(strict_types=1);
/**
 * Installs and uninstalls the Product Info Reviews plugin through the admin Plugin Manager,
 * checking that its settings appear under Configuration > Product Info and are removed again.
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

namespace Tests\Plugins\ProductInfoReviews\FeatureAdmin;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\Database\TestDb;
use Tests\Support\Traits\PluginLocalTestConcerns;
use Tests\Support\zcInProcessFeatureTestCaseAdmin;

#[Group('serial')]
#[Group('custom-seeder')]
#[Group('plugin-filesystem')]
#[RunTestsInSeparateProcesses]
class ProductInfoReviewsPluginInstallTest extends zcInProcessFeatureTestCaseAdmin
{
    use PluginLocalTestConcerns;

    private const PLUGIN = 'ProductInfoReviews';
    private const VERSION = 'v1.0.0';
    private const KEYS = [
        'PRODUCT_INFO_REVIEWS_STATUS' => 'true',
        'PRODUCT_INFO_REVIEWS_MAX_DISPLAY' => '3',
        'PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH' => '200',
        'PRODUCT_INFO_REVIEWS_LOCATION' => 'Details',
    ];

    public function testInstallThroughPluginManagerThenUninstall(): void
    {
        $this->bootPluginLocalTest(__FILE__);
        $this->installCurrentPluginToFilesystem(__FILE__);
        $this->runCustomSeeder('StoreWizardSeeder');
        $this->submitAdminLogin([
            'admin_name' => 'Admin',
            'admin_pass' => 'password',
        ])->assertOk();

        $this->visitAdminCommand('plugin_manager')->assertOk()->assertSee('Product Info Reviews');

        // Install.
        $response = $this->visitAdminCommand('plugin_manager&page=1&colKey=' . self::PLUGIN . '&action=install')
            ->assertOk()
            ->assertSee('Shows the most recent approved customer reviews');
        $this->submitAdminForm($response, 'plugininstall')
            ->assertOk()
            ->assertSee('Version Installed:</strong> ' . self::VERSION);

        foreach (self::KEYS as $key => $default) {
            $this->assertSame($default, $this->getConfigurationSetting($key), $key);
        }
        $this->assertSame(
            '18',
            (string)TestDb::selectValue("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'PRODUCT_INFO_REVIEWS_STATUS'")
        );

        $this->visitAdminCommand('configuration&gID=18')
            ->assertOk()
            ->assertSee('Product Info Reviews: Enable')
            ->assertSee('Product Info Reviews: Number to Show')
            ->assertSee('Product Info Reviews: Excerpt Length')
            ->assertSee('Product Info Reviews: Placement');

        // Uninstall.
        $response = $this->visitAdminCommand('plugin_manager&page=1&colKey=' . self::PLUGIN . '&action=uninstall')
            ->assertOk()
            ->assertSee('Are you sure you want to uninstall this plugin?');
        $this->submitAdminForm($response, 'pluginuninstall')
            ->assertOk()
            ->assertSee('action=install');

        $remaining = TestDb::selectValue("SELECT COUNT(*) FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'PRODUCT\\_INFO\\_REVIEWS\\_%'");
        $this->assertSame(0, (int)$remaining);
        $this->assertSame(
            '0',
            (string)TestDb::selectValue('SELECT status FROM ' . TABLE_PLUGIN_CONTROL . ' WHERE unique_key = :key', [':key' => self::PLUGIN])
        );
    }

    public function testReinstallIsIdempotent(): void
    {
        $this->bootPluginLocalTest(__FILE__);
        $this->installCurrentPluginThroughInstaller(__FILE__);

        // A second run of the installer's steps (as an upgrade would do) must not duplicate rows.
        TestDb::update(TABLE_CONFIGURATION, ['configuration_value' => '7'], "configuration_key = 'PRODUCT_INFO_REVIEWS_MAX_DISPLAY'");
        global $db;
        require_once dirname(__DIR__, 2) . '/Installer/ScriptedInstaller.php';
        $installer = new class($db, new \Zencart\PluginSupport\PluginErrorContainer()) extends \ScriptedInstaller {
            public function runAgain(): bool
            {
                return (bool)$this->executeUpgrade('v1.0.0');
            }
        };
        $installer->setVersionDetails(['pluginKey' => self::PLUGIN, 'pluginDir' => dirname(__DIR__, 2) . '/', 'version' => self::VERSION, 'oldVersion' => 'v1.0.0']);
        $this->assertTrue($installer->runAgain());

        foreach (array_keys(self::KEYS) as $key) {
            $count = TestDb::selectValue('SELECT COUNT(*) FROM ' . TABLE_CONFIGURATION . ' WHERE configuration_key = :key', [':key' => $key]);
            $this->assertSame(1, (int)$count, $key);
        }
        // An existing value is kept.
        $this->assertSame('7', $this->getConfigurationSetting('PRODUCT_INFO_REVIEWS_MAX_DISPLAY'));
    }
}
