<?php
/**
 * Plugin Name:       FitmentBar - Year Make Model & Parts Finder for WooCommerce
 * Plugin URI:        https://fitmentbar.com/solutions/woocommerce-part-finder/
 * Description:       Fast (<50ms) year make model & parts finder for WooCommerce. HPOS-ready fitment filter, OEM# lookup, product Fit Badges and batched CSV export.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            FitmentBar
 * Author URI:        https://fitmentbar.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fitmentbar-part-finder
 * WC requires at least: 7.0
 * WC tested up to:   9.5
 *
 * @package FitmentBar_Part_Finder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FITMENTBAR_PF_VERSION', '1.0.0' );
define( 'FITMENTBAR_PF_FILE', __FILE__ );
define( 'FITMENTBAR_PF_DIR', plugin_dir_path( __FILE__ ) );
define( 'FITMENTBAR_PF_URL', plugin_dir_url( __FILE__ ) );
define( 'FITMENTBAR_PF_OPTION_KEY', 'fitmentbar_pf_settings' );
define( 'FITMENTBAR_PF_EMBED_URL', 'https://fitmentbar.com/v1/embed.js' );
define( 'FITMENTBAR_PF_CATALOG_BASE', 'https://fitmentbar.com/api/catalog?id=' );

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 * FitmentBar never touches WooCommerce order or postmeta tables.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

require_once FITMENTBAR_PF_DIR . 'includes/class-settings.php';
require_once FITMENTBAR_PF_DIR . 'includes/class-exporter.php';
require_once FITMENTBAR_PF_DIR . 'includes/class-frontend.php';

/**
 * Return merged plugin settings with safe defaults.
 *
 * @return array
 */
function fitmentbar_pf_get_settings() {
	$defaults = array(
		'enable_external_embed' => 0,
		'catalog_id'            => '',
		'layout'                => 'compact',
		'theme'                 => 'light',
		'accent'                => '#0f766e',
		'locale'                => 'en',
		'auto_pdp_badge'        => 0,
		'auto_pdp_table'        => 0,
	);

	$saved = get_option( FITMENTBAR_PF_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Validate a FitmentBar hosted catalog ID (`cat_` + 12 lowercase hex chars).
 *
 * @param string $catalog_id Raw catalog ID.
 * @return string Sanitized valid catalog ID, or empty string if invalid.
 */
function fitmentbar_pf_sanitize_catalog_id( $catalog_id ) {
	$clean = strtolower( trim( sanitize_text_field( (string) $catalog_id ) ) );
	if ( preg_match( '/^cat_[a-f0-9]{12}$/', $clean ) ) {
		return $clean;
	}
	return '';
}

/**
 * Initialize plugin modules.
 */
function fitmentbar_pf_bootstrap() {
	$settings = new FitmentBar_PF_Settings();
	$settings->init();

	$exporter = new FitmentBar_PF_Exporter();
	$exporter->init();

	$frontend = new FitmentBar_PF_Frontend();
	$frontend->init();
}
add_action( 'plugins_loaded', 'fitmentbar_pf_bootstrap' );
