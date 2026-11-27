<?php
/**
 * Admin settings page for ForgeHub Free Shipping Bar.
 *
 * @package ForgeHub_Free_Shipping_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_FSB_Admin
 */
class WPFH_FSB_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_FSB_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_FSB_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register Settings > Free Shipping Bar menu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub Free Shipping Bar', 'forgehub-free-shipping-bar' ),
			__( 'Free Shipping Bar', 'forgehub-free-shipping-bar' ),
			'manage_options',
			'forgehub-free-shipping-bar',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS & JS on our settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_forgehub-free-shipping-bar' !== $hook_suffix ) {
			return;
		}

		$css_file = WPFH_FSB_PATH . 'assets/css/admin.css';
		$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_FSB_VERSION;
		wp_enqueue_style( 'wpfh-fsb-admin', WPFH_FSB_URL . 'assets/css/admin.css', array(), $css_ver );

		$front_css = WPFH_FSB_PATH . 'assets/css/frontend.css';
		$front_ver = file_exists( $front_css ) ? (string) filemtime( $front_css ) : WPFH_FSB_VERSION;
		wp_enqueue_style( 'wpfh-fsb-frontend', WPFH_FSB_URL . 'assets/css/frontend.css', array(), $front_ver );

		$js_file = WPFH_FSB_PATH . 'assets/js/admin.js';
		$js_ver  = file_exists( $js_file ) ? (string) filemtime( $js_file ) : WPFH_FSB_VERSION;
		wp_enqueue_script( 'wpfh-fsb-admin', WPFH_FSB_URL . 'assets/js/admin.js', array(), $js_ver, true );
	}

	/**
	 * Handle settings form submission with nonce and capability check.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! isset( $_POST['wpfh_fsb_save_settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'wpfh_fsb_settings_nonce', 'wpfh_fsb_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw   = isset( $_POST['wpfh_fsb'] ) && is_array( $_POST['wpfh_fsb'] ) ? wp_unslash( $_POST['wpfh_fsb'] ) : array();
		$clean = WPFH_FSB_Settings::sanitize( $raw );
		update_option( WPFH_FSB_Settings::OPTION_NAME, $clean );

		/**
		 * Allow Pro module to save its settings on the same form submit.
		 *
		 * @param array $post_data Full POST payload.
		 */
		do_action( 'wpfh_fsb_save_pro_settings', $_POST );

		$nudge = WPFH_Free_Shipping_Bar::get_instance()->get_review_nudge();
		if ( $nudge ) {
			$nudge->record_success();
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'forgehub-free-shipping-bar',
					'updated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render the admin settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s            = WPFH_FSB_Settings::get_all();
		$is_pro       = wpfh_fsb_is_pro();
		$woo_active   = WPFH_FSB_Engine::is_woocommerce_active();
		$preview_html = WPFH_FSB_Engine::get_instance()->get_bar_html( 'preview', round( $s['threshold'] * 0.65, 2 ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved_flag   = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		?>
		<div class="wrap wpfh-fsb-wrap">
			<div class="wpfh-fsb-topbar">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Free Shipping Bar', 'forgehub-free-shipping-bar' ); ?></h1>
					<p class="wpfh-fsb-subtitle"><?php esc_html_e( 'Boost average order value with a fast, customizable WooCommerce free shipping progress bar.', 'forgehub-free-shipping-bar' ); ?></p>
				</div>
				<div class="wpfh-fsb-badges">
					<span class="wpfh-fsb-badge"><?php echo esc_html( 'v' . WPFH_FSB_VERSION ); ?></span>
					<span class="wpfh-fsb-badge wpfh-fsb-badge-mode"><?php echo $is_pro ? esc_html__( 'Pro Active', 'forgehub-free-shipping-bar' ) : esc_html__( 'Free Edition', 'forgehub-free-shipping-bar' ); ?></span>
				</div>
			</div>

			<?php if ( ! $woo_active ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'WooCommerce is not currently active. Activate WooCommerce to display the free shipping progress bar on your store.', 'forgehub-free-shipping-bar' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $saved_flag ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Free Shipping Bar settings saved.', 'forgehub-free-shipping-bar' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="wpfh-fsb-card wpfh-fsb-preview-card">
				<h2><?php esc_html_e( 'Live Bar Preview (65% of Threshold)', 'forgehub-free-shipping-bar' ); ?></h2>
				<div id="wpfh-fsb-live-preview">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_bar_html().
					echo $preview_html;
					?>
				</div>
			</div>

			<form method="post" action="">
				<?php wp_nonce_field( 'wpfh_fsb_settings_nonce', 'wpfh_fsb_nonce' ); ?>
				<input type="hidden" name="wpfh_fsb_save_settings" value="1" />

				<div class="wpfh-fsb-grid">
					<div class="wpfh-fsb-card">
						<h2><?php esc_html_e( 'Threshold & Messages', 'forgehub-free-shipping-bar' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable Progress Bar', 'forgehub-free-shipping-bar' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="wpfh_fsb[enabled]" value="1" <?php checked( 1, (int) $s['enabled'] ); ?> />
										<?php esc_html_e( 'Display the free shipping progress bar on the WooCommerce Cart page', 'forgehub-free-shipping-bar' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-threshold"><?php esc_html_e( 'Free Shipping Threshold', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td>
									<input type="number" step="0.01" min="0.01" id="wpfh-fsb-threshold" name="wpfh_fsb[threshold]" value="<?php echo esc_attr( (string) $s['threshold'] ); ?>" class="regular-text" />
									<p class="description"><?php esc_html_e( 'Minimum cart amount required to unlock free shipping. Shortcode: [wpfh_free_shipping_bar]', 'forgehub-free-shipping-bar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Subtotal Calculation', 'forgehub-free-shipping-bar' ); ?></th>
								<td>
									<label style="display:block;margin-bottom:6px;">
										<input type="checkbox" name="wpfh_fsb[include_tax]" value="1" <?php checked( 1, (int) $s['include_tax'] ); ?> />
										<?php esc_html_e( 'Include cart taxes when calculating progress', 'forgehub-free-shipping-bar' ); ?>
									</label>
									<label style="display:block;">
										<input type="checkbox" name="wpfh_fsb[after_discount]" value="1" <?php checked( 1, (int) $s['after_discount'] ); ?> />
										<?php esc_html_e( 'Calculate after coupon discounts', 'forgehub-free-shipping-bar' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-initial-msg"><?php esc_html_e( 'Initial Message (Empty Cart)', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td>
									<input type="text" id="wpfh-fsb-initial-msg" name="wpfh_fsb[initial_message]" value="<?php echo esc_attr( $s['initial_message'] ); ?>" class="large-text" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-progress-msg"><?php esc_html_e( 'In-Progress Message', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td>
									<input type="text" id="wpfh-fsb-progress-msg" name="wpfh_fsb[progress_message]" value="<?php echo esc_attr( $s['progress_message'] ); ?>" class="large-text" />
									<p class="description"><?php esc_html_e( 'Use {amount} for remaining amount and {threshold} for target amount.', 'forgehub-free-shipping-bar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-unlocked-msg"><?php esc_html_e( 'Unlocked Message (100%)', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td>
									<input type="text" id="wpfh-fsb-unlocked-msg" name="wpfh_fsb[unlocked_message]" value="<?php echo esc_attr( $s['unlocked_message'] ); ?>" class="large-text" />
								</td>
							</tr>
						</table>
					</div>

					<div class="wpfh-fsb-card">
						<h2><?php esc_html_e( 'Appearance & Accessibility', 'forgehub-free-shipping-bar' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="wpfh-fsb-bg"><?php esc_html_e( 'Bar Background', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="color" id="wpfh-fsb-bg" name="wpfh_fsb[bg_color]" value="<?php echo esc_attr( $s['bg_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-text"><?php esc_html_e( 'Text Color', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="color" id="wpfh-fsb-text" name="wpfh_fsb[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-track"><?php esc_html_e( 'Track Color', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="color" id="wpfh-fsb-track" name="wpfh_fsb[track_color]" value="<?php echo esc_attr( $s['track_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-fill"><?php esc_html_e( 'Progress Fill Color', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="color" id="wpfh-fsb-fill" name="wpfh_fsb[fill_color]" value="<?php echo esc_attr( $s['fill_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-unlocked-color"><?php esc_html_e( 'Unlocked Fill Color', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="color" id="wpfh-fsb-unlocked-color" name="wpfh_fsb[unlocked_color]" value="<?php echo esc_attr( $s['unlocked_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-radius"><?php esc_html_e( 'Border Radius (px)', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="number" min="0" max="30" id="wpfh-fsb-radius" name="wpfh_fsb[border_radius]" value="<?php echo esc_attr( (string) $s['border_radius'] ); ?>" class="small-text" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-fsb-height"><?php esc_html_e( 'Progress Track Height (px)', 'forgehub-free-shipping-bar' ); ?></label></th>
								<td><input type="number" min="6" max="28" id="wpfh-fsb-height" name="wpfh_fsb[bar_height]" value="<?php echo esc_attr( (string) $s['bar_height'] ); ?>" class="small-text" /></td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Display Icon', 'forgehub-free-shipping-bar' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="wpfh_fsb[show_icon]" value="1" <?php checked( 1, (int) $s['show_icon'] ); ?> />
										<?php esc_html_e( 'Show shipping icon next to message', 'forgehub-free-shipping-bar' ); ?>
									</label>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<?php
				/**
				 * Render Pro settings section when Pro module is active.
				 */
				do_action( 'wpfh_fsb_render_pro_settings' );
				?>

				<p class="submit">
					<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Changes', 'forgehub-free-shipping-bar' ); ?></button>
				</p>
			</form>

			<div class="wpfh-fsb-footer">
				<span><?php esc_html_e( 'ForgeHub Free Shipping Bar — 100% local, zero external APIs.', 'forgehub-free-shipping-bar' ); ?></span>
				<?php if ( ! $is_pro ) : ?>
					<a href="<?php echo esc_url( wpfh_fsb_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Priority Support & Pro', 'forgehub-free-shipping-bar' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
