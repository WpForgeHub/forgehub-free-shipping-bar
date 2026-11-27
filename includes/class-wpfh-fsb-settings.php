<?php
/**
 * Settings handler for ForgeHub Free Shipping Bar.
 *
 * @package ForgeHub_Free_Shipping_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_FSB_Settings
 */
class WPFH_FSB_Settings {

	/**
	 * Main settings option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wpfh_fsb_settings';

	/**
	 * Pro settings option name.
	 *
	 * @var string
	 */
	const PRO_OPTION_NAME = 'wpfh_fsb_pro_settings';

	/**
	 * Default Free settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'          => 1,
			'threshold'        => 50.0,
			'include_tax'      => 1,
			'after_discount'   => 1,
			'initial_message'  => __( 'Free shipping on orders over {threshold}!', 'forgehub-free-shipping-bar' ),
			'progress_message' => __( 'Add {amount} more to unlock FREE shipping!', 'forgehub-free-shipping-bar' ),
			'unlocked_message' => __( 'Congratulations! You have unlocked FREE shipping!', 'forgehub-free-shipping-bar' ),
			'bg_color'         => '#f8fafc',
			'text_color'       => '#0f172a',
			'track_color'      => '#e2e8f0',
			'fill_color'       => '#c2410c',
			'unlocked_color'   => '#15803d',
			'border_radius'    => 10,
			'bar_height'       => 12,
			'show_icon'        => 1,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitize Free settings.
	 *
	 * @param array $input Raw POST input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();

		$threshold = isset( $input['threshold'] ) ? floatval( $input['threshold'] ) : $defaults['threshold'];
		if ( $threshold < 0.01 ) {
			$threshold = 0.01;
		}

		$radius = isset( $input['border_radius'] ) ? absint( $input['border_radius'] ) : $defaults['border_radius'];
		if ( $radius > 30 ) {
			$radius = 30;
		}

		$height = isset( $input['bar_height'] ) ? absint( $input['bar_height'] ) : $defaults['bar_height'];
		if ( $height < 6 ) {
			$height = 6;
		} elseif ( $height > 28 ) {
			$height = 28;
		}

		return array(
			'enabled'          => ! empty( $input['enabled'] ) ? 1 : 0,
			'threshold'        => round( $threshold, 2 ),
			'include_tax'      => ! empty( $input['include_tax'] ) ? 1 : 0,
			'after_discount'   => ! empty( $input['after_discount'] ) ? 1 : 0,
			'initial_message'  => isset( $input['initial_message'] ) ? sanitize_text_field( wp_unslash( $input['initial_message'] ) ) : $defaults['initial_message'],
			'progress_message' => isset( $input['progress_message'] ) ? sanitize_text_field( wp_unslash( $input['progress_message'] ) ) : $defaults['progress_message'],
			'unlocked_message' => isset( $input['unlocked_message'] ) ? sanitize_text_field( wp_unslash( $input['unlocked_message'] ) ) : $defaults['unlocked_message'],
			'bg_color'         => self::sanitize_hex( isset( $input['bg_color'] ) ? $input['bg_color'] : '', $defaults['bg_color'] ),
			'text_color'       => self::sanitize_hex( isset( $input['text_color'] ) ? $input['text_color'] : '', $defaults['text_color'] ),
			'track_color'      => self::sanitize_hex( isset( $input['track_color'] ) ? $input['track_color'] : '', $defaults['track_color'] ),
			'fill_color'       => self::sanitize_hex( isset( $input['fill_color'] ) ? $input['fill_color'] : '', $defaults['fill_color'] ),
			'unlocked_color'   => self::sanitize_hex( isset( $input['unlocked_color'] ) ? $input['unlocked_color'] : '', $defaults['unlocked_color'] ),
			'border_radius'    => $radius,
			'bar_height'       => $height,
			'show_icon'        => ! empty( $input['show_icon'] ) ? 1 : 0,
		);
	}

	/**
	 * Sanitize hex color with safe fallback.
	 *
	 * @param string $color   Raw color.
	 * @param string $default Fallback hex.
	 * @return string
	 */
	public static function sanitize_hex( $color, $default ) {
		$clean = sanitize_hex_color( wp_unslash( (string) $color ) );
		return $clean ? $clean : $default;
	}
}
