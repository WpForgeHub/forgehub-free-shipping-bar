<?php
/**
 * Pro module for ForgeHub Free Shipping Bar.
 *
 * Adds Mini-Cart & Single Product placement, WooCommerce Shipping Zones
 * dynamic threshold detection, celebration confetti animation, and
 * reward coupon code display with optional auto-apply.
 *
 * @package ForgeHub_Free_Shipping_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_FSB_Pro
 */
class WPFH_FSB_Pro {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_FSB_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_FSB_Pro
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
		add_filter( 'wpfh_fsb_effective_threshold', array( $this, 'filter_shipping_zone_threshold' ), 10, 2 );
		add_filter( 'wpfh_fsb_bar_extra_html', array( $this, 'append_pro_reward_html' ), 10, 3 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_pro_fragments' ), 20 );

		add_action( 'woocommerce_before_mini_cart_contents', array( $this, 'render_mini_cart_bar' ), 10 );
		add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'render_product_bar' ), 15 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'maybe_auto_apply_coupon' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_pro_assets' ), 20 );

		add_action( 'wpfh_fsb_render_pro_settings', array( $this, 'render_pro_settings_card' ) );
		add_action( 'wpfh_fsb_save_pro_settings', array( $this, 'save_pro_settings' ) );
	}

	/**
	 * Default Pro settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enable_mini_cart'     => 1,
			'enable_product_page'  => 1,
			'use_shipping_zones'   => 1,
			'enable_confetti'      => 1,
			'reward_coupon_code'   => '',
			'reward_coupon_label'  => __( 'Bonus reward coupon unlocked:', 'forgehub-free-shipping-bar' ),
			'auto_apply_coupon'    => 0,
		);
	}

	/**
	 * Get merged Pro settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( WPFH_FSB_Settings::PRO_OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Enqueue Pro frontend celebration & copy-coupon script.
	 *
	 * @return void
	 */
	public function enqueue_pro_assets() {
		if ( ! WPFH_FSB_Engine::is_woocommerce_active() ) {
			return;
		}
		$base = WPFH_FSB_Settings::get_all();
		if ( empty( $base['enabled'] ) ) {
			return;
		}
		$pro = self::get_settings();
		if ( empty( $pro['enable_confetti'] ) && '' === $pro['reward_coupon_code'] ) {
			return;
		}

		$js_file = WPFH_FSB_PATH . 'assets/js/pro-celebrate.js';
		if ( file_exists( $js_file ) ) {
			wp_enqueue_script(
				'wpfh-fsb-pro-celebrate',
				WPFH_FSB_URL . 'assets/js/pro-celebrate.js',
				array(),
				(string) filemtime( $js_file ),
				true
			);
			wp_localize_script(
				'wpfh-fsb-pro-celebrate',
				'wpfhFsbPro',
				array(
					'confetti' => ! empty( $pro['enable_confetti'] ),
					'copied'   => __( 'Copied!', 'forgehub-free-shipping-bar' ),
				)
			);
		}
	}

	/**
	 * Resolve dynamic threshold from WooCommerce Shipping Zones free_shipping method.
	 *
	 * @param float $threshold Base fallback threshold.
	 * @param array $settings  Free settings.
	 * @return float
	 */
	public function filter_shipping_zone_threshold( $threshold, $settings ) {
		$pro = self::get_settings();
		if ( empty( $pro['use_shipping_zones'] ) || ! class_exists( 'WC_Shipping_Zones' ) ) {
			return $threshold;
		}

		$package = array(
			'destination' => array(
				'country'  => ( WC()->customer ) ? WC()->customer->get_shipping_country() : '',
				'state'    => ( WC()->customer ) ? WC()->customer->get_shipping_state() : '',
				'postcode' => ( WC()->customer ) ? WC()->customer->get_shipping_postcode() : '',
			),
		);

		$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
		if ( ! $zone ) {
			return $threshold;
		}

		$methods = $zone->get_shipping_methods( true );
		foreach ( $methods as $method ) {
			if ( 'free_shipping' === $method->id && isset( $method->min_amount ) ) {
				$min = (float) $method->min_amount;
				if ( $min > 0 ) {
					return $min;
				}
			}
		}

		return $threshold;
	}

	/**
	 * Render bar inside WooCommerce Mini-Cart.
	 *
	 * @return void
	 */
	public function render_mini_cart_bar() {
		$pro = self::get_settings();
		if ( empty( $pro['enable_mini_cart'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside get_bar_html().
		echo WPFH_FSB_Engine::get_instance()->get_bar_html( 'mini_cart' );
	}

	/**
	 * Render bar on Single Product pages above Add to Cart.
	 *
	 * @return void
	 */
	public function render_product_bar() {
		$pro = self::get_settings();
		if ( empty( $pro['enable_product_page'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside get_bar_html().
		echo WPFH_FSB_Engine::get_instance()->get_bar_html( 'product' );
	}

	/**
	 * Sync Mini-Cart bar fragment via WooCommerce AJAX.
	 *
	 * @param array $fragments Existing fragments.
	 * @return array
	 */
	public function add_pro_fragments( $fragments ) {
		$pro = self::get_settings();
		if ( ! empty( $pro['enable_mini_cart'] ) ) {
			$fragments['div.wpfh-fsb-ctx-mini_cart'] = WPFH_FSB_Engine::get_instance()->get_bar_html( 'mini_cart' );
		}
		return $fragments;
	}

	/**
	 * Append confetti trigger attribute and reward coupon box when unlocked.
	 *
	 * @param string $extra_html Extra HTML.
	 * @param array  $data       Progress bar data.
	 * @param string $context    Placement context.
	 * @return string
	 */
	public function append_pro_reward_html( $extra_html, $data, $context ) {
		if ( empty( $data['unlocked'] ) || 'preview' === $context ) {
			return $extra_html;
		}

		$pro = self::get_settings();

		if ( ! empty( $pro['enable_confetti'] ) ) {
			$extra_html .= '<span class="wpfh-fsb-confetti-trigger" data-wpfh-fsb-confetti="1" aria-hidden="true"></span>';
		}

		if ( '' !== $pro['reward_coupon_code'] ) {
			$extra_html .= '<div class="wpfh-fsb-coupon-box">';
			$extra_html .= '<span class="wpfh-fsb-coupon-label">' . esc_html( $pro['reward_coupon_label'] ) . '</span>';
			$extra_html .= '<code class="wpfh-fsb-coupon-code">' . esc_html( $pro['reward_coupon_code'] ) . '</code>';
			$extra_html .= '<button type="button" class="wpfh-fsb-copy-coupon" data-coupon="' . esc_attr( $pro['reward_coupon_code'] ) . '">' . esc_html__( 'Copy', 'forgehub-free-shipping-bar' ) . '</button>';
			$extra_html .= '</div>';
		}

		return $extra_html;
	}

	/**
	 * Optionally auto-apply the reward coupon when free shipping threshold is unlocked.
	 *
	 * @param WC_Cart $cart WooCommerce cart object.
	 * @return void
	 */
	public function maybe_auto_apply_coupon( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		if ( ! $cart || did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}

		$pro = self::get_settings();
		if ( empty( $pro['auto_apply_coupon'] ) || '' === $pro['reward_coupon_code'] ) {
			return;
		}

		$data = WPFH_FSB_Engine::get_instance()->get_progress_data();
		$code = wc_format_coupon_code( $pro['reward_coupon_code'] );

		if ( ! empty( $data['unlocked'] ) && ! $cart->has_discount( $code ) ) {
			$cart->apply_coupon( $code );
		}
	}

	/**
	 * Render Pro settings section inside the main settings form.
	 *
	 * @return void
	 */
	public function render_pro_settings_card() {
		$pro = self::get_settings();
		?>
		<div class="wpfh-fsb-card wpfh-fsb-pro-card">
			<h2><?php esc_html_e( 'Pro Placements, Shipping Zones & Rewards', 'forgehub-free-shipping-bar' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Extra Placements', 'forgehub-free-shipping-bar' ); ?></th>
					<td>
						<label style="display:block;margin-bottom:6px;">
							<input type="checkbox" name="wpfh_fsb_pro[enable_mini_cart]" value="1" <?php checked( 1, (int) $pro['enable_mini_cart'] ); ?> />
							<?php esc_html_e( 'Show progress bar inside WooCommerce Mini-Cart widget/drawer', 'forgehub-free-shipping-bar' ); ?>
						</label>
						<label style="display:block;">
							<input type="checkbox" name="wpfh_fsb_pro[enable_product_page]" value="1" <?php checked( 1, (int) $pro['enable_product_page'] ); ?> />
							<?php esc_html_e( 'Show progress bar on Single Product pages above Add to Cart', 'forgehub-free-shipping-bar' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Shipping Zones Sync', 'forgehub-free-shipping-bar' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wpfh_fsb_pro[use_shipping_zones]" value="1" <?php checked( 1, (int) $pro['use_shipping_zones'] ); ?> />
							<?php esc_html_e( 'Automatically detect dynamic minimum amount from WooCommerce Shipping Zones', 'forgehub-free-shipping-bar' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Celebration Confetti', 'forgehub-free-shipping-bar' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wpfh_fsb_pro[enable_confetti]" value="1" <?php checked( 1, (int) $pro['enable_confetti'] ); ?> />
							<?php esc_html_e( 'Play lightweight confetti animation when free shipping is unlocked', 'forgehub-free-shipping-bar' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpfh-fsb-coupon-code"><?php esc_html_e( 'Reward Coupon Code', 'forgehub-free-shipping-bar' ); ?></label></th>
					<td>
						<input type="text" id="wpfh-fsb-coupon-code" name="wpfh_fsb_pro[reward_coupon_code]" value="<?php echo esc_attr( $pro['reward_coupon_code'] ); ?>" class="regular-text" placeholder="FREESHIP10" />
						<p class="description"><?php esc_html_e( 'Optional WooCommerce coupon code displayed when threshold is reached.', 'forgehub-free-shipping-bar' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpfh-fsb-coupon-label"><?php esc_html_e( 'Reward Coupon Label', 'forgehub-free-shipping-bar' ); ?></label></th>
					<td>
						<input type="text" id="wpfh-fsb-coupon-label" name="wpfh_fsb_pro[reward_coupon_label]" value="<?php echo esc_attr( $pro['reward_coupon_label'] ); ?>" class="large-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Auto-Apply Coupon', 'forgehub-free-shipping-bar' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wpfh_fsb_pro[auto_apply_coupon]" value="1" <?php checked( 1, (int) $pro['auto_apply_coupon'] ); ?> />
							<?php esc_html_e( 'Automatically apply the reward coupon to the cart once unlocked', 'forgehub-free-shipping-bar' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Sanitize and save Pro settings.
	 *
	 * @param array $post_data Full POST payload.
	 * @return void
	 */
	public function save_pro_settings( $post_data ) {
		$raw      = isset( $post_data['wpfh_fsb_pro'] ) && is_array( $post_data['wpfh_fsb_pro'] ) ? $post_data['wpfh_fsb_pro'] : array();
		$defaults = self::get_defaults();

		$clean = array(
			'enable_mini_cart'    => ! empty( $raw['enable_mini_cart'] ) ? 1 : 0,
			'enable_product_page' => ! empty( $raw['enable_product_page'] ) ? 1 : 0,
			'use_shipping_zones'  => ! empty( $raw['use_shipping_zones'] ) ? 1 : 0,
			'enable_confetti'     => ! empty( $raw['enable_confetti'] ) ? 1 : 0,
			'reward_coupon_code'  => isset( $raw['reward_coupon_code'] ) ? sanitize_text_field( wp_unslash( $raw['reward_coupon_code'] ) ) : '',
			'reward_coupon_label' => isset( $raw['reward_coupon_label'] ) ? sanitize_text_field( wp_unslash( $raw['reward_coupon_label'] ) ) : $defaults['reward_coupon_label'],
			'auto_apply_coupon'   => ! empty( $raw['auto_apply_coupon'] ) ? 1 : 0,
		);

		update_option( WPFH_FSB_Settings::PRO_OPTION_NAME, $clean );
	}
}
