<?php
/**
 * Frontend shortcode, Gutenberg block, script enqueue, and WooCommerce PDP hooks.
 *
 * Loads https://fitmentbar.com/v1/embed.js ONLY when the merchant has
 * explicitly opted in, saved a valid catalog_id, and a FitmentBar container
 * is rendered on the current page.
 *
 * @package FitmentBar_Part_Finder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders FitmentBar containers and conditionally enqueues the embed script.
 */
class FitmentBar_PF_Frontend {

	/**
	 * Register frontend, shortcode, block, and WooCommerce PDP hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_embed_script' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_shortcode( 'fitmentbar', array( $this, 'render_shortcode' ) );

		// Automatic WooCommerce single-product hooks (opt-in via settings).
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_auto_pdp_badge' ), 25 );
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'render_auto_pdp_table' ), 12 );
	}

	/**
	 * Register the FitmentBar embed script with defer strategy (enqueued only on demand).
	 *
	 * @return void
	 */
	public function register_embed_script() {
		$settings = fitmentbar_pf_get_settings();
		if ( empty( $settings['enable_external_embed'] ) ) {
			return;
		}

		wp_register_script(
			'fitmentbar-pf-embed',
			FITMENTBAR_PF_EMBED_URL,
			array(),
			FITMENTBAR_PF_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Register the lightweight Gutenberg block (`fitmentbar/part-finder`).
	 *
	 * @return void
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'fitmentbar-pf-block-editor',
			FITMENTBAR_PF_URL . 'assets/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			FITMENTBAR_PF_VERSION,
			true
		);

		register_block_type(
			'fitmentbar/part-finder',
			array(
				'api_version'     => 2,
				'editor_script'   => 'fitmentbar-pf-block-editor',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => array(
					'mode'      => array(
						'type'    => 'string',
						'default' => 'finder',
					),
					'catalogId' => array(
						'type'    => 'string',
						'default' => '',
					),
					'layout'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'theme'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'locale'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'sku'       => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Render callback for the Gutenberg block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		if ( ! is_array( $attributes ) ) {
			$attributes = array();
		}

		return $this->render_widget_html(
			array(
				'mode'       => isset( $attributes['mode'] ) ? $attributes['mode'] : 'finder',
				'catalog_id' => isset( $attributes['catalogId'] ) ? $attributes['catalogId'] : '',
				'layout'     => isset( $attributes['layout'] ) ? $attributes['layout'] : '',
				'theme'      => isset( $attributes['theme'] ) ? $attributes['theme'] : '',
				'locale'     => isset( $attributes['locale'] ) ? $attributes['locale'] : '',
				'sku'        => isset( $attributes['sku'] ) ? $attributes['sku'] : '',
			)
		);
	}

	/**
	 * Render callback for `[fitmentbar]` shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'mode'       => 'finder',
				'catalog_id' => '',
				'id'         => '',
				'layout'     => '',
				'theme'      => '',
				'accent'     => '',
				'locale'     => '',
				'sku'        => '',
			),
			$atts,
			'fitmentbar'
		);

		if ( '' === $atts['catalog_id'] && '' !== $atts['id'] ) {
			$atts['catalog_id'] = $atts['id'];
		}

		return $this->render_widget_html( $atts );
	}

	/**
	 * Auto-render the product-page Fit Badge on WooCommerce single product pages.
	 *
	 * @return void
	 */
	/**
	 * Allowed HTML tags and attributes for wp_kses() widget container output.
	 *
	 * @return array
	 */
	private static function allowed_widget_html() {
		return array(
			'div' => array(
				'class'            => true,
				'data-fitmentbar'  => true,
				'data-catalog-url' => true,
				'data-layout'      => true,
				'data-theme'       => true,
				'data-accent'      => true,
				'data-locale'      => true,
				'data-mode'        => true,
				'data-sku'         => true,
			),
		);
	}

	public function render_auto_pdp_badge() {
		$settings = fitmentbar_pf_get_settings();
		if ( empty( $settings['enable_external_embed'] ) || empty( $settings['auto_pdp_badge'] ) ) {
			return;
		}

		$sku = $this->get_current_wc_product_sku();
		if ( '' === $sku ) {
			return;
		}

		echo wp_kses(
			$this->render_widget_html(
				array(
					'mode' => 'badge',
					'sku'  => $sku,
				)
			),
			self::allowed_widget_html()
		);
	}

	/**
	 * Auto-render the product-page Compatibility Table below WooCommerce summary.
	 *
	 * @return void
	 */
	public function render_auto_pdp_table() {
		$settings = fitmentbar_pf_get_settings();
		if ( empty( $settings['enable_external_embed'] ) || empty( $settings['auto_pdp_table'] ) ) {
			return;
		}

		$sku = $this->get_current_wc_product_sku();
		if ( '' === $sku ) {
			return;
		}

		echo wp_kses(
			$this->render_widget_html(
				array(
					'mode' => 'table',
					'sku'  => $sku,
				)
			),
			self::allowed_widget_html()
		);
	}

	/**
	 * Safely read the current WooCommerce product SKU.
	 *
	 * @return string
	 */
	private function get_current_wc_product_sku() {
		global $product;

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_sku' ) ) {
			return '';
		}

		return sanitize_text_field( (string) $product->get_sku() );
	}

	/**
	 * Build sanitized, escaped container HTML and enqueue the deferred embed script.
	 *
	 * @param array $args Rendering options.
	 * @return string
	 */
	private function render_widget_html( $args ) {
		$settings = fitmentbar_pf_get_settings();

		// Guideline #7: never emit external script or container without explicit opt-in.
		if ( empty( $settings['enable_external_embed'] ) ) {
			return '';
		}

		$raw_catalog_id = ! empty( $args['catalog_id'] ) ? (string) $args['catalog_id'] : (string) $settings['catalog_id'];
		$catalog_id     = fitmentbar_pf_sanitize_catalog_id( $raw_catalog_id );
		if ( '' === $catalog_id ) {
			return '';
		}

		$allowed_modes   = array( 'finder', 'badge', 'table' );
		$allowed_layouts = array( 'compact', 'card' );
		$allowed_themes  = array( 'light', 'dark' );
		$allowed_locales = array( 'en', 'de', 'ja', 'fr', 'es' );

		$mode = isset( $args['mode'] ) ? sanitize_key( $args['mode'] ) : 'finder';
		if ( ! in_array( $mode, $allowed_modes, true ) ) {
			$mode = 'finder';
		}

		$layout = ! empty( $args['layout'] ) ? sanitize_key( $args['layout'] ) : $settings['layout'];
		if ( ! in_array( $layout, $allowed_layouts, true ) ) {
			$layout = 'compact';
		}

		$theme = ! empty( $args['theme'] ) ? sanitize_key( $args['theme'] ) : $settings['theme'];
		if ( ! in_array( $theme, $allowed_themes, true ) ) {
			$theme = 'light';
		}

		$locale = ! empty( $args['locale'] ) ? sanitize_key( $args['locale'] ) : $settings['locale'];
		if ( ! in_array( $locale, $allowed_locales, true ) ) {
			$locale = 'en';
		}

		$accent = ! empty( $args['accent'] ) ? sanitize_hex_color( (string) $args['accent'] ) : $settings['accent'];
		if ( empty( $accent ) ) {
			$accent = '#0f766e';
		}

		$sku = isset( $args['sku'] ) ? sanitize_text_field( (string) $args['sku'] ) : '';
		if ( '' === $sku && in_array( $mode, array( 'badge', 'table' ), true ) ) {
			$sku = $this->get_current_wc_product_sku();
		}
		if ( '' === $sku && in_array( $mode, array( 'badge', 'table' ), true ) ) {
			return '';
		}

		$catalog_url = FITMENTBAR_PF_CATALOG_BASE . $catalog_id;

		if ( ! wp_script_is( 'fitmentbar-pf-embed', 'registered' ) ) {
			$this->register_embed_script();
		}
		wp_enqueue_script( 'fitmentbar-pf-embed' );

		$html = '<div class="fitmentbar-pf-wrap" data-fitmentbar="1"'
			. ' data-catalog-url="' . esc_url( $catalog_url ) . '"'
			. ' data-layout="' . esc_attr( $layout ) . '"'
			. ' data-theme="' . esc_attr( $theme ) . '"'
			. ' data-accent="' . esc_attr( $accent ) . '"'
			. ' data-locale="' . esc_attr( $locale ) . '"';

		if ( 'finder' !== $mode ) {
			$html .= ' data-mode="' . esc_attr( $mode ) . '"';
			$html .= ' data-sku="' . esc_attr( $sku ) . '"';
		}

		$html .= '></div>';

		return $html;
	}
}
