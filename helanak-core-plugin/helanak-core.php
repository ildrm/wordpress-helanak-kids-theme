<?php
/**
 * Plugin Name: Helanak Core
 * Plugin URI: https://helanak.com
 * Description: Store data and rules for Helanak Kids: age ranges, product safety, badges, languages, shipping eligibility, store forms, image optimization, and WooCommerce HPOS compatibility. Storefront presentation belongs to the Helanak theme.
 * Version: 0.4.10
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Helanak
 * Author URI: https://helanak.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: helanak-core
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HELANAK_CORE_VERSION', '0.4.10' );
define( 'HELANAK_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'HELANAK_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'HELANAK_CORE_FILE', __FILE__ );

require_once HELANAK_CORE_DIR . 'includes/class-language-switcher.php';
require_once HELANAK_CORE_DIR . 'includes/class-content-translations.php';
require_once HELANAK_CORE_DIR . 'includes/class-translation-admin.php';
require_once HELANAK_CORE_DIR . 'includes/class-storefront-copy.php';
require_once HELANAK_CORE_DIR . 'includes/class-translation-rest.php';
require_once HELANAK_CORE_DIR . 'includes/class-commerce-translations.php';
require_once HELANAK_CORE_DIR . 'includes/class-seo.php';
require_once HELANAK_CORE_DIR . 'includes/class-hpos-compat.php';
require_once HELANAK_CORE_DIR . 'includes/class-woocommerce-notice.php';
require_once HELANAK_CORE_DIR . 'includes/class-age-taxonomy.php';
require_once HELANAK_CORE_DIR . 'includes/class-category-theme.php';
require_once HELANAK_CORE_DIR . 'includes/class-product-safety-fields.php';
require_once HELANAK_CORE_DIR . 'includes/class-badge-engine.php';
require_once HELANAK_CORE_DIR . 'includes/class-migrator.php';
require_once HELANAK_CORE_DIR . 'includes/class-store-forms.php';
require_once HELANAK_CORE_DIR . 'includes/class-shipping-goal.php';
require_once HELANAK_CORE_DIR . 'includes/class-media.php';
require_once HELANAK_CORE_DIR . 'includes/class-quick-edit-prices.php';
require_once HELANAK_CORE_DIR . 'includes/class-catalog-filters.php';

/**
 * Boot the plugin once all plugins are loaded, so the WooCommerce-active
 * check in Helanak_Core_WooCommerce_Notice is reliable.
 */
function helanak_core_init(): void {
	load_plugin_textdomain( 'helanak-core', false, dirname( plugin_basename( HELANAK_CORE_FILE ) ) . '/languages' );
	Helanak_Core_Content_Translations::init();
	Helanak_Core_Storefront_Copy::init();
	Helanak_Core_Commerce_Translations::init();
	Helanak_Core_SEO::init();
	Helanak_Core_Store_Forms::init();
	Helanak_Core_Media::init();

	if ( ! Helanak_Core_WooCommerce_Notice::is_woocommerce_active() ) {
		Helanak_Core_WooCommerce_Notice::init();
		return;
	}

	Helanak_Core_Age_Taxonomy::init();
	Helanak_Core_Category_Theme::init();
	Helanak_Core_Product_Safety_Fields::init();
	Helanak_Core_Badge_Engine::init();
	Helanak_Core_Migrator::init();
	Helanak_Core_Catalog_Filters::init();
	if ( is_admin() ) {
		Helanak_Core_Quick_Edit_Prices::init();
	}
}
add_action( 'plugins_loaded', 'helanak_core_init' );

/** Suppress the Mellat gateway's dashboard promotion. */
function helanak_core_remove_mellat_promotion(): void {
	remove_action( 'admin_notices', 'pwmellat_activation_notice' );
}
add_action( 'admin_init', 'helanak_core_remove_mellat_promotion' );

/** Strip the duplicate promotion embedded in the Mellat settings description. */
function helanak_core_filter_mellat_method_description( $description, $gateway ) {
	if ( 'bankmellat' !== $gateway->id ) {
		return $description;
	}

	$promotion = '~<div class="notice notice-success">\s*<h3>نسخه حرفه ای درگاه پرداخت ملت ووکامرس منتشر شد</h3>.*?</div>~s';
	return trim( preg_replace( $promotion, '', $description ) ?? $description );
}
add_filter( 'woocommerce_gateway_method_description', 'helanak_core_filter_mellat_method_description', 10, 2 );

Helanak_Core_Language_Switcher::init();
Helanak_Core_HPOS_Compat::init();

/**
 * Install or migrate dynamic taxonomy data on activation.
 */
function helanak_core_activate(): void {
	if ( Helanak_Core_WooCommerce_Notice::is_woocommerce_active() ) {
		Helanak_Core_Migrator::activate();
	}
	flush_rewrite_rules();
}
register_activation_hook( HELANAK_CORE_FILE, 'helanak_core_activate' );

function helanak_core_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( HELANAK_CORE_FILE, 'helanak_core_deactivate' );
