<?php
/**
 * Admin settings page for FitmentBar Part Finder.
 *
 * Enforces explicit opt-in consent before loading external FitmentBar assets
 * (WordPress.org Plugin Guidelines #6 and #7).
 *
 * @package FitmentBar_Part_Finder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles admin menu, Settings API registration, and option sanitization.
 */
class FitmentBar_PF_Settings {

	/**
	 * Register WordPress admin hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( FITMENTBAR_PF_FILE ),
			array( $this, 'add_settings_link' )
		);
	}

	/**
	 * Add settings shortcut on the Plugins list table.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_settings_link( $links ) {
		$url = class_exists( 'WooCommerce' )
			? admin_url( 'admin.php?page=fitmentbar-part-finder' )
			: admin_url( 'options-general.php?page=fitmentbar-part-finder' );

		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'fitmentbar-part-finder' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register admin page under WooCommerce (when active) or Settings.
	 *
	 * @return void
	 */
	public function register_menu() {
		if ( class_exists( 'WooCommerce' ) ) {
			add_submenu_page(
				'woocommerce',
				__( 'FitmentBar Part Finder', 'fitmentbar-part-finder' ),
				__( 'FitmentBar', 'fitmentbar-part-finder' ),
				'manage_woocommerce',
				'fitmentbar-part-finder',
				array( $this, 'render_page' )
			);
			return;
		}

		add_options_page(
			__( 'FitmentBar Part Finder', 'fitmentbar-part-finder' ),
			__( 'FitmentBar', 'fitmentbar-part-finder' ),
			'manage_options',
			'fitmentbar-part-finder',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register Settings API option group and sanitization callback.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'fitmentbar_pf_settings_group',
			FITMENTBAR_PF_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize and validate every setting strictly before persistence.
	 *
	 * @param mixed $raw Raw posted option array.
	 * @return array
	 */
	public function sanitize_settings( $raw ) {
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		$allowed_layouts = array( 'compact', 'card' );
		$allowed_themes  = array( 'light', 'dark' );
		$allowed_locales = array( 'en', 'de', 'ja', 'fr', 'es' );

		$raw_catalog_id = isset( $raw['catalog_id'] ) ? (string) $raw['catalog_id'] : '';
		$catalog_id     = fitmentbar_pf_sanitize_catalog_id( $raw_catalog_id );

		if ( '' !== trim( $raw_catalog_id ) && '' === $catalog_id ) {
			add_settings_error(
				FITMENTBAR_PF_OPTION_KEY,
				'fitmentbar_pf_invalid_catalog_id',
				__( 'Invalid Catalog ID. Expected format: cat_ followed by 12 lowercase hexadecimal characters (for example, cat_a1b2c3d4e5f6).', 'fitmentbar-part-finder' ),
				'error'
			);
		}

		$layout = isset( $raw['layout'] ) ? sanitize_key( $raw['layout'] ) : 'compact';
		if ( ! in_array( $layout, $allowed_layouts, true ) ) {
			$layout = 'compact';
		}

		$theme = isset( $raw['theme'] ) ? sanitize_key( $raw['theme'] ) : 'light';
		if ( ! in_array( $theme, $allowed_themes, true ) ) {
			$theme = 'light';
		}

		$locale = isset( $raw['locale'] ) ? sanitize_key( $raw['locale'] ) : 'en';
		if ( ! in_array( $locale, $allowed_locales, true ) ) {
			$locale = 'en';
		}

		$accent = isset( $raw['accent'] ) ? sanitize_hex_color( (string) $raw['accent'] ) : '';
		if ( empty( $accent ) ) {
			$accent = '#0f766e';
		}

		return array(
			'enable_external_embed' => ! empty( $raw['enable_external_embed'] ) ? 1 : 0,
			'catalog_id'            => $catalog_id,
			'layout'                => $layout,
			'theme'                 => $theme,
			'accent'                => $accent,
			'locale'                => $locale,
			'auto_pdp_badge'        => ! empty( $raw['auto_pdp_badge'] ) ? 1 : 0,
			'auto_pdp_table'        => ! empty( $raw['auto_pdp_table'] ) ? 1 : 0,
		);
	}

	/**
	 * Render the plugin settings and WooCommerce CSV export page.
	 *
	 * @return void
	 */
	public function render_page() {
		$required_cap = class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options';
		if ( ! current_user_can( $required_cap ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fitmentbar-part-finder' ) );
		}

		$settings = fitmentbar_pf_get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'FitmentBar - Year Make Model & Parts Finder', 'fitmentbar-part-finder' ); ?></h1>
			<p>
				<?php esc_html_e( 'Connect your hosted FitmentBar compatibility index to display an instant (<50ms) Make / Model / Year or OEM# part finder without slowing down your WordPress database.', 'fitmentbar-part-finder' ); ?>
			</p>

			<?php settings_errors( FITMENTBAR_PF_OPTION_KEY ); ?>

			<?php if ( class_exists( 'WooCommerce' ) && current_user_can( 'manage_woocommerce' ) ) : ?>
				<div class="card" style="max-width: 780px; margin-bottom: 20px; padding: 16px 20px;">
					<h2 style="margin-top: 0;"><?php esc_html_e( 'Step 1: Export Your WooCommerce Products CSV (Safe Batched Stream)', 'fitmentbar-part-finder' ); ?></h2>
					<p>
						<?php esc_html_e( 'Download a clean, spreadsheet-safe CSV of your published WooCommerce products (Name, SKU, Regular price, Short description, Categories, Permalink) streamed in 200-row batches so large catalogs never trigger PHP memory or timeout errors. Then upload it at fitmentbar.com to generate your free hosted Catalog ID.', 'fitmentbar-part-finder' ); ?>
					</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
						<input type="hidden" name="action" value="fitmentbar_pf_export_csv" />
						<?php wp_nonce_field( 'fitmentbar_pf_export_csv_action', 'fitmentbar_pf_export_nonce' ); ?>
						<?php submit_button( __( 'Download WooCommerce Products CSV', 'fitmentbar-part-finder' ), 'secondary', 'submit', false ); ?>
						<a class="button button-link" href="<?php echo esc_url( 'https://fitmentbar.com/#sandbox' ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Open FitmentBar Sandbox to Publish Catalog &rarr;', 'fitmentbar-part-finder' ); ?>
						</a>
					</form>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php" style="max-width: 780px;">
				<?php settings_fields( 'fitmentbar_pf_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'External Service Consent', 'fitmentbar-part-finder' ); ?></th>
							<td>
								<label for="fitmentbar_pf_enable_external_embed">
									<input
										type="checkbox"
										id="fitmentbar_pf_enable_external_embed"
										name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[enable_external_embed]"
										value="1"
										<?php checked( 1, (int) $settings['enable_external_embed'] ); ?>
									/>
									<?php esc_html_e( 'Allow this site to load the FitmentBar embed script and hosted catalog JSON from fitmentbar.com.', 'fitmentbar-part-finder' ); ?>
								</label>
								<p class="description">
									<?php
									printf(
										/* translators: 1: Privacy Policy link, 2: Terms of Service link */
										esc_html__( 'No external scripts or API calls run until you enable this checkbox and save a valid Catalog ID. Policies: %1$s | %2$s.', 'fitmentbar-part-finder' ),
										'<a href="' . esc_url( 'https://fitmentbar.com/privacy/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'fitmentbar-part-finder' ) . '</a>',
										'<a href="' . esc_url( 'https://fitmentbar.com/terms/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms of Service', 'fitmentbar-part-finder' ) . '</a>'
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="fitmentbar_pf_catalog_id"><?php esc_html_e( 'Hosted Catalog ID', 'fitmentbar-part-finder' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="fitmentbar_pf_catalog_id"
									name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[catalog_id]"
									value="<?php echo esc_attr( $settings['catalog_id'] ); ?>"
									placeholder="cat_a1b2c3d4e5f6"
									class="regular-text code"
									pattern="^cat_[a-f0-9]{12}$"
								/>
								<p class="description">
									<?php esc_html_e( 'Paste the catalog ID generated by FitmentBar (format: cat_ followed by 12 lowercase hex characters).', 'fitmentbar-part-finder' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="fitmentbar_pf_layout"><?php esc_html_e( 'Widget Layout', 'fitmentbar-part-finder' ); ?></label>
							</th>
							<td>
								<select id="fitmentbar_pf_layout" name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[layout]">
									<option value="compact" <?php selected( 'compact', $settings['layout'] ); ?>><?php esc_html_e( 'Compact Horizontal Bar', 'fitmentbar-part-finder' ); ?></option>
									<option value="card" <?php selected( 'card', $settings['layout'] ); ?>><?php esc_html_e( 'Full Card Layout', 'fitmentbar-part-finder' ); ?></option>
								</select>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="fitmentbar_pf_theme"><?php esc_html_e( 'Color Theme', 'fitmentbar-part-finder' ); ?></label>
							</th>
							<td>
								<select id="fitmentbar_pf_theme" name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[theme]">
									<option value="light" <?php selected( 'light', $settings['theme'] ); ?>><?php esc_html_e( 'Light', 'fitmentbar-part-finder' ); ?></option>
									<option value="dark" <?php selected( 'dark', $settings['theme'] ); ?>><?php esc_html_e( 'Dark', 'fitmentbar-part-finder' ); ?></option>
								</select>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="fitmentbar_pf_accent"><?php esc_html_e( 'Accent Color', 'fitmentbar-part-finder' ); ?></label>
							</th>
							<td>
								<input
									type="color"
									id="fitmentbar_pf_accent"
									name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[accent]"
									value="<?php echo esc_attr( $settings['accent'] ); ?>"
								/>
								<code style="margin-left: 8px;"><?php echo esc_html( $settings['accent'] ); ?></code>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="fitmentbar_pf_locale"><?php esc_html_e( 'Widget Language', 'fitmentbar-part-finder' ); ?></label>
							</th>
							<td>
								<select id="fitmentbar_pf_locale" name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[locale]">
									<option value="en" <?php selected( 'en', $settings['locale'] ); ?>>English (en)</option>
									<option value="de" <?php selected( 'de', $settings['locale'] ); ?>>Deutsch (de)</option>
									<option value="ja" <?php selected( 'ja', $settings['locale'] ); ?>>日本語 (ja)</option>
									<option value="fr" <?php selected( 'fr', $settings['locale'] ); ?>>Français (fr)</option>
									<option value="es" <?php selected( 'es', $settings['locale'] ); ?>>Español (es)</option>
								</select>
							</td>
						</tr>

						<?php if ( class_exists( 'WooCommerce' ) ) : ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'Automatic WooCommerce Product Pages', 'fitmentbar-part-finder' ); ?></th>
								<td>
									<fieldset>
										<label for="fitmentbar_pf_auto_pdp_badge" style="display: block; margin-bottom: 8px;">
											<input
												type="checkbox"
												id="fitmentbar_pf_auto_pdp_badge"
												name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[auto_pdp_badge]"
												value="1"
												<?php checked( 1, (int) $settings['auto_pdp_badge'] ); ?>
											/>
											<?php esc_html_e( 'Show "Confirmed Fit / Not Listed" badge automatically on single product pages (uses each product\'s SKU).', 'fitmentbar-part-finder' ); ?>
										</label>
										<label for="fitmentbar_pf_auto_pdp_table" style="display: block;">
											<input
												type="checkbox"
												id="fitmentbar_pf_auto_pdp_table"
												name="<?php echo esc_attr( FITMENTBAR_PF_OPTION_KEY ); ?>[auto_pdp_table]"
												value="1"
												<?php checked( 1, (int) $settings['auto_pdp_table'] ); ?>
											/>
											<?php esc_html_e( 'Show "Fits These Models" compatibility table automatically below the product summary.', 'fitmentbar-part-finder' ); ?>
										</label>
									</fieldset>
								</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>

				<?php submit_button( __( 'Save FitmentBar Settings', 'fitmentbar-part-finder' ) ); ?>
			</form>

			<div class="card" style="max-width: 780px; margin-top: 20px; padding: 16px 20px;">
				<h2 style="margin-top: 0;"><?php esc_html_e( 'Step 2: Display the Part Finder Bar Anywhere', 'fitmentbar-part-finder' ); ?></h2>
				<p><?php esc_html_e( 'Use the FitmentBar Part Finder block in the WordPress Block Editor (Gutenberg), or paste this shortcode into any page, Elementor shortcode widget, or header area:', 'fitmentbar-part-finder' ); ?></p>
				<p><code>[fitmentbar]</code></p>
				<p class="description">
					<?php esc_html_e( 'Optional overrides: [fitmentbar layout="card" theme="dark" locale="de"] or on a product page [fitmentbar mode="badge" sku="SKU-123"] / [fitmentbar mode="table" sku="SKU-123"].', 'fitmentbar-part-finder' ); ?>
				</p>
			</div>
		</div>
		<?php
	}
}
