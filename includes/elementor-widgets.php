<?php
/**
 * Elementor widgets.
 *
 * @since 1.2
 */
defined( 'ABSPATH' ) || exit;

class REM_Woo_Estato_Pricing_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'rem_pricing_table';
	}

	public function get_title() {
		return __( 'Package Pricing Table', 'woo-estato' );
	}

	public function get_icon() {
		return 'eicon-price-table';
	}

	public function get_categories() {
		return array( 'real-estate-manager' );
	}

	public function get_style_depends() {
		return array( 'woo-estato' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Pricing Table', 'woo-estato' ) ) );
		$this->add_control( 'info', array(
			'type' => \Elementor\Controls_Manager::RAW_HTML,
			'raw'  => esc_html__( 'Add and edit packages in Real Estate Manager > Woo Estato Settings.', 'woo-estato' ),
		) );
		$this->add_control( 'highlight_label', array(
			'label'   => __( 'Highlight Label', 'woo-estato' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => __( 'Recommended', 'woo-estato' ),
		) );
		$this->add_control( 'button_text', array(
			'label'       => __( 'Button Text', 'woo-estato' ),
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => __( 'Choose %name%', 'woo-estato' ),
			'description' => __( 'Use %name% for the package name.', 'woo-estato' ),
		) );
		$this->add_control( 'note', array(
			'label'        => __( 'Payment Note', 'woo-estato' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'colors', array(
			'label' => __( 'Colors', 'woo-estato' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		) );
		$colors = array(
			'main'        => array( __( 'Highlighted Package', 'woo-estato' ), '--we-main' ),
			'on_main'     => array( __( 'Highlighted Package Text', 'woo-estato' ), '--we-on-main' ),
			'btn'         => array( __( 'Highlighted Button', 'woo-estato' ), '--we-hi-btn' ),
			'btn_text'    => array( __( 'Highlighted Button Text', 'woo-estato' ), '--we-hi-btn-text' ),
		);
		foreach ( $colors as $key => $color ) {
			$this->add_control( $key . '_color', array(
				'label'     => $color[0],
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .we-pricing' => $color[1] . ': {{VALUE}};' ),
			) );
		}
		$this->end_controls_section();
	}

	protected function render() {
		global $woo_estato;
		$s = $this->get_settings_for_display();
		echo $woo_estato->show_pricing_table( array( // phpcs:ignore -- escaped in the template.
			'highlight_label' => $s['highlight_label'],
			'button_text'     => $s['button_text'],
			'note'            => 'yes' === $s['note'] ? 'yes' : 'no',
		) );
	}
}

class REM_Woo_Estato_Package_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'rem_my_package';
	}

	public function get_title() {
		return __( 'My Package', 'woo-estato' );
	}

	public function get_icon() {
		return 'eicon-skill-bar';
	}

	public function get_categories() {
		return array( 'real-estate-manager' );
	}

	public function get_style_depends() {
		return array( 'woo-estato' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'My Package', 'woo-estato' ) ) );
		$this->add_control( 'info', array(
			'type' => \Elementor\Controls_Manager::RAW_HTML,
			'raw'  => esc_html__( 'Shows the package of the logged in agent. Visitors see nothing.', 'woo-estato' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		global $woo_estato;
		echo $woo_estato->show_pakage_detail(); // phpcs:ignore -- escaped in the template.
	}
}
