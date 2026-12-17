<?php
/**
 * Streaming batched WooCommerce Product CSV Exporter.
 *
 * Exports published WooCommerce products in 200-row batches via WC_Product_Query
 * so large stores avoid PHP memory exhaustion and HTTP 500 timeouts.
 * Applies strict CSV formula-injection neutralization on every cell.
 *
 * @package FitmentBar_Part_Finder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Streams a FitmentBar-ready WooCommerce product CSV download.
 */
class FitmentBar_PF_Exporter {

	/**
	 * Batch size per WC_Product_Query page.
	 *
	 * @var int
	 */
	const BATCH_SIZE = 200;

	/**
	 * Register admin_post export handler.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_fitmentbar_pf_export_csv', array( $this, 'handle_export' ) );
	}

	/**
	 * Neutralize spreadsheet formula / DDE injection on any exported CSV cell.
	 *
	 * Prefixes cells whose first non-space character is =, +, -, @, tab, or CR
	 * with a single quote so Excel and Google Sheets treat them as literal text.
	 *
	 * @param mixed $value Raw cell value.
	 * @return string Safe CSV cell text.
	 */
	public static function sanitize_csv_cell( $value ) {
		$text = (string) $value;
		$text = str_replace( array( "\r\n", "\r", "\n" ), ' ', $text );
		$text = trim( $text );

		if ( '' === $text ) {
			return '';
		}

		$trimmed_left = ltrim( $text, " \t" );
		if ( '' !== $trimmed_left ) {
			$first = substr( $trimmed_left, 0, 1 );
			if ( in_array( $first, array( '=', '+', '-', '@' ), true ) ) {
				return "'" . $text;
			}
		}

		$raw_first = substr( $text, 0, 1 );
		if ( in_array( $raw_first, array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $text;
		}

		return $text;
	}

	/**
	 * Format an array of pre-sanitized values as a single RFC-4180 CSV line.
	 *
	 * Avoids direct PHP filesystem calls (fopen/fwrite/fclose) for strict
	 * WordPress.org Plugin Check compliance while streaming to HTTP output.
	 *
	 * @param array $cells Row cell values.
	 * @return string RFC-4180 formatted CSV line ending with CRLF.
	 */
	public static function format_csv_row( $cells ) {
		$encoded = array();
		foreach ( $cells as $cell ) {
			$safe      = self::sanitize_csv_cell( $cell );
			$encoded[] = '"' . str_replace( '"', '""', $safe ) . '"';
		}

		return implode( ',', $encoded ) . "\r\n";
	}

	/**
	 * Handle authenticated WooCommerce CSV export download request.
	 *
	 * @return void
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to export WooCommerce products.', 'fitmentbar-part-finder' ), 403 );
		}

		$nonce = isset( $_POST['fitmentbar_pf_export_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['fitmentbar_pf_export_nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'fitmentbar_pf_export_csv_action' ) ) {
			wp_die( esc_html__( 'Security verification failed. Please refresh the page and try again.', 'fitmentbar-part-finder' ), 403 );
		}

		if ( ! function_exists( 'wc_get_products' ) ) {
			wp_die( esc_html__( 'WooCommerce must be active to export products.', 'fitmentbar-part-finder' ), 400 );
		}

		$filename = 'fitmentbar-woocommerce-products-' . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		// UTF-8 BOM for clean Excel compatibility across EN/DE/JA/FR/ES stores.
		echo "\xEF\xBB\xBF";

		// Native WooCommerce headers recognized directly by FitmentBar's CSV auto-mapper.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text/csv attachment stream.
		echo self::format_csv_row(
			array(
				'Name',
				'SKU',
				'Regular price',
				'Short description',
				'Categories',
				'Permalink',
			)
		);

		$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
			? html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' )
			: '$';

		$page = 1;
		while ( true ) {
			$products = wc_get_products(
				array(
					'status'  => 'publish',
					'limit'   => self::BATCH_SIZE,
					'page'    => $page,
					'orderby' => 'ID',
					'order'   => 'ASC',
					'return'  => 'objects',
				)
			);

			if ( empty( $products ) || ! is_array( $products ) ) {
				break;
			}

			foreach ( $products as $product ) {
				if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
					continue;
				}

				$product_id = (int) $product->get_id();
				$name       = $product->get_name();
				$sku        = $product->get_sku();
				if ( '' === trim( (string) $sku ) ) {
					$sku = 'WC-' . $product_id;
				}

				$raw_price = $product->get_regular_price();
				if ( '' === (string) $raw_price ) {
					$raw_price = $product->get_price();
				}
				$formatted_price = '' !== (string) $raw_price ? ( $currency_symbol . $raw_price ) : '';

				$short_desc = wp_strip_all_tags( (string) $product->get_short_description() );
				if ( '' === trim( $short_desc ) ) {
					$short_desc = wp_strip_all_tags( (string) $product->get_description() );
				}
				if ( strlen( $short_desc ) > 500 ) {
					$short_desc = substr( $short_desc, 0, 500 );
				}

				$cat_names = array();
				$terms     = get_the_terms( $product_id, 'product_cat' );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						if ( isset( $term->name ) && 'uncategorized' !== strtolower( $term->name ) ) {
							$cat_names[] = $term->name;
						}
					}
				}
				$categories = implode( ', ', $cat_names );
				$permalink  = get_permalink( $product_id );

				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text/csv attachment stream, formula-sanitized.
				echo self::format_csv_row(
					array(
						$name,
						$sku,
						$formatted_price,
						$short_desc,
						$categories,
						$permalink,
					)
				);
			}

			// Flush batch to browser and free object cache between pages to prevent OOM.
			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
			if ( function_exists( 'flush' ) ) {
				flush();
			}

			if ( count( $products ) < self::BATCH_SIZE ) {
				break;
			}

			++$page;
		}

		exit;
	}
}
