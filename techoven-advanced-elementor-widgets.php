<?php
/**
 * Plugin Name:       TOS Design for Elementor
 * Description:       43 advanced, fully styleable widgets for Elementor — scroll storytelling, mega menu, charts, pricing, marquees and more — grouped under the "TOS Design" category.
 * Version:           0.9.14
 * Author:            TechOven
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       techoven-aew
 * Domain Path:       /languages
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package TOAEW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TOAEW_VERSION', '0.9.14' );
define( 'TOAEW_MIN_ELEMENTOR_VERSION', '3.20.0' );
define( 'TOAEW_PLUGIN_FILE', __FILE__ );
define( 'TOAEW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TOAEW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TOAEW_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Display an admin notice when Elementor is not active.
 *
 * @return void
 */
function toaew_elementor_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( '"TOS Design for Elementor" requires Elementor to be installed and activated.', 'techoven-aew' )
	);
}

/**
 * Display an admin notice when the installed Elementor is too old.
 *
 * @return void
 */
function toaew_elementor_version_notice() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: minimum required Elementor version. */
				__( '"TOS Design for Elementor" requires Elementor version %s or newer. Please update Elementor.', 'techoven-aew' ),
				TOAEW_MIN_ELEMENTOR_VERSION
			)
		)
	);
}

/**
 * Load translations.
 *
 * @return void
 */
function toaew_load_textdomain() {
	load_plugin_textdomain( 'techoven-aew', false, dirname( TOAEW_PLUGIN_BASENAME ) . '/languages' );
}
add_action( 'init', 'toaew_load_textdomain' );

/**
 * Bootstrap the plugin.
 *
 * Runs on plugins_loaded (after every plugin, including Elementor, has
 * loaded) and detects Elementor via class_exists() rather than trying to
 * catch the elementor/loaded action live. That action can fire before this
 * plugin's file registers its callback, which would silently skip boot;
 * checking the class avoids that ordering dependency entirely. The actual
 * category / widget registration happens later on Elementor's own hooks.
 *
 * @return void
 */
function toaew_init() {
	if ( ! did_action( 'elementor/loaded' ) && ! class_exists( '\Elementor\Plugin' ) ) {
		add_action( 'admin_notices', 'toaew_elementor_missing_notice' );
		return;
	}

	if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, TOAEW_MIN_ELEMENTOR_VERSION, '<' ) ) {
		add_action( 'admin_notices', 'toaew_elementor_version_notice' );
		return;
	}

	require_once TOAEW_PLUGIN_DIR . 'includes/class-plugin.php';
	TOAEW_Plugin::instance();
}
add_action( 'plugins_loaded', 'toaew_init' );

// Updates from GitHub Releases: loaded independently of Elementor, so an
// update can still be installed when Elementor is missing or too old.
if ( is_admin() || wp_doing_cron() ) {
	require_once TOAEW_PLUGIN_DIR . 'includes/class-updater.php';
	TOAEW_Updater::init();
}
