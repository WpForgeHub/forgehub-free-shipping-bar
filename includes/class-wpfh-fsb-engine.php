<?php
/**
 * Frontend progress bar calculation and rendering engine for ForgeHub Free Shipping Bar.
 *
 * @package ForgeHub_Free_Shipping_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_FSB_Engine
 */
class WPFH_FSB_Engine {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_FSB_Engine|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_FSB_Engine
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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_before_cart', array( $this, 'render_cart_bar' ), 10 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_cart_fragment' ) );
		add_filter( 'render_block', array( $this, 'maybe_prepend_to_cart_block' ), 10, 2 );
		add_shortcode( 'wpfh_free_shipping_bar', array( $this, 'shortcode_render' ) );
	}

	/**
	 * Check whether WooCommerce is active and cart is available.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Enqueue frontend CSS and JS when enabled.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! self::is_woocommerce_active() ) {
			return;
		}
		$settings = WPFH_FSB_Settings::get_all();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$css_file = WPFH_FSB_PATH . 'assets/css/frontend.css';
		$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_FSB_VERSION;
		wp_enqueue_style( 'wpfh-fsb-frontend', WPFH_FSB_URL . 'assets/css/frontend.css', array(), $css_ver );
	}

	/**
	 * Resolve effective free shipping threshold (filterable by Pro Shipping Zones).
	 *
	 * @param array $settings Plugin settings.
	 * @return float
	 */
	public function get_threshold( $settings = null ) {
		if ( null === $settings ) {
			$settings = WPFH_FSB_Settings::get_all();
		}
		$threshold = (float) $settings['threshold'];

		/**
		 * Filter the effective free shipping threshold.
		 *
		 * @param float $threshold Base threshold.
		 * @param array $settings  Plugin settings.
		 */
		$threshold = (float) apply_filters( 'wpfh_fsb_effective_threshold', $threshold, $settings );

		return max( 0.01, $threshold );
	}

	/**
	 * Calculate current WooCommerce cart subtotal.
	 *
	 * @param array $settings Plugin settings.
	 * @return float
	 */
	public function get_cart_subtotal( $settings = null ) {
		if ( ! self::is_woocommerce_active() || ! WC()->cart ) {
			return 0.0;
		}
		if ( null === $settings ) {
			$settings = WPFH_FSB_Settings::get_all();
		}

		$cart = WC()->cart;
		if ( ! empty( $settings['after_discount'] ) ) {
			$subtotal = (float) $cart->get_cart_contents_total();
			if ( ! empty( $settings['include_tax'] ) ) {
				$subtotal += (float) $cart->get_cart_contents_tax();
			}
		} else {
			$subtotal = (float) $cart->get_subtotal();
			if ( ! empty( $settings['include_tax'] ) ) {
				$subtotal += (float) $cart->get_subtotal_tax();
			}
		}

		return max( 0.0, round( $subtotal, 2 ) );
	}

	/**
	 * Compute progress bar state data.
	 *
	 * @param float|null $override_subtotal Optional subtotal override for preview/testing.
	 * @return array
	 */
	public function get_progress_data( $override_subtotal = null ) {
		$settings  = WPFH_FSB_Settings::get_all();
		$threshold = $this->get_threshold( $settings );
		$subtotal  = ( null !== $override_subtotal ) ? max( 0.0, (float) $override_subtotal ) : $this->get_cart_subtotal( $settings );
		$remaining = max( 0.0, round( $threshold - $subtotal, 2 ) );
		$percent   = ( $threshold > 0 ) ? min( 100, (int) round( ( $subtotal / $threshold ) * 100 ) ) : 100;
		$unlocked  = ( $subtotal >= $threshold && $threshold > 0 );

		$formatted_remaining = self::format_price_text( $remaining );
		$formatted_threshold = self::format_price_text( $threshold );

		if ( $unlocked ) {
			$message = $settings['unlocked_message'];
		} elseif ( $subtotal <= 0 ) {
			$message = $settings['initial_message'];
		} else {
			$message = $settings['progress_message'];
		}

		$message = str_replace(
			array( '{amount}', '{threshold}' ),
			array( $formatted_remaining, $formatted_threshold ),
			$message
		);

		return array(
			'enabled'   => ! empty( $settings['enabled'] ),
			'threshold' => $threshold,
			'subtotal'  => $subtotal,
			'remaining' => $remaining,
			'percent'   => $percent,
			'unlocked'  => $unlocked,
			'message'   => $message,
			'settings'  => $settings,
		);
	}

	/**
	 * Format currency amount as clean text.
	 *
	 * @param float $amount Numeric amount.
	 * @return string
	 */
	public static function format_price_text( $amount ) {
		if ( function_exists( 'wc_price' ) ) {
			return wp_strip_all_tags( html_entity_decode( wc_price( $amount ), ENT_QUOTES, 'UTF-8' ) );
		}
		return '$' . number_format( (float) $amount, 2 );
	}

	/**
	 * Build HTML markup for the shipping progress bar.
	 *
	 * @param string     $context           Placement context (cart, mini_cart, product, shortcode).
	 * @param float|null $override_subtotal Optional subtotal override.
	 * @return string
	 */
	public function get_bar_html( $context = 'cart', $override_subtotal = null ) {
		$data = $this->get_progress_data( $override_subtotal );
		if ( ! $data['enabled'] ) {
			return '';
		}

		$s          = $data['settings'];
		$fill_color = $data['unlocked'] ? $s['unlocked_color'] : $s['fill_color'];
		$state_cls  = $data['unlocked'] ? 'wpfh-fsb-unlocked' : 'wpfh-fsb-progress';
		$ctx_slug   = sanitize_html_class( $context );

		$style_vars = sprintf(
			'--wpfh-fsb-bg:%1$s;--wpfh-fsb-text:%2$s;--wpfh-fsb-track:%3$s;--wpfh-fsb-fill:%4$s;--wpfh-fsb-radius:%5$dpx;--wpfh-fsb-height:%6$dpx;',
			esc_attr( $s['bg_color'] ),
			esc_attr( $s['text_color'] ),
			esc_attr( $s['track_color'] ),
			esc_attr( $fill_color ),
			absint( $s['border_radius'] ),
			absint( $s['bar_height'] )
		);

		$extra_html = '';
		/**
		 * Allow Pro module to append celebration/coupon UI inside the bar.
		 *
		 * @param string $extra_html Extra HTML.
		 * @param array  $data       Progress bar data.
		 * @param string $context    Placement context.
		 */
		$extra_html = (string) apply_filters( 'wpfh_fsb_bar_extra_html', $extra_html, $data, $context );

		$icon_html = '';
		if ( ! empty( $s['show_icon'] ) ) {
			$icon_html = '<span class="wpfh-fsb-icon" aria-hidden="true">' . ( $data['unlocked'] ? '&#10003;' : '&#128666;' ) . '</span>';
		}

		$html  = '<div class="wpfh-fsb-bar wpfh-fsb-ctx-' . esc_attr( $ctx_slug ) . ' ' . esc_attr( $state_cls ) . '" ';
		$html .= 'style="' . $style_vars . '" ';
		$html .= 'role="status" aria-live="polite" ';
		$html .= 'data-wpfh-fsb-percent="' . esc_attr( (string) $data['percent'] ) . '" ';
		$html .= 'data-wpfh-fsb-unlocked="' . ( $data['unlocked'] ? '1' : '0' ) . '">';
		$html .= '<div class="wpfh-fsb-header">';
		$html .= $icon_html;
		$html .= '<span class="wpfh-fsb-message">' . esc_html( $data['message'] ) . '</span>';
		$html .= '<span class="wpfh-fsb-percent">' . esc_html( $data['percent'] . '%' ) . '</span>';
		$html .= '</div>';
		$html .= '<div class="wpfh-fsb-track" role="progressbar" aria-valuenow="' . esc_attr( (string) $data['percent'] ) . '" aria-valuemin="0" aria-valuemax="100">';
		$html .= '<div class="wpfh-fsb-fill" style="width:' . esc_attr( (string) $data['percent'] ) . '%;"></div>';
		$html .= '</div>';
		$html .= $extra_html;
		$html .= '</div>';

		return $html;
	}

	/**
	 * Render on classic WooCommerce Cart page.
	 *
	 * @return void
	 */
	public function render_cart_bar() {
		if ( ! self::is_woocommerce_active() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside get_bar_html().
		echo $this->get_bar_html( 'cart' );
	}

	/**
	 * Prepend bar to WooCommerce Cart Block if block-based cart is used.
	 *
	 * @param string $block_content Block HTML.
	 * @param array  $block         Block metadata.
	 * @return string
	 */
	public function maybe_prepend_to_cart_block( $block_content, $block ) {
		if ( ! self::is_woocommerce_active() || is_admin() ) {
			return $block_content;
		}
		if ( isset( $block['blockName'] ) && 'woocommerce/cart' === $block['blockName'] ) {
			return $this->get_bar_html( 'cart' ) . $block_content;
		}
		return $block_content;
	}

	/**
	 * Keep bar synced on WooCommerce AJAX cart fragment updates.
	 *
	 * @param array $fragments Existing fragments.
	 * @return array
	 */
	public function add_cart_fragment( $fragments ) {
		$fragments['div.wpfh-fsb-ctx-cart'] = $this->get_bar_html( 'cart' );
		return $fragments;
	}

	/**
	 * Shortcode [wpfh_free_shipping_bar].
	 *
	 * @return string
	 */
	public function shortcode_render() {
		if ( ! self::is_woocommerce_active() ) {
			return '';
		}
		return $this->get_bar_html( 'shortcode' );
	}
}
