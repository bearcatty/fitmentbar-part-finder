# FitmentBar - Year Make Model & Parts Finder for WooCommerce

A lightweight, GPLv2+ WordPress and WooCommerce companion plugin that embeds an off-server (`<50ms`) Year-Make-Model (YMM), OEM part-number cross-reference, Saved Garage, and Product-Page Fit Badge / Compatibility Table widget with **zero `wp_postmeta` bloat** and native **WooCommerce HPOS** compatibility.

- **Website & Free Sandbox**: [https://fitmentbar.com](https://fitmentbar.com)
- **Live 12-Industry Demos**: [https://fitmentbar.com/examples/](https://fitmentbar.com/examples/)
- **Free YMM & Fitment CSV Starter Templates**: [https://fitmentbar.com/tools/year-make-model-csv-template/](https://fitmentbar.com/tools/year-make-model-csv-template/)
- **WooCommerce Guide**: [https://fitmentbar.com/solutions/woocommerce-part-finder/](https://fitmentbar.com/solutions/woocommerce-part-finder/)

## Why this plugin exists

Traditional WordPress YMM plugins store tens of thousands of vehicle/model mappings inside `wp_postmeta` and run live AJAX MySQL queries on every dropdown click. That causes slow TTFB on large catalogs, HTTP 500 timeouts during CSV exports, theme CSS conflicts, and WooCommerce High-Performance Order Storage (HPOS) incompatibility warnings.

`fitmentbar-part-finder` avoids all four problems:

- **HPOS Ready**: Declares `custom_order_tables` compatibility via `FeaturesUtil::declare_compatibility()` and never reads or writes WooCommerce order tables or `wp_postmeta`.
- **Safe 200-Row Batched CSV Exporter**: Streams published WooCommerce products (`Name`, `SKU`, `Regular price`, `Short description`, `Categories`, `Permalink`) in 200-row batches with spreadsheet formula-injection protection (`=`, `+`, `-`, `@` neutralized) so large catalogs never hit PHP timeouts.
- **Sub-50ms Edge Lookup + Shadow DOM Isolation**: Loads the compiled compatibility index from FitmentBar's CDN so your WordPress database handles zero filter queries and your theme CSS cannot break the widget.
- **Supports 5 Fitment Topologies**: 2-level (`Brand -> Model`), 3-level (`Make -> Model -> Year`), 4-level (`Make -> Model -> Year -> Trim/Engine`), `OEM#` cross-reference search, Maintenance Kits & `Universal Fit` badges, and spec-driven filters (tires, bearings, belts, HVAC filters).
- **Automatic Product-Page Fit Badges & Compatibility Tables**: Optional toggles hook `woocommerce_single_product_summary` and `woocommerce_after_single_product_summary` using `$product->get_sku()` to show green "Confirmed Fit" / amber "Not Listed" badges and searchable "Fits These Models" tables.
- **5 Built-in Storefront Languages**: `en`, `de`, `ja`, `fr`, `es`.
- **Privacy-First Explicit Opt-In**: Zero external scripts or requests run upon activation until an administrator explicitly checks **External Service Consent** and saves a valid hosted Catalog ID (`cat_...`).

## Installation

1. Copy `fitmentbar-part-finder/` into `wp-content/plugins/` (or upload `fitmentbar-part-finder.zip` under **Plugins -> Add New -> Upload Plugin**).
2. Activate the plugin in WordPress Admin.
3. Open **WooCommerce -> FitmentBar** (or **Settings -> FitmentBar** on non-WooCommerce WordPress sites).
4. Click **Download WooCommerce Products CSV** to export your catalog safely in 200-row batches, then drop it into [fitmentbar.com/#sandbox](https://fitmentbar.com/#sandbox) (or paste your store URL) to publish a free hosted Catalog ID (`cat_...`).
5. Check **External Service Consent**, paste your Catalog ID, choose your layout/theme/language, and save.

## Usage

### Gutenberg Block
Insert the **FitmentBar Part Finder** block (`fitmentbar/part-finder`) on your Shop page, Homepage, or landing pages and pick Finder Bar, Product Fit Badge, or Compatibility Table in the block sidebar.

### Shortcode
Drop `[fitmentbar]` into any page, Elementor Shortcode widget, or theme template:

```text
[fitmentbar]
[fitmentbar layout="card" theme="dark" locale="de"]
[fitmentbar mode="badge" sku="HH164-32430"]
[fitmentbar mode="table" sku="HH164-32430"]
```

## Directory Structure

```text
fitmentbar-part-finder/
├── fitmentbar-part-finder.php   # Plugin bootstrap, HPOS declaration, catalog ID validator
├── includes/
│   ├── class-settings.php       # Settings API page, explicit consent opt-in, export button
│   ├── class-exporter.php       # 200-row batched WooCommerce CSV stream + formula sanitizer
│   └── class-frontend.php       # [fitmentbar] shortcode, Gutenberg block, auto PDP hooks
├── assets/
│   └── block.js                 # Vanilla unminified Gutenberg block registration
├── uninstall.php                # Removes plugin options cleanly on uninstall
└── readme.txt                   # WordPress.org directory readme & External Services disclosure
```

## External Services & Privacy

No external calls happen until a site administrator enables **External Service Consent** and saves a valid Catalog ID. Once enabled, pages rendering a FitmentBar widget load `https://fitmentbar.com/v1/embed.js` and fetch the merchant's public compiled catalog from `https://fitmentbar.com/api/catalog?id=<catalog_id>`. No WordPress user accounts, customer emails, or WooCommerce order records are sent.

- Privacy Policy: [https://fitmentbar.com/privacy/](https://fitmentbar.com/privacy/)
- Terms of Service: [https://fitmentbar.com/terms/](https://fitmentbar.com/terms/)

## License

GPLv2 or later. See [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html).
