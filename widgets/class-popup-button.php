<?php
/**
 * Widget: TOS Popup Button. One native Elementor Container is nested inside
 * this widget and rendered as the content of a self-contained modal.
 *
 * @package TOAEW
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( '\Elementor\Modules\NestedElements\Base\Widget_Nested_Base' ) ) { return; }

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;

class TOAEW_Widget_Popup_Button extends Widget_Nested_Base {

	/**
	 * Register frontend assets required by this nested widget.
	 *
	 * @param array      $data Widget data.
	 * @param array|null $args Widget arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );

		if ( ! wp_style_is( 'toaew-popup-button', 'registered' ) ) {
			wp_register_style(
				'toaew-popup-button',
				TOAEW_PLUGIN_URL . 'assets/css/popup-button.css',
				array(),
				TOAEW_VERSION
			);
		}

		if ( ! wp_script_is( 'toaew-popup-button', 'registered' ) ) {
			wp_register_script(
				'toaew-popup-button',
				TOAEW_PLUGIN_URL . 'assets/js/popup-button.js',
				array( 'elementor-frontend' ),
				TOAEW_VERSION,
				true
			);
		}
	}

	public function get_name() { return 'toaew-popup-button'; }
	public function get_title() { return esc_html__( 'TOS Popup Button', 'techoven-aew' ); }
	public function get_icon() { return 'eicon-button'; }
	public function get_categories() { return array( 'techoven-advanced-widgets' ); }
	public function get_keywords() { return array( 'popup', 'modal', 'button', 'team', 'bio', 'details', 'nested', 'container' ); }
	protected function get_html_wrapper_class() { return 'elementor-widget-toaew-popup-button'; }
	public function show_in_panel() { return TOAEW_Plugin::toaew_nested_elements_supported(); }
	public function get_style_depends() {
		$styles = array( 'toaew-popup-button' );
		$settings = $this->get_settings_for_display();
		$icon = isset( $settings['button_icon'] ) && is_array( $settings['button_icon'] ) ? $settings['button_icon'] : array();
		$library = isset( $icon['library'] ) ? $icon['library'] : '';

		if ( $library && class_exists( '\\Elementor\\Icons_Manager' ) && method_exists( '\\Elementor\\Icons_Manager', 'get_icon_manager_tabs' ) ) {
			$tabs = \\Elementor\\Icons_Manager::get_icon_manager_tabs();
			if ( isset( $tabs[ $library ]['name'] ) ) {
				$styles[] = 'elementor-icons-' . $tabs[ $library ]['name'];
			}
		}

		return array_values( array_unique( $styles ) );
	}
	public function get_script_depends() { return array( 'toaew-popup-button' ); }
	public function get_editor_script_depends() { return array( 'nested-elements', 'toaew-popup-button-editor' ); }
	public function get_editor_style_depends() { return array( 'toaew-popup-button-editor' ); }

	protected function get_default_children_elements() {
		return array(
			array(
				'elType' => 'container',
				'settings' => array(
					'_title' => esc_html__( 'Popup Content', 'techoven-aew' ),
					'content_width' => 'full',
				),
			),
		);
	}
	/**
	 * Setting key used for the nested container title.
	 *
	 * @return string
	 */
	protected function get_default_repeater_title_setting_key() {
		return '_title';
	}

	protected function get_default_children_title() { return esc_html__( 'Popup Content', 'techoven-aew' ); }
	protected function get_default_children_placeholder_selector() { return '.toaew-popup-button__content'; }

	/**
	 * Provide the nested container blueprint to Elementor's editor.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_initial_config() {
		$config = parent::get_initial_config();

		$config['support_nesting']            = true;
		$config['support_improved_repeaters'] = false;

		if ( empty( $config['defaults'] ) || ! is_array( $config['defaults'] ) ) {
			$config['defaults'] = array(
				'elements'                              => $this->get_default_children_elements(),
				'elements_title'                        => $this->get_default_children_title(),
				'elements_placeholder_selector'         => $this->get_default_children_placeholder_selector(),
				'child_container_placeholder_selector'  => $this->get_default_children_container_placeholder_selector(),
				'repeater_title_setting'                => $this->get_default_repeater_title_setting_key(),
			);
		}

		return $config;
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_button', array( 'label' => esc_html__( 'Button', 'techoven-aew' ) ) );
		$this->add_control( 'button_text', array(
			'label' => esc_html__( 'Text', 'techoven-aew' ), 'type' => Controls_Manager::TEXT,
			'default' => esc_html__( 'View Details', 'techoven-aew' ), 'label_block' => true,
			'dynamic' => array( 'active' => true ),
		) );
		$this->add_control( 'button_icon', array( 'label' => esc_html__( 'Icon', 'techoven-aew' ), 'type' => Controls_Manager::ICONS ) );
		$this->add_control( 'icon_position', array(
			'label' => esc_html__( 'Icon Position', 'techoven-aew' ), 'type' => Controls_Manager::CHOOSE, 'default' => 'after',
			'options' => array(
				'before' => array( 'title' => esc_html__( 'Before', 'techoven-aew' ), 'icon' => 'eicon-h-align-left' ),
				'after' => array( 'title' => esc_html__( 'After', 'techoven-aew' ), 'icon' => 'eicon-h-align-right' ),
			),
			'toggle' => false, 'condition' => array( 'button_icon[value]!' => '' ),
		) );
		$this->add_control( 'button_icon_color', array(
			'label' => esc_html__( 'Icon Color', 'techoven-aew' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger i' => 'color: {{VALUE}};', '{{WRAPPER}} .toaew-popup-button__trigger svg' => 'fill: {{VALUE}}; color: {{VALUE}};' ),
			'condition' => array( 'button_icon[value]!' => '' ),
		) );
		$this->add_responsive_control( 'button_icon_spacing', array(
			'label' => esc_html__( 'Icon Spacing', 'techoven-aew' ), 'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 50 ), 'em' => array( 'min' => 0, 'max' => 3 ) ),
			'default' => array( 'unit' => 'px', 'size' => 8 ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger' => 'gap: {{SIZE}}{{UNIT}};' ),
			'condition' => array( 'button_icon[value]!' => '' ),
		) );
		$this->add_responsive_control( 'button_icon_size', array(
			'label' => esc_html__( 'Icon Size', 'techoven-aew' ), 'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ),
			'range' => array( 'px' => array( 'min' => 8, 'max' => 100 ), 'em' => array( 'min' => 0.5, 'max' => 5 ) ),
			'default' => array( 'unit' => 'px', 'size' => 18 ),
			'selectors' => array(
				'{{WRAPPER}} .toaew-popup-button__trigger .elementor-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .toaew-popup-button__trigger .elementor-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .toaew-popup-button__trigger > i' => 'font-size: {{SIZE}}{{UNIT}};',
			),
			'condition' => array( 'button_icon[value]!' => '' ),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_popup', array( 'label' => esc_html__( 'Popup Settings', 'techoven-aew' ) ) );
		$this->add_control( 'popup_label', array(
			'label' => esc_html__( 'Popup Accessible Label', 'techoven-aew' ), 'type' => Controls_Manager::TEXT,
			'default' => esc_html__( 'Additional details', 'techoven-aew' ), 'label_block' => true,
		) );
		$this->add_control( 'close_button', array(
			'label' => esc_html__( 'Show Close Button', 'techoven-aew' ), 'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes', 'default' => 'yes',
		) );
		$this->add_control( 'close_position', array(
			'label' => esc_html__( 'Close Button Position', 'techoven-aew' ), 'type' => Controls_Manager::SELECT, 'default' => 'top-right',
			'options' => array( 'top-right' => esc_html__( 'Top Right', 'techoven-aew' ), 'top-left' => esc_html__( 'Top Left', 'techoven-aew' ), 'bottom-right' => esc_html__( 'Bottom Right', 'techoven-aew' ), 'bottom-left' => esc_html__( 'Bottom Left', 'techoven-aew' ) ),
			'condition' => array( 'close_button' => 'yes' ),
		) );
		$this->add_control( 'close_on_overlay', array(
			'label' => esc_html__( 'Close on Overlay Click', 'techoven-aew' ), 'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes', 'default' => 'yes',
		) );
		$this->add_control( 'close_on_escape', array(
			'label' => esc_html__( 'Close on Escape Key', 'techoven-aew' ), 'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes', 'default' => 'yes',
		) );
		$this->add_responsive_control( 'popup_width', array(
			'label' => esc_html__( 'Popup Width', 'techoven-aew' ), 'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%', 'vw' ),
			'range' => array( 'px' => array( 'min' => 280, 'max' => 1400 ), '%' => array( 'min' => 40, 'max' => 100 ), 'vw' => array( 'min' => 30, 'max' => 100 ) ),
			'default' => array( 'unit' => 'px', 'size' => 760 ),
			'tablet_default' => array( 'unit' => '%', 'size' => 85 ), 'mobile_default' => array( 'unit' => '%', 'size' => 94 ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__dialog' => 'width: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'popup_max_height', array(
			'label' => esc_html__( 'Popup Max Height', 'techoven-aew' ), 'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'vh' ),
			'range' => array( 'px' => array( 'min' => 240, 'max' => 1200 ), 'vh' => array( 'min' => 40, 'max' => 100 ) ),
			'default' => array( 'unit' => 'vh', 'size' => 85 ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__dialog' => 'max-height: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_control( 'popup_position', array(
			'label' => esc_html__( 'Vertical Position', 'techoven-aew' ), 'type' => Controls_Manager::SELECT, 'default' => 'center',
			'options' => array( 'center' => esc_html__( 'Center', 'techoven-aew' ), 'top' => esc_html__( 'Top', 'techoven-aew' ), 'bottom' => esc_html__( 'Bottom', 'techoven-aew' ) ),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_button', array( 'label' => esc_html__( 'Button', 'techoven-aew' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'button_typography', 'selector' => '{{WRAPPER}} .toaew-popup-button__trigger' ) );
		$this->start_controls_tabs( 'button_colors' );
		$this->start_controls_tab( 'button_normal', array( 'label' => esc_html__( 'Normal', 'techoven-aew' ) ) );
		$this->add_control( 'button_color', array(
			'label' => esc_html__( 'Text Color', 'techoven-aew' ), 'type' => Controls_Manager::COLOR, 'default' => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'button_background', array(
			'label' => esc_html__( 'Background', 'techoven-aew' ), 'type' => Controls_Manager::COLOR, 'default' => '#222222',
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger' => 'background-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', array( 'label' => esc_html__( 'Hover', 'techoven-aew' ) ) );
		$this->add_control( 'button_hover_color', array(
			'label' => esc_html__( 'Text Color', 'techoven-aew' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger:hover' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'button_hover_background', array(
			'label' => esc_html__( 'Background', 'techoven-aew' ), 'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger:hover' => 'background-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'button_padding', array(
			'label' => esc_html__( 'Padding', 'techoven-aew' ), 'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', '%' ),
			'default' => array( 'top' => 12, 'right' => 22, 'bottom' => 12, 'left' => 22, 'unit' => 'px', 'isLinked' => false ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'button_radius', array(
			'label' => esc_html__( 'Border Radius', 'techoven-aew' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__trigger' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'button_shadow', 'selector' => '{{WRAPPER}} .toaew-popup-button__trigger' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_popup', array( 'label' => esc_html__( 'Popup', 'techoven-aew' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'overlay_color', array(
			'label' => esc_html__( 'Overlay Color', 'techoven-aew' ), 'type' => Controls_Manager::COLOR, 'default' => 'rgba(0,0,0,0.65)',
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button' => '--toaew-popup-overlay: {{VALUE}};' ),
		) );
		$this->add_control( 'popup_background', array(
			'label' => esc_html__( 'Popup Background', 'techoven-aew' ), 'type' => Controls_Manager::COLOR, 'default' => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__dialog' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'popup_radius', array(
			'label' => esc_html__( 'Popup Border Radius', 'techoven-aew' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ),
			'default' => array( 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px', 'isLinked' => true ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__dialog' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'popup_padding', array(
			'label' => esc_html__( 'Popup Padding', 'techoven-aew' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', '%' ),
			'default' => array( 'top' => 32, 'right' => 32, 'bottom' => 32, 'left' => 32, 'unit' => 'px', 'isLinked' => true ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'popup_shadow', 'selector' => '{{WRAPPER}} .toaew-popup-button__dialog' ) );
		$this->add_control( 'close_color', array(
			'label' => esc_html__( 'Close Icon Color', 'techoven-aew' ), 'type' => Controls_Manager::COLOR, 'default' => '#222222',
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__close' => 'color: {{VALUE}};' ),
			'condition' => array( 'close_button' => 'yes' ),
		) );
		$this->add_control( 'close_background', array(
			'label' => esc_html__( 'Close Button Background', 'techoven-aew' ), 'type' => Controls_Manager::COLOR, 'default' => 'rgba(0,0,0,0.06)',
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__close' => 'background-color: {{VALUE}};' ),
			'condition' => array( 'close_button' => 'yes' ),
		) );
		$this->add_responsive_control( 'close_padding', array(
			'label' => esc_html__( 'Close Button Padding', 'techoven-aew' ), 'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', '%' ), 'default' => array( 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__close' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			'condition' => array( 'close_button' => 'yes' ),
		) );
		$this->add_responsive_control( 'close_radius', array(
			'label' => esc_html__( 'Close Button Border Radius', 'techoven-aew' ), 'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ), 'default' => array( 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__close' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			'condition' => array( 'close_button' => 'yes' ),
		) );
		$this->add_responsive_control( 'close_size', array(
			'label' => esc_html__( 'Close Icon Size', 'techoven-aew' ), 'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em' ), 'range' => array( 'px' => array( 'min' => 10, 'max' => 60 ), 'em' => array( 'min' => 0.5, 'max' => 4 ) ),
			'default' => array( 'unit' => 'px', 'size' => 24 ),
			'selectors' => array( '{{WRAPPER}} .toaew-popup-button__close' => 'font-size: {{SIZE}}{{UNIT}};' ),
			'condition' => array( 'close_button' => 'yes' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$id = 'toaew-popup-' . $this->get_id();
		$text = isset( $s['button_text'] ) ? $s['button_text'] : '';
		$title = ! empty( $s['popup_label'] ) ? $s['popup_label'] : esc_html__( 'Additional details', 'techoven-aew' );
		$position = in_array( $s['popup_position'] ?? 'center', array( 'center', 'top', 'bottom' ), true ) ? $s['popup_position'] : 'center';
		$close_position = in_array( $s['close_position'] ?? 'top-right', array( 'top-right', 'top-left', 'bottom-right', 'bottom-left' ), true ) ? $s['close_position'] : 'top-right';

		$this->add_render_attribute( 'root', array(
			'class' => array( 'toaew-popup-button', 'toaew-popup-button--' . $position ),
			'data-close-overlay' => ( 'yes' === ( $s['close_on_overlay'] ?? 'yes' ) ) ? 'yes' : 'no',
			'data-close-escape' => ( 'yes' === ( $s['close_on_escape'] ?? 'yes' ) ) ? 'yes' : 'no',
		) );
		$this->add_render_attribute( 'trigger', array(
			'class' => 'toaew-popup-button__trigger', 'type' => 'button',
			'aria-haspopup' => 'dialog', 'aria-controls' => $id, 'aria-expanded' => 'false',
		) );
		$this->add_render_attribute( 'overlay', array( 'id' => $id, 'class' => 'toaew-popup-button__overlay', 'hidden' => 'hidden' ) );
		?>
		<div <?php $this->print_render_attribute_string( 'root' ); ?>>
			<button <?php $this->print_render_attribute_string( 'trigger' ); ?>>
				<?php if ( ! empty( $s['button_icon']['value'] ) && 'before' === ( $s['icon_position'] ?? 'after' ) ) : ?>
					<?php \Elementor\Icons_Manager::render_icon( $s['button_icon'], array( 'aria-hidden' => 'true' ) ); ?>
				<?php endif; ?>
				<span class="toaew-popup-button__label"><?php echo esc_html( $text ); ?></span>
				<?php if ( ! empty( $s['button_icon']['value'] ) && 'after' === ( $s['icon_position'] ?? 'after' ) ) : ?>
					<?php \Elementor\Icons_Manager::render_icon( $s['button_icon'], array( 'aria-hidden' => 'true' ) ); ?>
				<?php endif; ?>
			</button>
			<div <?php $this->print_render_attribute_string( 'overlay' ); ?>>
				<div class="toaew-popup-button__dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $title ); ?>" tabindex="-1">
					<?php if ( 'yes' === ( $s['close_button'] ?? 'yes' ) ) : ?>
						<button class="toaew-popup-button__close toaew-popup-button__close--<?php echo esc_attr( $close_position ); ?>" type="button" aria-label="<?php echo esc_attr__( 'Close popup', 'techoven-aew' ); ?>"><span aria-hidden="true">&times;</span></button>
					<?php endif; ?>
					<div class="toaew-popup-button__content">
						<?php $this->print_child( 0 ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
	/**
	 * Elementor editor preview template.
	 *
	 * The nested-elements view inserts the native child Container into
	 * .toaew-popup-button__content after this template is rendered.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<div class="toaew-popup-button">
			<button class="toaew-popup-button__trigger" type="button" aria-haspopup="dialog" aria-expanded="false">
				<# if ( settings.button_icon && settings.button_icon.value && settings.icon_position === 'before' ) { #>
					<span class="toaew-popup-button__icon elementor-icon">{{{ elementor.helpers.renderIcon( view, settings.button_icon, { 'aria-hidden': true }, 'i' , 'object' ).value }}}</span>
				<# } #>
				<span class="toaew-popup-button__label">{{{ settings.button_text }}}</span>
				<# if ( settings.button_icon && settings.button_icon.value && settings.icon_position !== 'before' ) { #>
					<span class="toaew-popup-button__icon elementor-icon">{{{ elementor.helpers.renderIcon( view, settings.button_icon, { 'aria-hidden': true }, 'i' , 'object' ).value }}}</span>
				<# } #>
			</button>
			<div class="toaew-popup-button__overlay">
				<div class="toaew-popup-button__dialog" role="dialog" aria-modal="true">
					<button class="toaew-popup-button__close toaew-popup-button__close--{{ settings.close_position || 'top-right' }}" type="button" aria-label="<?php echo esc_attr__( 'Close popup preview', 'techoven-aew' ); ?>"><span aria-hidden="true">&times;</span></button>
					<div class="toaew-popup-button__content"></div>
				</div>
			</div>
		</div>
		<?php
	}

}
