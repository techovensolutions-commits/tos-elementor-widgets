<?php
/**
 * Main plugin bootstrap class.
 *
 * @package TOAEW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton responsible for booting TOS Design for Elementor.
 */
final class TOAEW_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var TOAEW_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return TOAEW_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->toaew_includes();
		$this->toaew_hooks();
	}

	/**
	 * Prevent cloning.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing.
	 *
	 * @return void
	 */
	public function __wakeup() {
		_doing_it_wrong(
			__FUNCTION__,
			esc_html__( 'Unserializing instances of this class is forbidden.', 'techoven-aew' ),
			'1.0.0'
		);
	}

	/**
	 * Load required class files.
	 *
	 * @return void
	 */
	private function toaew_includes() {
		require_once TOAEW_PLUGIN_DIR . 'includes/class-color-helper.php';
		require_once TOAEW_PLUGIN_DIR . 'includes/class-assets.php';
		require_once TOAEW_PLUGIN_DIR . 'includes/class-widget-loader.php';
		require_once TOAEW_PLUGIN_DIR . 'includes/class-extensions.php';
		require_once TOAEW_PLUGIN_DIR . 'includes/class-widget-manager.php';
		require_once TOAEW_PLUGIN_DIR . 'includes/class-query.php';
	}

	/**
	 * Register WordPress / Elementor hooks.
	 *
	 * @return void
	 */
	private function toaew_hooks() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'toaew_register_category' ) );

		// Elementor 3.20+ (the minimum supported version) fires
		// elementor/widgets/register. The legacy widgets_registered hook is
		// deprecated and triggers deprecation notices, so it is not used.
		add_action( 'elementor/widgets/register', array( $this, 'toaew_register_widgets' ) );
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'toaew_enqueue_editor_assets' ), 5 );
		add_action( 'init', array( $this, 'toaew_maybe_upgrade' ), 20 );
		add_shortcode( 'toaew_switch', array( $this, 'toaew_switch_shortcode' ) );
		TOAEW_Assets::init();
		TOAEW_Extensions::init();
		TOAEW_Widget_Manager::init();
		TOAEW_Query::init();
	}

	/**
	 * [toaew_switch monthly="$9" yearly="$90" group="billing"]
	 *
	 * Prints both values; TOS Pricing Toggle (same group) shows one at a time.
	 * Lets Elementor Pro widgets (e.g. Price Table via the Shortcode dynamic
	 * tag, or a Text Editor) switch prices without duplicating the widget.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function toaew_switch_shortcode( $atts ) {
		$atts  = shortcode_atts(
			array(
				'group'   => 'billing',
				'monthly' => '',
				'yearly'  => '',
			),
			$atts,
			'toaew_switch'
		);
		$group = toaew_toggle_group( $atts['group'] );

		return sprintf(
			'<span class="toaew-switch"><span class="toaew-%1$s-monthly">%2$s</span><span class="toaew-%1$s-yearly">%3$s</span></span>',
			esc_attr( $group ),
			esc_html( $atts['monthly'] ),
			esc_html( $atts['yearly'] )
		);
	}

	/**
	 * Flush Elementor's generated CSS once after the plugin is updated.
	 *
	 * Widget controls emit CSS through Elementor's selectors mechanism and
	 * Elementor caches that CSS per post. When a release changes selectors,
	 * stale cached files would keep the old rules until someone manually
	 * runs "Regenerate CSS", so clear the cache whenever the version changes.
	 *
	 * @return void
	 */
	public function toaew_maybe_upgrade() {
		$stored = get_option( 'toaew_version', '' );

		if ( TOAEW_VERSION === $stored ) {
			return;
		}

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager )
			&& method_exists( \Elementor\Plugin::$instance->files_manager, 'clear_cache' ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}

		// Breakpoint-adjusted stylesheet copies are versioned; drop old ones.
		TOAEW_Assets::clear_cache();

		update_option( 'toaew_version', TOAEW_VERSION );
	}

	/**
	 * Whether Elementor's nested-elements API (used by Scrollable Tabs) is usable.
	 *
	 * Container and Nested Elements started as experiments and later became
	 * core features. A feature that is no longer registered as an experiment
	 * is always on, so only an experiment that exists and is switched off
	 * counts as unsupported.
	 *
	 * @return bool
	 */
	public static function toaew_nested_elements_supported() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! class_exists( '\Elementor\Modules\NestedElements\Base\Widget_Nested_Base' ) ) {
			return false;
		}

		$experiments = \Elementor\Plugin::$instance->experiments;

		if ( ! $experiments ) {
			return false;
		}

		foreach ( array( 'container', 'nested-elements' ) as $feature ) {
			if ( method_exists( $experiments, 'get_features' ) && null === $experiments->get_features( $feature ) ) {
				continue;
			}

			if ( ! $experiments->is_feature_active( $feature ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Register the custom Elementor widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public function toaew_register_category( $elements_manager ) {
		$elements_manager->add_category(
			'techoven-advanced-widgets',
			array(
				'title' => esc_html__( 'TOS Design', 'techoven-aew' ),
				'icon'  => 'fa fa-plug',
			)
		);
	}

	/**
	 * Register widgets via the widget loader.
	 *
	 * Assets are not enqueued globally. Each widget should declare
	 * dependencies via get_script_depends() / get_style_depends(),
	 * and/or rely on elementor/frontend/before_render for scoped loads.
	 *
	 * Guarded so the same widgets cannot be registered twice if the
	 * registration hook fires more than once.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function toaew_register_widgets( $widgets_manager ) {
		static $toaew_registered = false;

		if ( $toaew_registered ) {
			return;
		}

		$toaew_registered = true;

		$loader = new TOAEW_Widget_Loader();
		$loader->toaew_register( $widgets_manager );
	}

	/**
	 * Register and enqueue Scrollable Tabs editor script globally.
	 *
	 * Nested repeater add/remove requires NestedModelBase registration
	 * before the document loads; widget-level script depends are too late.
	 *
	 * @return void
	 */
	public function toaew_enqueue_editor_assets() {
		if ( ! self::toaew_nested_elements_supported() ) {
			return;
		}

		// TOS Popup Button nested-element editor assets.
		if ( ! wp_script_is( 'toaew-popup-button-editor', 'registered' ) ) {
			wp_register_script(
				'toaew-popup-button-editor',
				TOAEW_PLUGIN_URL . 'assets/js/popup-button-editor.js',
				array( 'jquery', 'elementor-common', 'elementor-editor', 'nested-elements' ),
				TOAEW_VERSION,
				true
			);
		}
		if ( ! wp_style_is( 'toaew-popup-button-editor', 'registered' ) ) {
			wp_register_style(
				'toaew-popup-button-editor',
				TOAEW_PLUGIN_URL . 'assets/css/popup-button-editor.css',
				array(),
				TOAEW_VERSION
			);
		}
		wp_enqueue_script( 'toaew-popup-button-editor' );
		wp_enqueue_style( 'toaew-popup-button-editor' );

		if ( ! wp_script_is( 'toaew-scrollable-tabs-editor', 'registered' ) ) {
			wp_register_script(
				'toaew-scrollable-tabs-editor',
				TOAEW_PLUGIN_URL . 'assets/js/scrollable-tabs-editor.js',
				array( 'jquery', 'elementor-common', 'elementor-editor', 'nested-elements' ),
				TOAEW_VERSION,
				true
			);
		}

		if ( ! wp_style_is( 'toaew-scrollable-tabs-editor', 'registered' ) ) {
			wp_register_style(
				'toaew-scrollable-tabs-editor',
				TOAEW_PLUGIN_URL . 'assets/css/scrollable-tabs-editor.css',
				array( 'toaew-scrollable-tabs' ),
				TOAEW_VERSION
			);
		}

		if ( ! wp_style_is( 'toaew-scrollable-tabs', 'registered' ) ) {
			wp_register_style(
				'toaew-scrollable-tabs',
				TOAEW_PLUGIN_URL . 'assets/css/scrollable-tabs.css',
				array(),
				TOAEW_VERSION
			);
		}

		wp_enqueue_style( 'toaew-scrollable-tabs' );
		wp_enqueue_style( 'toaew-scrollable-tabs-editor' );
		wp_enqueue_script( 'toaew-scrollable-tabs-editor' );

		$register_boot = 'var w=window.elementorCommon&&elementorCommon.elements?elementorCommon.elements.$window:jQuery(window);w.on("elementor/nested-element-type-loaded elementor/init-components elementor:init elementor:loaded elementor/preview:loaded",function(){if(window.toaewScrollableTabsRegister){window.toaewScrollableTabsRegister();}});';

		if ( wp_script_is( 'nested-elements', 'enqueued' ) || wp_script_is( 'nested-elements', 'done' ) ) {
			wp_add_inline_script( 'nested-elements', $register_boot, 'after' );
		} else {
			wp_add_inline_script( 'toaew-scrollable-tabs-editor', $register_boot, 'after' );
		}
	}
}
