<?php
/**
* Plugin Name: Product Recommendations - Custom Locations
* Plugin URI: https://woocommerce.com/products/product-recommendations/
* Description: Use shortcodes and blocks to display product recommendations in custom pages and locations. Free feature plugin for the official WooCommerce Product Recommendations extension.
* Version: 2.1.0
* Author: WooCommerce
* Author URI: https://woocommerce.com/
*
* Text Domain: woocommerce-product-recommendations-custom-locations
* Domain Path: /languages/
*
* Requires at least: 6.2
* Tested up to: 7.2
*
* WC requires at least: 8.2
* WC tested up to: 11.4
*
* Copyright: © 2017-2024 WooCommerce.
* License: GNU General Public License v3.0
* License URI: http://www.gnu.org/licenses/gpl-3.0.html
*/

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 *
 * @class    WC_Product_Recommendations_Custom_Locations
 * @version  2.1.0
 */
class WC_Product_Recommendations_Custom_Locations {

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version = '2.1.0';

	/**
	 * Min required PRL version.
	 *
	 * @var string
	 */
	private $prl_min_version = '4.0';

	/**
	 * First Product Recommendations version with this feature built in.
	 *
	 * @var string
	 */
	private $prl_merged_version = '4.10.0';

	/**
	 * The single instance of the class.
	 *
	 * @var WC_Product_Recommendations_Custom_Locations
	 */
	protected static $_instance = null;

	/**
	 * Main WC_Product_Recommendations_Custom_Locations instance. Ensures only one instance is loaded or can be loaded - @see 'WC_PRL_CL()'.
	 *
	 * @static
	 * @return  WC_Product_Recommendations_Custom_Locations
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * Cloning is forbidden.
	 */
	public function __clone() {
		_doing_it_wrong( __FUNCTION__, __( 'Foul!', 'woocommerce-product-recommendations-custom-locations' ), '1.0.0' );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, __( 'Foul!', 'woocommerce-product-recommendations-custom-locations' ), '1.0.0' );
	}

	/**
	 * Make stuff.
	 */
	protected function __construct() {
		// Entry point.
		add_action( 'plugins_loaded', array( $this, 'initialize_plugin' ), 9 );

		// Declare HPOS compatibility here: newer versions of Product Recommendations unhook the callback above.
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
	}

	/**
	 * Plugin URL getter.
	 *
	 * @return string
	 */
	public function get_plugin_url() {
		return untrailingslashit( plugins_url( '/', __FILE__ ) );
	}

	/**
	 * Plugin path getter.
	 *
	 * @return string
	 */
	public function get_plugin_path() {
		return untrailingslashit( plugin_dir_path( __FILE__ ) );
	}

	/**
	 * Plugin base path name getter.
	 *
	 * @return string
	 */
	public function get_plugin_basename() {
		return plugin_basename( __FILE__ );
	}

	/**
	 * Plugin version getter.
	 *
	 * @param  boolean  $base
	 * @param  string   $version
	 * @return string
	 */
	public function get_plugin_version( $base = false, $version = '' ) {

		$version = $version ? $version : $this->version;

		if ( $base ) {
			$version_parts = explode( '-', $version );
			$version       = sizeof( $version_parts ) > 1 ? $version_parts[ 0 ] : $version;
		}

		return $version;
	}

	/**
	 * Fire in the hole!
	 */
	public function initialize_plugin() {

		$this->define_constants();

		// WC version sanity check.
		if ( ! function_exists( 'WC' ) || ! function_exists( 'WC_PRL' ) || version_compare( WC_PRL()->get_plugin_version(), $this->prl_min_version ) < 0 ) {
			add_action( 'admin_notices', array( $this, 'dependencies_notice' ) );
			return false;
		}

		// Custom locations are built into Product Recommendations from this version on, so there is nothing to do here.
		if ( version_compare( WC_PRL()->get_plugin_version(), $this->prl_merged_version ) >= 0 ) {
			return false;
		}

		// Tell stores with an older Product Recommendations that this is the last planned release.
		add_action( 'admin_notices', array( $this, 'retirement_notice' ) );
		add_action( 'wp_ajax_wc_prl_custom_locations_dismiss_retirement_notice', array( $this, 'dismiss_retirement_notice' ) );

		$this->includes();

		// Add main location object (Shortcode).
		add_filter( 'woocommerce_prl_locations', array( $this, 'add_location_object' ) );

		// Add screen ids.
		add_filter( 'woocommerce_prl_screen_ids', array( $this, 'add_screen_ids' ) );
	}

	/**
	 * Constants.
	 */
	public function define_constants() {
			$this->maybe_define_constant( 'WC_PRL_CL_VERSION', $this->version );
			$this->maybe_define_constant( 'WC_PRL_CL_ABSPATH', trailingslashit( plugin_dir_path( __FILE__ ) ) );
	}

	/**
	 * Tell stores with an older Product Recommendations that this is the last planned release.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function retirement_notice() {

		$screen = get_current_screen();

		if ( ! $screen || ! in_array( $screen->id, array_merge( array( 'plugins' ), WC_PRL()->get_screen_ids() ), true ) || ! current_user_can( 'activate_plugins' ) || get_option( 'wc_prl_custom_locations_retirement_notice_dismissed' ) ) {
			return;
		}

		/* translators: 1: version of Product Recommendations, 2: URL of the documentation */
		$notice = sprintf( __( '<strong>Custom locations</strong> are built into <strong>Product Recommendations %1$s</strong> and newer. The <strong>Product Recommendations - Custom Locations</strong> plugin keeps working with your current version, but this is its last planned release. Its WordPress.org listing closes in February 2027. Keep it active until you run Product Recommendations %1$s or newer and have checked that the feature works there. Then you can remove it. <a href="%2$s" target="_blank">Learn more</a>', 'woocommerce-product-recommendations-custom-locations' ), $this->prl_merged_version, 'https://woocommerce.com/document/product-recommendations/store-owners-guide/' );

		echo '<div id="wc_prl_custom_locations_retirement_notice" class="notice notice-info is-dismissible"><p>' . wp_kses_post( $notice ) . '</p></div>';

		wp_print_inline_script_tag(
			sprintf(
				'jQuery( function( $ ) { $( "#wc_prl_custom_locations_retirement_notice" ).on( "click", ".notice-dismiss", function() { $.post( ajaxurl, { action: "wc_prl_custom_locations_dismiss_retirement_notice", security: "%s" } ); } ); } );',
				esc_js( wp_create_nonce( 'wc_prl_custom_locations_dismiss_retirement_notice' ) )
			)
		);
	}

	/**
	 * Keep the retirement notice hidden on this site.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function dismiss_retirement_notice() {

		check_ajax_referer( 'wc_prl_custom_locations_dismiss_retirement_notice', 'security' );

		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( -1, 403 );
		}

		update_option( 'wc_prl_custom_locations_retirement_notice_dismissed', 'yes', false );
		wp_die();
	}

	/**
	 * Declare HPOS( Custom Order tables) compatibility.
	 *
	 */
	public function declare_hpos_compatibility() {

		if ( ! class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', plugin_basename( __FILE__ ), true );
	}

	/**
	 * Define constants if not present.
	 *
	 * @return boolean
	 */
	protected function maybe_define_constant( $name, $value ) {
		if ( ! defined( $name ) ) {
			define( $name, $value );
		}
	}

	/**
	 * Includes.
	 */
	public function includes() {

		// PRL locations management.
		require_once( WC_PRL_CL_ABSPATH . 'includes/class-wc-prl-cl-locations.php' );

		// Post types.
		require_once( WC_PRL_CL_ABSPATH . 'includes/class-wc-prl-cl-post-types.php' );

		// Admin includes.
		if ( is_admin() ) {
			$this->admin_includes();
		}
	}

	/**
	 * Admin & AJAX functions and hooks.
	 */
	public function admin_includes() {

		// Admin functions and hooks.
		require_once( WC_PRL_CL_ABSPATH . 'includes/admin/class-wc-prl-cl-admin.php' );
	}

	/**
	 * Init a new shortcode global Location.
	 */
	public function add_location_object( $locations ) {

		// Admin functions and hooks.
		require_once( WC_PRL_CL_ABSPATH . 'includes/class-wc-prl-cl-location-shortcode.php' );
		$locations[] = 'WC_PRL_CL_Location_Shortcode';
		return $locations;
	}


	/**
	 * Add PRL CL screen ids.
	 */
	public function add_screen_ids( $screens ) {

		$screens[] = 'prl_hook';
		$screens[] = 'edit-prl_hook';

		return $screens;
	}

	/**
	 * PRL dependency check notice.
	 */
	public function dependencies_notice() {
		if ( ! function_exists( 'WC' ) ) {
			$notice = sprintf( __( 'Product Recommendations - Custom Locations requires at least WooCommerce <strong>%s</strong>.', 'woocommerce-product-recommendations-custom-locations' ), '3.3.0' );
		} else {
			$notice = sprintf( __( '<strong>Product Recommendations - Custom Locations</strong> requires at least <a href="%1$s" target="_blank">WooCommerce Product Recommendations</a> version <strong>%2$s</strong>.', 'woocommerce-product-recommendations-custom-locations' ), 'https://woocommerce.com/products/product-recommendations', $this->prl_min_version );
		}
		echo '<div class="error"><p>' . $notice . '</p></div>';
	}
}

/**
 * Returns the main instance of WC_Product_Recommendations_Custom_Locations to prevent the need to use globals.
 *
 * @return  WC_Product_Recommendations_Custom_Locations
 */
function WC_PRL_CL() {
	return WC_Product_Recommendations_Custom_Locations::instance();
}

WC_PRL_CL();
