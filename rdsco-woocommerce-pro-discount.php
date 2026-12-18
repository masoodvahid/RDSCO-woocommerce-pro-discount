<?php
/**
 * Plugin Name:       RDSCO WooCommerce Pro Discount
 * Plugin URI:        https://github.com/masoodvahid/RDSCO-woocommerce-pro-discount
 * Description:       Scheduled campaign discounts for WooCommerce: percentage or fixed, per category, tiered (by item count or cart amount), product badges and sales reports. Updates straight from GitHub.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Masood Vahid
 * Author URI:        https://github.com/masoodvahid
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rdsco-pro-discount
 * Update URI:        https://github.com/masoodvahid/RDSCO-woocommerce-pro-discount
 * WC requires at least: 8.0
 * WC tested up to:   10.4
 *
 * A product of Rahkar Digital Sharif.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

define( 'RDSCO_PD_VERSION', '1.0.0' );
define( 'RDSCO_PD_FILE', __FILE__ );
define( 'RDSCO_PD_DIR', plugin_dir_path( __FILE__ ) );
define( 'RDSCO_PD_URL', plugin_dir_url( __FILE__ ) );
define( 'RDSCO_PD_BASENAME', plugin_basename( __FILE__ ) );
define( 'RDSCO_PD_GITHUB_REPO', 'masoodvahid/RDSCO-woocommerce-pro-discount' );

require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-settings.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-campaigns.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-engine.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-frontend.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-promos.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-sales.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-updater.php';
require_once RDSCO_PD_DIR . 'includes/admin/class-rdsco-pd-admin.php';
require_once RDSCO_PD_DIR . 'includes/class-rdsco-pd-plugin.php';

register_activation_hook( __FILE__, array( 'RDSCO_PD_Plugin', 'activate' ) );

// Declare compatibility with WooCommerce High-Performance Order Storage and the cart/checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

// The updater runs even if WooCommerce is inactive, so the plugin can always be updated.
RDSCO_PD_Updater::instance();

add_action( 'plugins_loaded', array( 'RDSCO_PD_Plugin', 'instance' ), 20 );
