<?php
/**
 * Plugin Name:       ForgeHub Free Shipping Bar
 * Plugin URI:        https://wpforgehub.com/product/free-shipping-bar/
 * Description:       Customizable WooCommerce free shipping progress bar for cart, mini-cart, and product pages with zero external APIs or server bloat.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-free-shipping-bar
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_FSB_VERSION', '1.0.0' );
define( 'WPFH_FSB_FILE', __FILE__ );
define( 'WPFH_FSB_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_FSB_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_fsb_fs' ) ) {
	function wpfh_fsb_fs() {
		global $wpfh_fsb_fs;

		if ( ! isset( $wpfh_fsb_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_fsb_fs_config',
				array(
					'id'         => get_option( 'wpfh_fsb_fs_id', '' ),
					'public_key' => get_option( 'wpfh_fsb_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_FSB_FORCE_PRO' ) && WPFH_FSB_FORCE_PRO;
			$fs_path   = WPFH_FSB_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_fsb_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-free-shipping-bar',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-free-shipping-bar',
							'first-path' => 'options-general.php?page=forgehub-free-shipping-bar',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_fsb_fs->add_action( 'after_uninstall', 'wpfh_fsb_uninstall_cleanup' );
			} else {
				$wpfh_fsb_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-free-shipping-bar', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-free-shipping-bar', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/free-shipping-bar/#pricing';
					}
				};
			}
		}

		return $wpfh_fsb_fs;
	}

	wpfh_fsb_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_fsb_uninstall_cleanup() {
	delete_option( 'wpfh_fsb_settings' );
	delete_option( 'wpfh_fsb_pro_settings' );
	delete_option( 'wpfh_fsb_review_nudge' );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_fsb_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/free-shipping-bar/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_fsb_fs' ) ) {
		$url = wpfh_fsb_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_fsb_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_FSB_PATH . 'includes/pro/class-wpfh-fsb-pro.php' )
		&& function_exists( 'wpfh_fsb_fs' )
		&& wpfh_fsb_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_Free_Shipping_Bar {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_Free_Shipping_Bar|null
	 */
	private static $instance = null;

	/**
	 * Review nudge instance.
	 *
	 * @var WPFH_Review_Nudge|null
	 */
	private $review_nudge = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_Free_Shipping_Bar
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
		add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_FSB_FILE ), array( $this, 'action_links' ) );
		register_activation_hook( WPFH_FSB_FILE, array( $this, 'on_activate' ) );
	}

	/**
	 * Initialize default options on first activation.
	 *
	 * @return void
	 */
	public function on_activate() {
		require_once WPFH_FSB_PATH . 'includes/class-wpfh-fsb-settings.php';
		if ( false === get_option( WPFH_FSB_Settings::OPTION_NAME, false ) ) {
			add_option( WPFH_FSB_Settings::OPTION_NAME, WPFH_FSB_Settings::get_defaults() );
		}
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init() {
		require_once WPFH_FSB_PATH . 'includes/class-wpfh-review-nudge.php';
		require_once WPFH_FSB_PATH . 'includes/class-wpfh-fsb-settings.php';
		require_once WPFH_FSB_PATH . 'includes/class-wpfh-fsb-engine.php';
		require_once WPFH_FSB_PATH . 'includes/class-wpfh-fsb-admin.php';

		$this->review_nudge = new WPFH_Review_Nudge(
			array(
				'plugin_slug'   => 'forgehub-free-shipping-bar',
				'plugin_name'   => 'ForgeHub Free Shipping Bar',
				'option_prefix' => 'wpfh_fsb',
				'github_url'    => 'https://github.com/WpForgeHub/forgehub-free-shipping-bar',
				'min_actions'   => 5,
				'min_days'      => 7,
				'trigger_mode'  => 'or',
				'screens'       => array( 'settings_page_forgehub-free-shipping-bar' ),
			)
		);
		$this->review_nudge->register();

		WPFH_FSB_Engine::get_instance();
		WPFH_FSB_Admin::get_instance();

		// <wpfh-pro-only>
		if ( wpfh_fsb_is_pro() ) {
			$pro_file = WPFH_FSB_PATH . 'includes/pro/class-wpfh-fsb-pro.php';
			if ( file_exists( $pro_file ) ) {
				require_once $pro_file;
				WPFH_FSB_Pro::get_instance();
			}
		}
		// </wpfh-pro-only>
	}

	/**
	 * Return review nudge instance.
	 *
	 * @return WPFH_Review_Nudge|null
	 */
	public function get_review_nudge() {
		return $this->review_nudge;
	}

	/**
	 * Add Settings and calm Priority Support & Pro links to the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=forgehub-free-shipping-bar' );
		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'forgehub-free-shipping-bar' ) . '</a>',
		);

		if ( ! wpfh_fsb_is_pro() ) {
			$custom_links[] = '<a href="' . esc_url( wpfh_fsb_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Priority Support & Pro', 'forgehub-free-shipping-bar' ) . '</a>';
		}

		return array_merge( $custom_links, $links );
	}
}

WPFH_Free_Shipping_Bar::get_instance();
