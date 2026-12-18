<?php
/**
 * Widget loader — requires and registers widget classes.
 *
 * @package TOAEW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads widget PHP files from the widgets/ directory and registers them with Elementor.
 */
class TOAEW_Widget_Loader {

	/**
	 * Relative paths (from the plugin widgets/ folder) of widget class files to load.
	 *
	 * Example entry: 'class-hero-banner.php'
	 *
	 * @var string[]
	 */
	private static $toaew_widgets = array(
		'class-animated-button-one.php',
		'class-animated-button-two.php',
		'class-pricing-comparison-table.php',
		'class-text-ticker.php',
		'class-testimonial-marquee.php',
		'class-case-study-showcase.php',
		'class-scrollable-tabs.php',
		// 0.9.14.
		'class-popup-button.php',
		'class-pie-chart.php',
		'class-scroll-text-fill.php',
		'class-vertical-image-tabs.php',
		'class-scroll-gallery.php',
		'class-horizontal-scroll-gallery.php',
		'class-feature-glow-icon.php',
		'class-process-zigzag.php',
		'class-testimonial-boxes.php',
		'class-journey-insights.php',
		// 1.20.0.
		'class-stacking-cards.php',
		'class-image-sequence.php',
		'class-pinned-split.php',
		'class-scroll-timeline.php',
		'class-before-after.php',
		'class-chart.php',
		'class-pricing-toggle.php',
		'class-image-hotspots.php',
		'class-mega-menu.php',
		'class-feature-explorer.php',
		'class-bento-grid.php',
		'class-spotlight-cards.php',
		'class-animated-gradient.php',
		'class-text-effects.php',
		'class-logo-marquee.php',
		'class-stats-counter.php',
		'class-process-flow.php',
		'class-review-showcase.php',
		// 1.23.0.
		'class-review-carousel.php',
		// 0.9.1.
		'class-testimonial-wall.php',
		'class-scroll-video.php',
		'class-mask-zoom-hero.php',
		'class-infinite-canvas.php',
		'class-interactive-globe.php',
		'class-physics-playground.php',
		// 0.9.2.
		'class-button-pro.php',
		// 0.9.4.
		'class-smart-header.php',
		// 0.9.5.
		'class-posts-grid.php',
		'class-posts-filter.php',
		'class-magazine-hero.php',
		'class-reading-toc.php',
		// 0.9.8.
		'class-color-pop.php',
		'class-hover-color-section.php',
		// 0.9.9.
		'class-food-menu.php',
		// 0.9.10.
		'class-milestone-timeline.php',
	);

	/**
	 * Require each widget file and register its class with Elementor.
	 *
	 * Convention: each file in $toaew_widgets must define a class whose name
	 * is derived from the filename, e.g. class-hero-banner.php → TOAEW_Widget_Hero_Banner.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function toaew_register( $widgets_manager ) {
		require_once TOAEW_PLUGIN_DIR . 'includes/class-widget-base.php';

		$toaew_disabled = self::toaew_disabled();

		foreach ( self::$toaew_widgets as $toaew_widget_file ) {
			// Switched off in Elementor → TOS Design: not loaded at all.
			if ( in_array( self::toaew_key( $toaew_widget_file ), $toaew_disabled, true ) ) {
				continue;
			}

			$toaew_file_path = TOAEW_PLUGIN_DIR . 'widgets/' . $toaew_widget_file;

			if ( ! file_exists( $toaew_file_path ) ) {
				continue;
			}

			require_once $toaew_file_path;

			$toaew_class_name = self::toaew_class_from_file( $toaew_widget_file );

			if ( ! class_exists( $toaew_class_name ) ) {
				continue;
			}

			$widget = new $toaew_class_name();

			// Elementor 3.5+ uses register(); older versions use register_widget_type().
			if ( method_exists( $widgets_manager, 'register' ) ) {
				$widgets_manager->register( $widget );
			} elseif ( method_exists( $widgets_manager, 'register_widget_type' ) ) {
				$widgets_manager->register_widget_type( $widget );
			}
		}
	}

	/**
	 * All widget files, in panel order.
	 *
	 * @return string[]
	 */
	public static function toaew_widget_files() {
		return self::$toaew_widgets;
	}

	/**
	 * Stable key for a widget file: class-button-pro.php → button-pro.
	 *
	 * @param string $toaew_filename Widget PHP filename.
	 * @return string
	 */
	public static function toaew_key( $toaew_filename ) {
		return preg_replace( '/^class-|\.php$/', '', basename( $toaew_filename ) );
	}

	/**
	 * Keys of widgets switched off in the Widget Manager.
	 *
	 * @return string[]
	 */
	public static function toaew_disabled() {
		$toaew_value = get_option( 'toaew_disabled_widgets', array() );

		return is_array( $toaew_value ) ? array_values( array_filter( $toaew_value, 'is_string' ) ) : array();
	}

	/**
	 * Convert a widget filename to its expected class name.
	 *
	 * class-hero-banner.php → TOAEW_Widget_Hero_Banner
	 *
	 * @param string $toaew_filename Widget PHP filename.
	 * @return string
	 */
	public static function toaew_class_from_file( $toaew_filename ) {
		$toaew_basename = basename( $toaew_filename, '.php' );
		$toaew_basename = preg_replace( '/^class-/', '', $toaew_basename );
		$toaew_parts    = explode( '-', $toaew_basename );
		$toaew_parts    = array_map( 'ucfirst', $toaew_parts );

		return 'TOAEW_Widget_' . implode( '_', $toaew_parts );
	}
}
