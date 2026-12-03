<?php
namespace JupiterX_Core\Raven\Modules\Layered_Parallax;

defined( 'ABSPATH' ) || die();

use Elementor\Controls_Manager;
use Elementor\Controls_Stack;
use Elementor\Plugin as Elementor;
use Elementor\Repeater;
use JupiterX_Core\Raven\Base\Module_Base;

/**
 * Layered Parallax: image layers inside a section or container, each moving
 * on scroll or mouse move at its own speed.
 *
 * Nothing is added to an element until it has a layer with an image, so
 * existing sections and containers render exactly as before.
 */
class Module extends Module_Base {

	/**
	 * Motion types that need a speed.
	 */
	const MOVING = [ 'scroll', 'h-scroll', 'mouse', 'zoom', 'rotate', 'blur', 'opacity' ];

	public function __construct() {
		parent::__construct();

		add_action( 'elementor/element/section/section_background/after_section_end', [ $this, 'register_controls' ], 20 );
		add_action( 'elementor/element/container/section_background/after_section_end', [ $this, 'register_controls' ], 20 );

		add_action( 'elementor/frontend/section/before_render', [ $this, 'before_render' ] );
		add_action( 'elementor/frontend/container/before_render', [ $this, 'before_render' ] );

		// Sections and containers render client-side in the editor.
		add_action( 'elementor/section/print_template', [ $this, 'print_template' ], 10, 2 );
		add_action( 'elementor/container/print_template', [ $this, 'print_template' ], 10, 2 );
	}

	public function get_name() {
		return 'layered-parallax';
	}

	public function register_controls( Controls_Stack $element ) {
		$element->start_controls_section(
			'section_raven_layered_parallax',
			[
				'tab' => Controls_Manager::TAB_STYLE,
				'label' => esc_html__( 'Layered Parallax', 'jupiterx-core' ),
			]
		);

		$repeater = new Repeater();

		$this->register_layer_controls( $repeater );

		$element->add_control(
			'raven_layered_parallax_layers',
			[
				'label' => esc_html__( 'Layers', 'jupiterx-core' ),
				'description' => esc_html__( 'Images placed in this section that move at their own speed as visitors scroll or move the mouse. Later layers sit on top.', 'jupiterx-core' ),
				'type' => Controls_Manager::REPEATER,
				'fields' => $repeater->get_controls(),
				'default' => [],
				'title_field' => '{{{ ( ' . wp_json_encode( self::get_motion_options() ) . ' )[ layer_motion ] || layer_motion }}}',
				'prevent_empty' => false,
				'render_type' => 'template',
			]
		);

		$element->end_controls_section();
	}

	/**
	 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
	 */
	private function register_layer_controls( Repeater $repeater ) {
		// In a boxed container the layers sit inside .e-con-inner.
		$layer_selector = '{{WRAPPER}} > {{CURRENT_ITEM}}, {{WRAPPER}} > .e-con-inner > {{CURRENT_ITEM}}';
		$image_selector = '{{WRAPPER}} > {{CURRENT_ITEM}} > .raven-layered-parallax__image, {{WRAPPER}} > .e-con-inner > {{CURRENT_ITEM}} > .raven-layered-parallax__image';

		$repeater->add_responsive_control(
			'layer_image',
			[
				'label' => esc_html__( 'Image', 'jupiterx-core' ),
				'type' => Controls_Manager::MEDIA,
				'dynamic' => [ 'active' => true ],
				'selectors' => [
					$image_selector => 'background-image: url("{{URL}}");',
				],
			]
		);

		$repeater->add_control(
			'layer_motion',
			[
				'label' => esc_html__( 'Motion', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'scroll',
				'options' => self::get_motion_options(),
				'separator' => 'before',
			]
		);

		$repeater->add_control(
			'layer_speed',
			[
				'label' => esc_html__( 'Speed', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'default' => [
					'unit' => 'px',
					'size' => 50,
				],
				'range' => [
					'px' => [
						'min' => 1,
						'max' => 100,
					],
				],
				'condition' => [
					'layer_motion' => self::MOVING,
				],
			]
		);

		// One saved setting for every motion ('1' / '-1'), worded for the
		// chosen motion in the editor.
		$repeater->add_control(
			'layer_direction',
			[
				'label' => esc_html__( 'Direction', 'jupiterx-core' ),
				'description' => esc_html__( 'Where the image moves inside the section while scrolling down.', 'jupiterx-core' ),
				'type' => 'raven_contextual_select',
				'default' => '1',
				'options' => [
					'1' => esc_html__( 'Down / Right / Clockwise', 'jupiterx-core' ),
					'-1' => esc_html__( 'Up / Left / Counterclockwise', 'jupiterx-core' ),
				],
				'context_setting' => 'layer_motion',
				'context_options' => [
					'scroll' => [
						'1' => esc_html__( 'Down', 'jupiterx-core' ),
						'-1' => esc_html__( 'Up', 'jupiterx-core' ),
					],
					'h-scroll' => [
						'1' => esc_html__( 'Right', 'jupiterx-core' ),
						'-1' => esc_html__( 'Left', 'jupiterx-core' ),
					],
					'rotate' => [
						'1' => esc_html__( 'Clockwise', 'jupiterx-core' ),
						'-1' => esc_html__( 'Counterclockwise', 'jupiterx-core' ),
					],
				],
				'condition' => [
					'layer_motion' => [ 'scroll', 'h-scroll', 'rotate' ],
				],
			]
		);

		$repeater->add_control(
			'layer_effect_direction',
			[
				'label' => esc_html__( 'Effect', 'jupiterx-core' ),
				'type' => 'raven_contextual_select',
				'default' => 'fade-in',
				'options' => [
					'fade-in' => esc_html__( 'Grows while scrolling down', 'jupiterx-core' ),
					'fade-out' => esc_html__( 'Fades while scrolling down', 'jupiterx-core' ),
				],
				'context_setting' => 'layer_motion',
				'context_options' => [
					'blur' => [
						'fade-in' => esc_html__( 'Sharp, then blurs', 'jupiterx-core' ),
						'fade-out' => esc_html__( 'Blurred, then sharpens', 'jupiterx-core' ),
					],
					'opacity' => [
						'fade-in' => esc_html__( 'Faded, then appears', 'jupiterx-core' ),
						'fade-out' => esc_html__( 'Visible, then fades out', 'jupiterx-core' ),
					],
				],
				'condition' => [
					'layer_motion' => [ 'blur', 'opacity' ],
				],
			]
		);

		// Saved layers have no value here and keep starting as the section
		// enters the screen, so they look as before.
		$repeater->add_control(
			'layer_effect_start',
			[
				'label' => esc_html__( 'Effect Starts', 'jupiterx-core' ),
				'description' => esc_html__( 'The effect ends as the section leaves the top of the screen. At rest starts it where the section first shows, so a section already on screen when the page loads begins in the Effect\'s start state.', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => '',
				'options' => [
					'' => esc_html__( 'As the section enters the screen', 'jupiterx-core' ),
					'rest' => esc_html__( 'At rest, where the section first shows', 'jupiterx-core' ),
				],
				'condition' => [
					'layer_motion' => [ 'blur', 'opacity' ],
				],
			]
		);

		$repeater->add_responsive_control(
			'layer_x',
			[
				'label' => esc_html__( 'Horizontal Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'default' => [
					'unit' => '%',
					'size' => 50,
				],
				'range' => [
					'%' => [
						'min' => -50,
						'max' => 150,
					],
				],
				'separator' => 'before',
				'selectors' => [
					$image_selector => 'background-position-x: {{SIZE}}%;',
				],
			]
		);

		$repeater->add_responsive_control(
			'layer_y',
			[
				'label' => esc_html__( 'Vertical Position', 'jupiterx-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'default' => [
					'unit' => '%',
					'size' => 50,
				],
				'range' => [
					'%' => [
						'min' => -50,
						'max' => 150,
					],
				],
				'selectors' => [
					$image_selector => 'background-position-y: {{SIZE}}%;',
				],
			]
		);

		$repeater->add_responsive_control(
			'layer_size',
			[
				'label' => esc_html__( 'Size', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => [
					'auto' => esc_html__( 'Original', 'jupiterx-core' ),
					'cover' => esc_html__( 'Cover', 'jupiterx-core' ),
					'contain' => esc_html__( 'Contain', 'jupiterx-core' ),
				],
				// Cover fills the box grown to cover the motion range.
				'selectors_dictionary' => [
					'cover' => 'cover; background-origin: padding-box',
				],
				'selectors' => [
					$image_selector => 'background-size: {{VALUE}};',
				],
			]
		);

		$repeater->add_control(
			'layer_z_index',
			[
				'label' => esc_html__( 'Z-Index', 'jupiterx-core' ),
				'description' => esc_html__( 'Above 0 puts the layer over the section content.', 'jupiterx-core' ),
				'type' => Controls_Manager::NUMBER,
				'min' => -10,
				'max' => 999,
				'selectors' => [
					$layer_selector => 'z-index: {{VALUE}};',
				],
				// Below 0 the script places the layer behind the content.
				'render_type' => 'template',
			]
		);

		$devices = self::get_devices();

		$repeater->add_control(
			'layer_devices',
			[
				'label' => esc_html__( 'Show On', 'jupiterx-core' ),
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'label_block' => true,
				'default' => array_keys( $devices ),
				'options' => $devices,
			]
		);
	}

	public static function get_motion_options() {
		return [
			'none' => esc_html__( 'None (static)', 'jupiterx-core' ),
			'scroll' => esc_html__( 'Vertical scroll', 'jupiterx-core' ),
			'h-scroll' => esc_html__( 'Horizontal scroll', 'jupiterx-core' ),
			'mouse' => esc_html__( 'Mouse move', 'jupiterx-core' ),
			'zoom' => esc_html__( 'Zoom on scroll', 'jupiterx-core' ),
			'rotate' => esc_html__( 'Rotate on scroll', 'jupiterx-core' ),
			'blur' => esc_html__( 'Blur on scroll', 'jupiterx-core' ),
			'opacity' => esc_html__( 'Fade on scroll', 'jupiterx-core' ),
		];
	}

	/**
	 * Active devices, largest first: device name → label.
	 *
	 * @return array
	 */
	public static function get_devices() {
		$devices = [];

		foreach ( Elementor::$instance->breakpoints->get_active_breakpoints() as $name => $breakpoint ) {
			if ( 'widescreen' === $name ) {
				$devices[ $name ] = $breakpoint->get_label();
			}
		}

		$devices['desktop'] = esc_html__( 'Desktop', 'jupiterx-core' );

		foreach ( array_reverse( Elementor::$instance->breakpoints->get_active_breakpoints(), true ) as $name => $breakpoint ) {
			if ( 'widescreen' !== $name ) {
				$devices[ $name ] = $breakpoint->get_label();
			}
		}

		return $devices;
	}

	/**
	 * Layers with an image on at least one device, ready for the script.
	 *
	 * @param array $layers Saved layers.
	 * @return array
	 */
	public static function get_layers_data( $layers ) {
		$data = [];

		if ( ! is_array( $layers ) ) {
			return $data;
		}

		$devices = array_keys( self::get_devices() );

		foreach ( $layers as $layer ) {
			if ( self::has_image( $layer ) ) {
				$data[] = self::get_layer_data( $layer, $devices );
			}
		}

		return $data;
	}

	private static function get_layer_data( array $layer, array $devices ) {
		$layer += [
			'_id' => '',
			'layer_motion' => 'scroll',
			'layer_speed' => [],
			'layer_direction' => '1',
			'layer_effect_direction' => 'fade-in',
			'layer_effect_start' => '',
			'layer_z_index' => '',
			'layer_devices' => $devices,
		];

		$speed = isset( $layer['layer_speed']['size'] ) && '' !== $layer['layer_speed']['size'] ? (float) $layer['layer_speed']['size'] : 50;
		$shown = is_array( $layer['layer_devices'] ) ? $layer['layer_devices'] : $devices;

		$data = [
			'id' => sanitize_key( $layer['_id'] ),
			'motion' => array_key_exists( $layer['layer_motion'], self::get_motion_options() ) ? $layer['layer_motion'] : 'scroll',
			'speed' => $speed,
			'direction' => '-1' === (string) $layer['layer_direction'] ? -1 : 1,
			'effect' => 'fade-out' === $layer['layer_effect_direction'] ? 'fade-out' : 'fade-in',
			'hide' => array_values( array_diff( $devices, $shown ) ),
			'behind' => is_numeric( $layer['layer_z_index'] ) && $layer['layer_z_index'] < 0,
		];

		// Only when chosen, so saved layers print the same data as before.
		if ( 'rest' === $layer['layer_effect_start'] ) {
			$data['start'] = 'rest';
		}

		return $data;
	}

	private static function has_image( $layer ) {
		foreach ( $layer as $key => $value ) {
			if ( 0 === strpos( $key, 'layer_image' ) && ! empty( $value['url'] ) ) {
				return true;
			}
		}

		return ! empty( $layer['__dynamic__'] ) && is_array( $layer['__dynamic__'] ) && preg_grep( '/^layer_image/', array_keys( $layer['__dynamic__'] ) );
	}

	public function before_render( $element ) {
		$layers = $element->get_settings( 'raven_layered_parallax_layers' );

		if ( empty( $layers ) ) {
			return;
		}

		$data = self::get_layers_data( $layers );

		if ( empty( $data ) ) {
			return;
		}

		$element->add_render_attribute( '_wrapper', [
			'class' => 'raven-layered-parallax',
			'data-raven-layered-parallax' => wp_json_encode( $data ),
		] );
	}

	/**
	 * Prints the layers straight into the editor preview.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
	 */
	public function print_template( $template, $element ) {
		if ( ! $template ) {
			return $template;
		}

		ob_start();
		?>
		<# if ( settings.raven_layered_parallax_layers && settings.raven_layered_parallax_layers.length ) {
			var ravenLayerDevices = <?php echo wp_json_encode( array_keys( self::get_devices() ) ); ?>;

			_.each( settings.raven_layered_parallax_layers, function( layer ) {
				var ravenHasImage = _.some( _.keys( layer ), function( key ) {
					return 0 === key.indexOf( 'layer_image' ) && layer[ key ] && layer[ key ].url;
				} );

				if ( ! ravenHasImage ) {
					return;
				}

				var ravenShown = _.isArray( layer.layer_devices ) ? layer.layer_devices : ravenLayerDevices,
					ravenHidden = _.map( _.difference( ravenLayerDevices, ravenShown ), function( device ) {
						return 'elementor-hidden-' + device;
					} ).join( ' ' ),
					ravenSpeed = layer.layer_speed && '' !== layer.layer_speed.size ? layer.layer_speed.size : 50,
					ravenBehind = Number( layer.layer_z_index ) < 0 ? 'raven-layered-parallax__layer--behind' : '',
					ravenStart = 'rest' === layer.layer_effect_start ? ' data-start="rest"' : '';
				#>
				<div class="raven-layered-parallax__layer raven-layered-parallax__layer--{{ layer.layer_motion }} elementor-repeater-item-{{ layer._id }} {{ ravenHidden }} {{ ravenBehind }}" data-motion="{{ layer.layer_motion }}" data-speed="{{ ravenSpeed }}" data-direction="{{ '-1' === String( layer.layer_direction ) ? -1 : 1 }}" data-effect="{{ layer.layer_effect_direction }}"{{{ ravenStart }}}><div class="raven-layered-parallax__image"></div></div>
			<# } );
		} #>
		<?php
		$layers_template = ob_get_clean();

		return $layers_template . $template;
	}
}
