<?php
declare(strict_types=1);
/**
 * Product Info Reviews: installer.
 *
 * Adds the plugin's settings to Configuration > Product Info and removes them on uninstall.
 * Every step is idempotent, so the same code also serves upgrades.
 *
 * @copyright Copyright 2026 chrisholloway5
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    // Configuration > Product Info
    protected const CONFIGURATION_GROUP_ID = 18;

    public const CONFIGURATION_KEYS = [
        'PRODUCT_INFO_REVIEWS_STATUS',
        'PRODUCT_INFO_REVIEWS_MAX_DISPLAY',
        'PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH',
        'PRODUCT_INFO_REVIEWS_LOCATION',
    ];

    protected function executeInstall()
    {
        $this->addConfigurationKey('PRODUCT_INFO_REVIEWS_STATUS', [
            'configuration_title' => 'Product Info Reviews: Enable',
            'configuration_value' => 'true',
            'configuration_description' => 'Show the most recent approved reviews on the product information page?<br>Reviews are shown only for product types whose <em>Show Product Reviews Button</em> layout setting is on.',
            'configuration_group_id' => self::CONFIGURATION_GROUP_ID,
            'sort_order' => 1000,
            'set_function' => "zen_cfg_select_option(['true', 'false'], ",
        ]);

        $this->addConfigurationKey('PRODUCT_INFO_REVIEWS_MAX_DISPLAY', [
            'configuration_title' => 'Product Info Reviews: Number to Show',
            'configuration_value' => '3',
            'configuration_description' => 'How many of the most recent approved reviews to show on the product information page (1-20). Default: <b>3</b>',
            'configuration_group_id' => self::CONFIGURATION_GROUP_ID,
            'sort_order' => 1001,
            'val_function' => '{"error":"TEXT_PRODUCT_INFO_REVIEWS_ERROR_MAX_DISPLAY","id":"FILTER_VALIDATE_INT","options":{"options":{"min_range":1,"max_range":20}}}',
        ]);

        $this->addConfigurationKey('PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH', [
            'configuration_title' => 'Product Info Reviews: Excerpt Length',
            'configuration_value' => '200',
            'configuration_description' => 'Maximum number of characters of each review\'s text to show (0-5000). Use <b>0</b> to show the full text. Default: <b>200</b>',
            'configuration_group_id' => self::CONFIGURATION_GROUP_ID,
            'sort_order' => 1002,
            'val_function' => '{"error":"TEXT_PRODUCT_INFO_REVIEWS_ERROR_EXCERPT_LENGTH","id":"FILTER_VALIDATE_INT","options":{"options":{"min_range":0,"max_range":5000}}}',
        ]);

        $this->addConfigurationKey('PRODUCT_INFO_REVIEWS_LOCATION', [
            'configuration_title' => 'Product Info Reviews: Placement',
            'configuration_value' => 'Details',
            'configuration_description' => 'Where are the reviews shown?<br><b>Details</b>: automatically, at the end of the product details list (no template changes needed), for the Product - General, Product - Free Shipping, Document - General and Document - Product types. Music products (Product - Music) have their own details list, which offers no place to add it; stores selling them should use Template.<br><b>Template</b>: only where your template outputs <code>ReviewsBlock::html(\'Template\')</code>, for example in its copy of <code>tpl_product_info_display.php</code>, which every product type uses; see the plugin\'s README.md for the one-line snippet.',
            'configuration_group_id' => self::CONFIGURATION_GROUP_ID,
            'sort_order' => 1003,
            'set_function' => "zen_cfg_select_option(['Details', 'Template'], ",
        ]);

        return parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion)
    {
        // Installation is idempotent; re-running it adds any settings missing from an older version.
        $this->executeInstall();

        return parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        $this->deleteConfigurationKeys(self::CONFIGURATION_KEYS);

        return parent::executeUninstall();
    }
}
