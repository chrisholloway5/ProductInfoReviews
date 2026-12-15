# Product Info Reviews

Shows a product's most recent approved customer reviews directly on its product
information page, so shoppers no longer have to click through to the separate
reviews pages to read them.

For each review the block shows the star rating, title, author, date and an
excerpt of the text, with a "Read full review" link when the text was shortened.
Above the reviews it shows the average rating and review count; below them, links
to the full reviews list and to the "write a review" page.

- Version: v1.0.0
- Author: chrisholloway5
- Requires: Zen Cart 3.0 (encapsulated plugin, installed via Plugin Manager)
- Core files changed: none

## Installation

1. Copy the `ProductInfoReviews` folder into your store's `zc_plugins/` folder, so that
   you have `zc_plugins/ProductInfoReviews/v1.0.0/manifest.php`.
2. In the admin, go to **Modules > Plugin Manager**, select **Product Info Reviews**
   and click **Install**.
3. Visit a product that has approved reviews. The reviews appear at the end of the
   product details list (model, weight, stock, manufacturer). Music products need one
   template line instead; see "Choosing where the reviews appear".

## Configuration

Settings are added to **Configuration > Product Info**:

| Setting | Key | Default | Notes |
|---|---|---|---|
| Product Info Reviews: Enable | `PRODUCT_INFO_REVIEWS_STATUS` | `true` | Turns the block on or off. |
| Product Info Reviews: Number to Show | `PRODUCT_INFO_REVIEWS_MAX_DISPLAY` | `3` | 1 to 20 of the newest reviews. |
| Product Info Reviews: Excerpt Length | `PRODUCT_INFO_REVIEWS_EXCERPT_LENGTH` | `200` | 0 to 5000 characters of text per review; `0` shows the full text. |
| Product Info Reviews: Placement | `PRODUCT_INFO_REVIEWS_LOCATION` | `Details` | `Details` places the block automatically; `Template` shows it only where your template asks for it (see below). |

## Which reviews are shown

The plugin follows the same rules as the store's own reviews pages:

- only approved reviews (status on) are shown, so reviews waiting for approval never appear;
- only reviews written in the shopper's current language are shown and counted;
- reviews of a disabled product are not shown. If **Configuration > Stock > Disabled
  Product Status for Search Engines** is `true`, the store keeps showing a disabled
  product's information page, review count included, and the block is shown there too;
- nothing is shown for a product type whose **Show Product Reviews Button** layout
  setting (**Catalog > Product Types > Layout Settings**) is off;
- nothing is shown for a product with no approved reviews (the store's own
  "Write Review" button is still shown as usual).

Reviews are listed newest first.

## Choosing where the reviews appear

With **Placement** set to `Details` the block is added automatically, with no template
edits, through the `NOTIFY_PRODUCT_INFO_DISPLAY_DETAILS` notifier. That notifier is in
the shared product details list, `tpl_product_info_display_details.php`, which these
product types use:

- Product - General (`tpl_product_info_display.php`)
- Product - Free Shipping (`tpl_product_free_shipping_info_display.php`)
- Document - General (`tpl_document_general_info_display.php`)
- Document - Product (`tpl_document_product_info_display.php`)

**Product - Music** is the exception: it shows its own details list,
`tpl_product_music_info_display_details.php`, which has no notifier, so `Details`
placement shows nothing on music products. Stores that sell music products should set
**Placement** to `Template` and add the line below.

To use `Template` placement (for music products, or to put the block somewhere else,
for example under the product description), set **Placement** to `Template` and add
this line where the block should appear in your template's copy of
`tpl_product_info_display.php`:

```php
<?php if (class_exists('Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock')) { echo \Zencart\Plugins\Catalog\ProductInfoReviews\ReviewsBlock::html('Template'); } ?>
```

Every product type's `tpl_*_info_display.php` (including
`tpl_product_music_info_display.php`) loads `tpl_product_info_display.php`, so this one
line shows the block for every product type. If your template has its own copy of a
type's `tpl_*_info_display.php` that does not load `tpl_product_info_display.php`, add the
line to that file as well. Copy the file from `includes/templates/template_default/templates/`
or from your template's parent template if your template does not have its own copy yet.

The `class_exists()` check keeps the page working if the plugin is later disabled or
removed. The block is output at most once per page.

## Customizing the look

Overrides go in your template's own folder. For a classic template that is
`includes/templates/YOUR_TEMPLATE/`; for a template that is itself an encapsulated plugin
(such as `responsive_classic_plugin`) it is
`zc_plugins/TEMPLATE_PLUGIN/VERSION/catalog/includes/templates/YOUR_TEMPLATE/`.

- Markup: copy
  `catalog/includes/templates/default/templates/tpl_modules_product_info_reviews.php`
  to your template folder's `templates/` and edit the copy. Keep customer-supplied
  values (title, author, text) wrapped in `zen_output_string_protected()`.
- Styles: the plugin's `product_info_reviews.css` is loaded on product pages only. A file of
  the same name in your template folder's `css/` is loaded after it, so you can
  override any rule there.
- Text: all storefront wording is in
  `catalog/includes/languages/english/extra_definitions/lang.product_info_reviews.php`.
  To change the wording or translate it, copy that file to
  `includes/languages/LANGUAGE/extra_definitions/YOUR_TEMPLATE/lang.product_info_reviews.php`
  (for example `includes/languages/spanish/extra_definitions/responsive_classic/`) and edit
  the values. For an encapsulated template, the `includes/languages/...` path goes under
  that template plugin's `catalog/` folder instead. Do not put the copy directly in
  `includes/languages/LANGUAGE/extra_definitions/`: Zen Cart loads plugin definitions after
  that folder, so the plugin's English wording would override it.
- Stars: the template's `images/stars_N.png` images are used, as on the core reviews
  pages. A template without them uses its parent template's or `template_default`'s,
  which include them. Text stars are shown only if no star image is found at all and
  **Configuration > Images > Image Required** is off.

Tested with the `responsive_classic` template and the encapsulated
`responsive_classic_plugin` template.

## Uninstalling

In **Modules > Plugin Manager**, select **Product Info Reviews** and click **Uninstall**.
This removes the plugin's four configuration settings. Reviews themselves are never
changed by the plugin. If you added the `Template` placement line to your template, you
can leave it in place (it does nothing once the plugin is gone) or remove it.

## Tests

The tests are not needed on a live store and are not included in the release download;
they are kept in the plugin's source tree. Running them needs a Zen Cart 3.0 development
checkout with Composer's development dependencies installed and the demo data loaded.
They run with Zen Cart's test framework:

```bash
composer tests-plugin -- --plugin ProductInfoReviews
```

- `tests/Unit`: excerpt, entity-decoding, rating and average formatting, and how the
  current product is identified.
- `tests/FeatureStore`: rendering on product pages under both templates, approval and
  language rules, disabled products, out-of-range ratings, missing dates and text,
  escaping, each setting, the product-type switch, and uninstall.
- `tests/FeatureAdmin`: install and uninstall through Plugin Manager, settings on the
  Configuration > Product Info page, and idempotent re-install.

## License

GNU Public License V2.0, the same as Zen Cart.
