<?php
/**
 * Uninstall cleanup for ForgeHub Free Shipping Bar (Free build).
 *
 * @package ForgeHub_Free_Shipping_Bar
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_fsb_settings' );
delete_option( 'wpfh_fsb_pro_settings' );
delete_option( 'wpfh_fsb_review_nudge' );
