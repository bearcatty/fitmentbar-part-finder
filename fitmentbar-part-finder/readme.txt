=== FitmentBar - Year Make Model & Parts Finder for WooCommerce ===
Contributors: fitmentbar
Tags: year make model, parts finder, woocommerce, fitment, compatibility
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast (<50ms) year make model & parts finder for WooCommerce. HPOS-ready fitment filter, OEM# lookup, product Fit Badges and batched CSV export.

== Description ==

**FitmentBar** adds a sub-50ms **Year Make Model (YMM) search**, **OEM part-number lookup**, and **compatibility filter** to your WooCommerce or WordPress store without bloating your MySQL database.

Standard WordPress YMM plugins query `wp_postmeta` on every dropdown click, stall on WooCommerce HPOS, or throw HTTP 500 timeouts when exporting large catalogs. FitmentBar compiles your fitment data into an off-server edge index so dropdown cascades load in under 50ms and never break your theme layout.

### Key Features

* **Zero Database Bloat & WooCommerce HPOS Ready**: Declares native `custom_order_tables` (HPOS) compatibility and writes zero rows to `wp_postmeta` or order tables.
* **5 Compatibility Topologies**: Classic 3-level Year / Make / Model, auto-collapsed 2-level Brand / Model, Maintenance Kits & Universal Fit parts, instant OEM# / Part# Cross-Reference search, and Spec-to-SKU filters (dimensions, tire sizes, bearings, belts).
* **Category Filter Pills & Saved Garage**: Shoppers filter matching parts by category in one click, and their selected machine stays saved across pages.
* **Automatic Product-Page Fit Badges & Compatibility Tables**: Enable one-click toggles to render a green "Confirmed Fit" / amber "Not Listed" badge and a searchable "Fits These Models" table on single WooCommerce product pages using each product's SKU.
* **Safe 200-Row Batched WooCommerce CSV Exporter**: Export published WooCommerce products (`Name, SKU, Regular price, Short description, Categories, Permalink`) in streamed 200-row batches with spreadsheet formula-injection protection so large catalogs never hit PHP timeouts.
* **Works With Messy Store Catalogs**: No clean ACES/PIES file required. Upload your WooCommerce CSV export or scan your store on FitmentBar to extract structured Brand, Model, Year, and OEM# rows automatically.
* **Gutenberg Block & Shortcode**: Drop the **FitmentBar Part Finder** block or `[fitmentbar]` shortcode onto your Shop page, Homepage, Elementor template, or landing pages.
* **5 Built-In Storefront Languages**: Native localized UI for English (`en`), German (`de`), Japanese (`ja`), French (`fr`), and Spanish (`es`).
* **Privacy-First Explicit Opt-In**: Zero external scripts or API calls run on activation until an administrator explicitly checks the consent box and saves a hosted Catalog ID.

### Supported Store Verticals & Use Cases

* **Automotive & Motorcycle Parts**: Year / Make / Model / Maintenance Kits, batteries, brake pads, and filters.
* **Marine Outboards & Boating**: Horsepower, engine series, impellers, head gaskets, and OEM part-number cross-references.
* **Compact Tractors, Lawn & Outdoor Power**: Kubota, Yanmar, Iseki, John Deere, and mower blades or belts.
* **Forklifts & Heavy Material Handling**: Make / Model / Series replacement parts without gating buyers behind quote forms.
* **Espresso Machines & Small Appliances**: 2-level Brand / Model lookup for E61, Gaggia, La Pavoni, and Rancilio gaskets or screens.
* **HVAC, Water & Air Filters**: Nominal filter sizes (`16x25x1`, `20x25x4`), fridge filters, and HEPA replacements.
* **Printer Ink & Toner Cartridges**: 2-level Printer Brand / Model search plus OEM cartridge cross-reference (`TN-760`, `CF258A`).
* **Industrial Bearings, Belts & Tires**: Spec-driven ISO bearing numbers (`6204-2RS`, `61801`), V-belt profiles, and metric tire sizes.

== External Services ==

This plugin connects to the external [FitmentBar](https://fitmentbar.com/) compatibility search service **only after a site administrator explicitly checks the External Service Consent box and saves a valid hosted Catalog ID** in plugin settings.

* **External endpoints used**:
  * `https://fitmentbar.com/v1/embed.js` loads the isolated storefront widget runtime on pages where a FitmentBar block, shortcode, or automatic product-page badge/table is rendered.
  * `https://fitmentbar.com/api/catalog?id=<catalog_id>` fetches the merchant's public, read-only compiled compatibility index (product names, models, SKUs, prices, and store product links) from FitmentBar's edge cache.
  * `https://fitmentbar.com/api/event` optionally records anonymized, non-PII missed-search model queries (only when a visitor voluntarily submits a missing model request inside the widget) so store owners can see unstocked demand.
* **Data transmitted**: Only the public Catalog ID (`cat_...`) configured by the administrator and, if a visitor explicitly submits a missed-model search, that non-personal model query string. No WordPress user accounts, customer emails, order records, or personal information are transmitted by this plugin.
* **Service Provider Policies**:
  * WooCommerce Guide: [https://fitmentbar.com/solutions/woocommerce-part-finder/](https://fitmentbar.com/solutions/woocommerce-part-finder/)
  * Privacy Policy: [https://fitmentbar.com/privacy/](https://fitmentbar.com/privacy/)
  * Terms of Service: [https://fitmentbar.com/terms/](https://fitmentbar.com/terms/)

== Installation ==

1. Upload the `fitmentbar-part-finder` folder to `/wp-content/plugins/` or install via **Plugins > Add New**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Open **WooCommerce > FitmentBar** (or **Settings > FitmentBar** on non-WooCommerce sites).
4. Click **Download WooCommerce Products CSV** to export your catalog in safe 200-row batches, then upload it on [fitmentbar.com](https://fitmentbar.com/#sandbox) to publish a free hosted Catalog ID (`cat_...`).
5. Check **External Service Consent**, paste your Catalog ID, choose your layout, theme, and language, and click **Save FitmentBar Settings**.
6. Add the **FitmentBar Part Finder** block or `[fitmentbar]` shortcode to any page, or enable automatic Product-Page Fit Badges and Compatibility Tables in settings.

== Frequently Asked Questions ==

= Does FitmentBar work with WooCommerce HPOS? =

Yes. FitmentBar declares native `custom_order_tables` (HPOS) compatibility and never queries or writes to WooCommerce order tables or `wp_postmeta`.

= Do I need a clean ACES/PIES spreadsheet to get started? =

No. Use the built-in batched CSV exporter to download your existing WooCommerce products and drop the file into FitmentBar's sandbox, which parses messy product titles and descriptions into structured compatibility rows automatically.

= Is there a free plan? =

Yes. FitmentBar includes a free tier (up to 250 fitment rows with unlimited storefront CDN lookups and a 1,500-row free sandbox) plus flat-rate paid tiers for larger catalogs (15,000 to 250,000 rows) with no visitor traffic surcharges. See [fitmentbar.com](https://fitmentbar.com/#pricing) for details.

= Does the plugin load external scripts before I configure it? =

No. Zero external scripts or API requests are made until an administrator explicitly enables External Service Consent and saves a valid Catalog ID.

= Can I override layout, theme, or mode per shortcode placement? =

Yes. Use shortcode attributes such as `[fitmentbar layout="card" theme="dark" locale="de"]`, `[fitmentbar mode="badge" sku="SKU-123"]`, or `[fitmentbar mode="table" sku="SKU-123"]`.

== Screenshots ==

1. Live storefront Year-Make-Model part finder bar with instant OEM# cross-reference and category filter pills.
2. Saved Garage chip with automatic product-page Confirmed Fit badge and searchable Fits These Models compatibility table.
3. WooCommerce admin settings screen featuring explicit opt-in consent, automatic product-page toggles, and the 200-row batched CSV exporter.
4. Responsive 390px mobile storefront view with zero horizontal overflow and isolated Shadow DOM styling.

== Changelog ==

= 1.0.0 =
* Initial release: WooCommerce HPOS compatibility, explicit opt-in FitmentBar embed integration, 200-row batched CSV exporter with formula neutralization, `[fitmentbar]` shortcode, Gutenberg block, 5 storefront languages, and automatic WooCommerce product-page Fit Badge and Compatibility Table hooks.

== Upgrade Notice ==

= 1.0.0 =
Initial release of FitmentBar - Year Make Model & Parts Finder for WooCommerce.
