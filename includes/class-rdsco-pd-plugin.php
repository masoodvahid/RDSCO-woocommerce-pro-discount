<?php
/**
 * Plugin bootstrap.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires every part of the plugin together.
 */
final class RDSCO_PD_Plugin {

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boots the plugin once WooCommerce is available.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		RDSCO_PD_Sales::maybe_install();

		RDSCO_PD_Campaigns::instance();
		RDSCO_PD_Engine::instance();
		RDSCO_PD_Frontend::instance();
		RDSCO_PD_Promos::instance();
		RDSCO_PD_Sales::instance();

		if ( is_admin() ) {
			RDSCO_PD_Admin::instance();
		}
	}

	/**
	 * Activation: create the sales table and default settings.
	 */
	public static function activate() {
		RDSCO_PD_Sales::install();
		if ( false === get_option( RDSCO_PD_Settings::OPTION ) ) {
			add_option( RDSCO_PD_Settings::OPTION, RDSCO_PD_Settings::defaults() );
		}
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 */
	public function missing_woocommerce_notice() {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'RDSCO WooCommerce Pro Discount needs WooCommerce to be installed and active.', 'rdsco-pro-discount' );
		echo '</p></div>';
	}
}
