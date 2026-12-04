# Zanders POC — Custom Shopware 6 Plugins Documentation

This document describes all custom Shopware 6 plugins created in `custom/plugins/` for the Zanders POC project: how to create/install/manage them, how to use them in Admin & Storefront, and the exact purpose of every file.

> **Note:** The storefront theme itself (`custom/apps/ZandersDesignTheme`) is a **Shopware App** (Twig, SCSS, `manifest.xml`, `theme.json`) rather than a PHP plugin. Whenever its Twig templates are modified in `APP_ENV=prod`, bump `<version>` in `custom/apps/ZandersDesignTheme/manifest.xml` and run `bin/console app:refresh -f ZandersDesignTheme && bin/console cache:clear`.

---

## Table of Contents

1. [Quick Reference: Plugin Lifecycle & Creation Guide](#1-quick-reference-plugin-lifecycle--creation-guide)
2. [CustomBackorder (`custom/backorder`)](#2-custombackorder-custombackorder)
3. [ZandersProductGrid (`zanders/product-grid`)](#3-zandersproductgrid-zandersproduct-grid)
4. [ZandersRelatedProductSlider (`zanders/related-product-slider`)](#4-zandersrelatedproductslider-zandersrelated-product-slider)

---

## 1. Quick Reference: Plugin Lifecycle & Creation Guide

### Installing, Updating & Building Plugins
Run these commands from the project root (`/var/www/html/zander-poc`):

```bash
# Discover plugins in custom/plugins/
bin/console plugin:refresh

# Install and activate a plugin
bin/console plugin:install --activate <PluginName>

# Update a plugin (runs new migrations and lifecycle update())
bin/console plugin:update <PluginName>

# Run database migrations manually if needed
bin/console database:migrate --all <PluginName>

# Compile Storefront SCSS/JS & clear cache
bin/console theme:compile && bin/console cache:clear

# If Administration JS/SCSS was modified (e.g. ZandersProductGrid CMS blocks/elements)
./bin/build-administration.sh
```

### How to Create a New Custom Plugin in This Project
1. **Scaffold via Shopware CLI** (recommended) or create manually under `custom/plugins/<MyPlugin>/`:
   ```bash
   bin/console plugin:create MyPluginName
   ```
2. **Required Core Files**:
   - `composer.json`: Sets `"type": "shopware-platform-plugin"`, PSR-4 autoload (`"MyPluginName\\": "src/"`), and `extra.shopware-plugin-class`.
   - `src/MyPluginName.php`: Extends `Shopware\Core\Framework\Plugin` (lifecycle hooks: `install()`, `update()`, `uninstall()`, `activate()`, `deactivate()`).
   - `src/Resources/config/services.xml`: Registers Symfony DI services, DAL entity definitions, event subscribers, cart processors/validators, CMS resolvers, and controllers.
3. **Optional Plugin Layers**:
   - `src/Resources/config/routes.yaml`: Loads attribute-routed controllers (`../../Storefront/**/*Controller.php`).
   - `src/Resources/config/config.xml`: Adds plugin configuration fields in Shopware Admin (`Extensions > My extensions > Configure`).
   - `src/Migration/Migration<timestamp><Name>.php`: Creates/alters custom database tables on install/update.
   - `src/Resources/views/storefront/...`: Twig template overrides or new partial templates.
   - `src/Resources/app/storefront/src/`: Custom Storefront JS plugins (`main.js` + `plugin/*.plugin.js`) and SCSS (`scss/base.scss`).
   - `src/Resources/app/administration/src/`: Custom Admin Vue/JS modules (e.g., CMS blocks/elements, custom login styling).
   - `src/Resources/snippet/`: Translation JSON files (`storefront.en-GB.json`, `storefront.de-DE.json`, etc.).
4. **Register & Activate**:
   ```bash
   bin/console plugin:refresh
   bin/console plugin:install --activate MyPluginName
   bin/console cache:clear
   ```

---

## 2. CustomBackorder (`custom/backorder`)

**Path:** `custom/plugins/CustomBackorder/`  
**Namespace:** `CustomBackorder\`  
**Plugin Class:** `CustomBackorder\CustomBackorder`

### Purpose
Enables configurable product-level backorders when stock is zero or insufficient:
- Supports **full backorders** and **mixed stock/backorder splitting** (physical stock + backordered quantity).
- Enforces **per-product backorder quantity limits** (`custom_backorder_limit`).
- Tracks per-order-line-item backorders in a dedicated `custom_backorder` database table.
- Automatically **allocates incoming stock oldest-first (FIFO)** when product stock is replenished.
- Automatically **cancels/releases open backorders** if an order is cancelled.

### How to Use
1. **Activate the plugin**:
   ```bash
   bin/console plugin:install --activate CustomBackorder
   ```
   On install, it creates the `custom_backorder` table and registers the `custom_backorder_set` ("Backorder Settings") custom field set on Products.
2. **Configure per Product in Admin** (`Catalogues > Products > Specifications > Custom fields > Backorder Settings`):
   - `custom_backorder_enabled` (bool): Enables backordering for the product.
   - `custom_backorder_message` (text): Optional custom message (defaults to `"Available on backorder"`).
   - `custom_backorder_expected_restock_at` (date): Expected restock date shown on line items.
   - `custom_backorder_limit` (int): Maximum backorderable quantity (blank = unlimited).
   - `custom_backorder_allow_mixed` (bool): Whether an order can combine available physical stock + backorder quantity.
3. **Storefront Behavior**:
   - Cart processor annotates line items with backorder split metadata (`quantity_physical`, `quantity_backordered`, restock date, message).
   - Cart validator prevents checkout if backorder limits are exceeded or mixed stock is disallowed.
   - Line-item Twig override displays backorder status/message on cart/checkout/order product rows.

### File-by-File Breakdown

| File | Role / What It Creates & Does |
| --- | --- |
| `composer.json` | Defines `custom/backorder` Shopware plugin metadata, PSR-4 autoloading (`CustomBackorder\` -> `src/`), and Shopware `~6.7.0` constraint. |
| `src/CustomBackorder.php` | Main plugin class. On `install()`/`update()`, creates the `custom_backorder_set` custom field set (`custom_backorder_enabled`, `custom_backorder_message`, `custom_backorder_expected_restock_at`, `custom_backorder_limit`, `custom_backorder_allow_mixed`) linked to `product`. On `uninstall()` (unless `keepUserData()`), removes custom fields and drops `custom_backorder`. |
| `src/Resources/config/services.xml` | Registers the DAL entity (`custom_backorder`), services, `BackorderCartProcessor` (`shopware.cart.processor`, priority `4500`), `BackorderCartValidator` (`shopware.cart.validator`), and the 3 event subscribers. |
| `src/Migration/Migration1732600000CreateCustomBackorderTable.php` | Creates the `custom_backorder` MySQL table (`id`, `order_id`, `order_version_id`, `order_line_item_id`, `order_line_item_version_id`, `product_id`, `product_version_id`, `quantity_ordered`, `quantity_physical`, `quantity_backordered`, `quantity_allocated`, `quantity_fulfilled`, `status`, `expected_restock_at`, timestamps, and indexes). |
| `src/Core/Content/Backorder/BackorderDefinition.php` | Shopware DAL `EntityDefinition` mapping the `custom_backorder` table to `BackorderEntity` and `BackorderCollection`. |
| `src/Core/Content/Backorder/BackorderEntity.php` | Typed PHP entity representing a single `custom_backorder` record. |
| `src/Core/Content/Backorder/BackorderCollection.php` | Typed `EntityCollection` for `BackorderEntity`. |
| `src/Service/BackorderCalculationResult.php` | Value object holding calculated physical vs. backordered split quantities and eligibility flags. |
| `src/Service/BackorderCalculator.php` | Pure calculation logic determining how much of a requested quantity comes from physical stock vs. backorder, respecting `custom_backorder_limit` and `custom_backorder_allow_mixed`. |
| `src/Service/BackorderManager.php` | DBAL persistence manager for creating, querying, updating, and cancelling records in `custom_backorder` and checking active open backorder totals. |
| `src/Service/BackorderAllocationService.php` | Handles stock replenishment: finds open `custom_backorder` rows for a product ordered oldest-first (`created_at ASC`) and allocates newly added stock to them. |
| `src/Core/Checkout/BackorderCartProcessor.php` | Cart processor (`priority: 4500`) that inspects cart line items and attaches backorder payload/extensions using `BackorderCalculator` and `BackorderManager`. |
| `src/Core/Checkout/BackorderCartValidator.php` | Cart validator (`shopware.cart.validator`) that blocks checkout with cart errors if backorder rules or limits are violated. |
| `src/Subscriber/OrderPlacedSubscriber.php` | Listens to order placement events and persists `custom_backorder` rows via `BackorderManager` for any backordered line items. |
| `src/Subscriber/OrderCancelledSubscriber.php` | Listens to order cancellation state transitions and marks associated `custom_backorder` rows as cancelled. |
| `src/Subscriber/StockUpdatedSubscriber.php` | Listens to product stock updates and triggers `BackorderAllocationService` to allocate newly available stock to open backorders FIFO. |
| `src/Resources/views/storefront/component/line-item/type/product.html.twig` | Extends Storefront product line-item template to render backorder badges, split counts, and expected restock dates in cart/checkout/order views. |
| `src/Resources/snippet/storefront.en-GB.json` | English Storefront translations for backorder labels, messages, and cart validation errors. |

---

## 3. ZandersProductGrid (`zanders/product-grid`)

**Path:** `custom/plugins/ZandersProductGrid/`  
**Namespace:** `ZandersProductGrid\`  
**Plugin Class:** `ZandersProductGrid\ZandersProductGrid`

### Purpose
Provides a full suite of Zanders storefront & CMS features:
1. **Zanders Product Grid CMS Block & Element**: Configurable responsive product grid (by Category or Dynamic Product Stream) with AJAX **"Load More"** and **Infinite Scroll** (`/widgets/cms/product-grid/{slotId}`).
2. **Firearms Finder & Ammo Finder AJAX Endpoint**: Powers the slide-out Firearms Finder and Ammo Finder drawers (`/widgets/zanders/finder/{type}`) with live category/manufacturer/property filtering and matching counts.
3. **Storefront Listing & Page Subscribers**:
   - `HideOutOfStockListingProcessor`: Filters out-of-stock products when the storefront "Hide Out of Stock" toggle is active.
   - `AlternativeProductsSubscriber`: Loads alternative/related products onto product detail pages.
   - `CategorySubcategoriesSubscriber`: Queries direct subcategories (with product counts) for category listing header strips.
   - `CartRecommendationsSubscriber`: Loads recommended products for the shopping cart page ("YOU MIGHT ALSO LIKE:").
4. **USD Currency Formatting**: Decorates Shopware's `CurrencyFormatter` (`UsdCurrencyFormatter`) so USD prices format cleanly.
5. **Custom Admin Login Styling**: Customizes the Shopware Administration login screen (`Resources/views/administration/index.html.twig` + banner image).

### How to Use
1. **CMS Product Grid** (Admin > `Content > Shopping Experiences`):
   - Drag the **Zanders Product Grid** block (`product-grid`) into a CMS layout section.
   - Configure the element: Title, Source (Category or Product Stream), Columns (Desktop/Tablet/Mobile), Items per page, and Load More vs. Infinite Scroll mode.
2. **Firearms / Ammo Finder**:
   - Included globally via `ZandersDesignTheme`'s `base.html.twig` (`product-finder.html.twig`), calling `GET /widgets/zanders/finder/firearms` or `/widgets/zanders/finder/ammo`.
3. **Cart Recommendations & Category Subcategory Strip**:
   - Automatically injected into Storefront page extensions (`CartPageLoadedEvent`, `NavigationPageLoadedEvent`, `ProductPageLoadedEvent`) and rendered by `ZandersDesignTheme` templates.

### File-by-File Breakdown

#### Core PHP, Controllers, Subscribers & Config
| File | Role / What It Creates & Does |
| --- | --- |
| `composer.json` | Defines `zanders/product-grid`, PSR-4 autoloading (`ZandersProductGrid\` -> `src/`), Shopware `~6.6.0 \|\| ~6.7.0`. |
| `src/ZandersProductGrid.php` | Main plugin class extending `Shopware\Core\Framework\Plugin`. |
| `src/Resources/config/routes.yaml` | Enables attribute routing for all controllers under `src/Storefront/**/*Controller.php`. |
| `src/Resources/config/services.xml` | Registers `ProductGridLoader`, `ProductGridCmsElementResolver` (`shopware.cms.data_resolver`), `ProductGridController`, `FinderController`, `HideOutOfStockListingProcessor` (`shopware.listing.processor`), the 3 page subscribers, and `UsdCurrencyFormatter` (decorating `CurrencyFormatter`). |
| `src/Core/Content/ProductGrid/ProductGridStruct.php` | `Struct` holding loaded grid products, pagination state (`page`, `total`, `hasMore`), and element config. |
| `src/Core/Content/ProductGrid/ProductGridLoader.php` | Loads products for a CMS slot by Category or `ProductStreamBuilder`, applying `ProductCloseoutFilterFactory` and pagination. |
| `src/Core/Content/Cms/DataResolver/ProductGridCmsElementResolver.php` | CMS DataResolver (`product-grid` element) that calls `ProductGridLoader` during CMS page rendering. |
| `src/Storefront/Controller/ProductGridController.php` | AJAX controller (`GET/POST /widgets/cms/product-grid/{slotId}`, route `widgets.cms.product-grid.load`) returning rendered product cards HTML + pagination JSON. |
| `src/Storefront/Controller/FinderController.php` | AJAX controller (`GET /widgets/zanders/finder/{type}` where `type` is `firearms\|ammo`, route `widgets.zanders.finder`) returning matching counts, manufacturers, and property filter options. |
| `src/Core/Content/Listing/HideOutOfStockListingProcessor.php` | Listing processor (`priority: 100`) that filters out-of-stock items when requested on product listings. |
| `src/Subscriber/AlternativeProductsSubscriber.php` | Subscribes to product page load to attach alternative/related products. |
| `src/Subscriber/CategorySubcategoriesSubscriber.php` | Uses DBAL to fetch child categories and active product counts for category pages. |
| `src/Subscriber/CartRecommendationsSubscriber.php` | Subscribes to cart page load to attach recommended products for the cart slider. |
| `src/Core/System/Currency/UsdCurrencyFormatter.php` | Decorates Shopware's `CurrencyFormatter` for consistent USD formatting. |

#### Storefront Templates, JS, SCSS & Snippets
| File | Role / What It Creates & Does |
| --- | --- |
| `src/Resources/views/storefront/block/cms-block-product-grid.html.twig` | Twig template for the `product-grid` CMS block wrapper. |
| `src/Resources/views/storefront/element/cms-element-product-grid.html.twig` | Main CMS element template rendering the grid header, initial product items, and Load More / Infinite Scroll trigger. |
| `src/Resources/views/storefront/element/cms-element-product-grid-items.html.twig` | Partial template rendering individual product cards (used both on initial load and by `ProductGridController` AJAX responses). |
| `src/Resources/app/storefront/src/main.js` | Registers the `ZandersProductGrid` Storefront JS plugin on `[data-zanders-product-grid]`. |
| `src/Resources/app/storefront/src/plugin/product-grid.plugin.js` | Handles Load More button clicks, IntersectionObserver infinite scroll, AJAX fetches, and DOM appending. |
| `src/Resources/app/storefront/src/scss/base.scss` | Storefront SCSS for `.zanders-product-grid`, responsive columns, header, and Load More button. |
| `src/Resources/snippet/storefront.en-GB.json` & `storefront.de-DE.json` | Storefront translations for grid UI labels (e.g., Load More, loading states). |

#### Administration (CMS Builder & Admin Login)
| File | Role / What It Creates & Does |
| --- | --- |
| `src/Resources/app/administration/src/main.js` | Admin entry point importing the `product-grid` CMS block and element modules. |
| `src/Resources/app/administration/src/module/sw-cms/blocks/commerce/product-grid/*` | Registers the `product-grid` CMS block in Shopware Admin (`index.js`, `component/`, `preview/`). |
| `src/Resources/app/administration/src/module/sw-cms/elements/product-grid/*` | Registers the `product-grid` CMS element in Shopware Admin (`index.js`, `component/`, `config/` form, `preview/`). |
| `src/Resources/app/administration/src/snippet/en-GB.json` & `de-DE.json` | Admin translations for CMS block/element labels and config fields. |
| `src/Resources/public/administration/*` | Pre-built Vite bundle (`zanders-product-grid.js`, `zanders-product-grid.css`, `.vite/manifest.json`) served by Shopware Admin. |
| `src/Resources/views/administration/index.html.twig` | Extends Admin base HTML to style the Shopware Admin login page (`.sw-login`) with Zanders branding. |
| `src/Resources/public/static/img/zanders-admin-banner.jpg` | Banner background image used on the customized Admin login screen. |

---

## 4. ZandersRelatedProductSlider (`zanders/related-product-slider`)

**Path:** `custom/plugins/ZandersRelatedProductSlider/`  
**Namespace:** `ZandersRelatedProductSlider\`  
**Plugin Class:** `ZandersRelatedProductSlider\ZandersRelatedProductSlider`

### Purpose
Adds a responsive **Related / Alternative Products Slider** to Product Detail Pages (PDP) with:
- Configurable title, product limit, autoplay, transition speed, and "Hide Out of Stock Items" toggle via Admin plugin config.
- Automatic fallback product discovery (loads same-category / manufacturer products if explicit cross-sellings are not configured), complete with review ratings.
- Smooth horizontal carousel navigation (prev/next arrows, keyboard/touch support, responsive breakpoints).

### How to Use
1. **Install & Activate**:
   ```bash
   bin/console plugin:install --activate ZandersRelatedProductSlider
   ```
2. **Configure in Admin** (`Extensions > My extensions > Zanders Related Product Slider > Configure`):
   - `active` (bool, default `true`): Enable/disable the slider.
   - `title` (text, default `RELATED PRODUCTS`): Section heading above the carousel.
   - `limit` (int, default `12`): Maximum number of products loaded.
   - `showStockToggle` (bool, default `true`): Show the `"Hide Out of Stock Items"` filter button.
   - `autoplay` (bool, default `false`), `autoplayTimeout` (int, default `4000` ms), `speed` (int, default `350` ms).
3. **Storefront Integration**:
   - `RelatedProductSubscriber` attaches `zandersRelatedProducts` (and legacy alias `zandersAlternativeProducts`) to `ProductPage`.
   - Rendered on the Product Detail Page via `@ZandersRelatedProductSlider/storefront/component/product/related-product-slider.html.twig` (included from `ZandersDesignTheme`'s `product-detail.html.twig`).

### File-by-File Breakdown

| File | Role / What It Creates & Does |
| --- | --- |
| `composer.json` | Defines `zanders/related-product-slider`, PSR-4 autoloading (`ZandersRelatedProductSlider\` -> `src/`), Shopware `~6.6.0 \|\| ~6.7.0`. |
| `README.md` | Plugin-level quick-start notes. |
| `src/ZandersRelatedProductSlider.php` | Main plugin class extending `Shopware\Core\Framework\Plugin`. |
| `src/Resources/config/config.xml` | Defines Admin plugin configuration fields (`active`, `title`, `limit`, `showStockToggle`, `autoplay`, `autoplayTimeout`, `speed`). |
| `src/Resources/config/services.xml` | Registers `RelatedProductSubscriber` (`kernel.event_subscriber`) with `sales_channel.product.repository`, `SystemConfigService`, and `ProductReviewLoader`. |
| `src/Subscriber/RelatedProductSubscriber.php` | Subscribes to `ProductPageLoadedEvent` (`priority: 10`). Loads related products + review ratings based on plugin config and attaches them as `zandersRelatedProducts` / `zandersAlternativeProducts` extensions on the page. |
| `src/Resources/views/storefront/component/product/related-product-slider.html.twig` | Storefront Twig template rendering the slider header, stock-filter toggle button, prev/next navigation arrows, and product cards track. |
| `src/Resources/app/storefront/src/main.js` | Registers the `ZandersRelatedProductSlider` Storefront JS plugin. |
| `src/Resources/app/storefront/src/plugin/related-product-slider.plugin.js` | Handles carousel sliding, prev/next arrow state, optional autoplay, and the "Hide Out of Stock Items" toggle filter. |
| `src/Resources/app/storefront/src/scss/base.scss` | Storefront SCSS styling the slider layout, navigation arrows, responsive card widths, and stock-filter button. |

