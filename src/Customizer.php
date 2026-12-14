<?php
/**
 * AyeCode UI Customizer Integration
 *
 * Handles WordPress Customizer settings for AyeCode UI colors and options.
 *
 * @package AyeCode\UI
 */

namespace AyeCode\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customizer class.
 *
 * Manages WordPress Customizer integration. Hooks are registered by Loader,
 * not in this constructor.
 */
class Customizer {

	/**
	 * Singleton instance.
	 *
	 * @var Customizer|null
	 */
	private static ?Customizer $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Customizer
	 */
	public static function instance(): Customizer {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {}

	/**
	 * Register customizer settings.
	 *
	 * @param \WP_Customize_Manager $wp_customize WordPress Customizer object.
	 * @return void
	 */
	public function register_customizer_settings( $wp_customize ): void {
		$wp_customize->add_section(
			'aui_settings',
			[
				'title'    => __( 'AyeCode UI', 'ayecode-connect' ),
				'priority' => 120,
			]
		);

		$wp_customize->add_setting(
			'aui_options[color_primary]',
			[
				'default'           => AUI_PRIMARY_COLOR,
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
				'transport'         => 'refresh',
			]
		);

		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'color_primary',
				[
					'label'    => __( 'Primary Color', 'ayecode-connect' ),
					'section'  => 'aui_settings',
					'settings' => 'aui_options[color_primary]',
				]
			)
		);

		$wp_customize->add_setting(
			'aui_options[color_secondary]',
			[
				'default'           => AUI_SECONDARY_COLOR,
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
				'transport'         => 'refresh',
			]
		);

		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'color_secondary',
				[
					'label'    => __( 'Secondary Color', 'ayecode-connect' ),
					'section'  => 'aui_settings',
					'settings' => 'aui_options[color_secondary]',
				]
			)
		);
	}

	/**
	 * Add the custom palette colors to the grouped Super Duper color options.
	 *
	 * The solid and outline versions go in a group of their own. The subtle and
	 * emphasis versions join the group that already holds those of the main colors,
	 * which is where someone looking for a soft background or a strong text color
	 * looks first.
	 *
	 * @param array $options Color options, optgroup label => [ slug => label ].
	 * @param array $types   Color types requested.
	 * @return array Modified color options.
	 */
	public function add_palette_colors( array $options, array $types ): array {
		$custom = $this->get_custom_palette_colors( $types );
		$own    = $custom['core'] + $custom['outline'];

		foreach ( [ 'subtle', 'emphasis' ] as $variant ) {
			if ( ! $custom[ $variant ] ) {
				continue;
			}

			$after = 'dark-' . $variant;
			$added = false;

			foreach ( $options as $label => $group ) {
				if ( is_array( $group ) && isset( $group[ $after ] ) ) {
					$at                = array_search( $after, array_keys( $group ), true ) + 1;
					$options[ $label ] = array_slice( $group, 0, $at, true ) + $custom[ $variant ] + array_slice( $group, $at, null, true );
					$added             = true;
					break;
				}
			}

			if ( ! $added ) {
				$own += $custom[ $variant ];
			}
		}

		if ( $own ) {
			$options[ __( 'Custom Colors', 'ayecode-connect' ) ] = $own;
		}

		return $options;
	}

	/**
	 * Add the custom palette colors to the flat Super Duper color options.
	 *
	 * @param array $options Color options, slug => label.
	 * @param array $types   Color types requested.
	 * @return array Modified color options.
	 */
	public function add_palette_colors_flat( array $options, array $types ): array {
		return $options + array_merge( ...array_values( $this->get_custom_palette_colors( $types ) ) );
	}

	/**
	 * Get the colors added to the palette by the user or a design kit.
	 *
	 * They have the same classes as a main color (see
	 * CSS_Generator::custom_color_css()), so each is offered as a solid color, an
	 * outline, a subtle background or border, and an emphasis text color.
	 *
	 * @param array $types Color types requested.
	 * @return array<string, array<string, string>> Color labels keyed by option value,
	 *                                              under core, outline, subtle and emphasis.
	 */
	private function get_custom_palette_colors( array $types ): array {
		$colors = [
			'core'     => [],
			'outline'  => [],
			'subtle'   => [],
			'emphasis' => [],
		];

		foreach ( SettingsOrchestrator::get_added_palette_colors() as $slug => $color ) {
			if ( in_array( 'core', $types, true ) ) {
				$colors['core'][ $slug ] = $color['name'];
			}

			if ( in_array( 'outline', $types, true ) ) {
				/* translators: %s: color name */
				$colors['outline'][ 'outline-' . $slug ] = sprintf( __( '%s outline', 'ayecode-connect' ), $color['name'] );
			}

			if ( in_array( 'subtle', $types, true ) ) {
				/* translators: %s: color name */
				$colors['subtle'][ $slug . '-subtle' ] = sprintf( __( '%s Subtle', 'ayecode-connect' ), $color['name'] );
			}

			if ( in_array( 'emphasis', $types, true ) ) {
				/* translators: %s: color name */
				$colors['emphasis'][ $slug . '-emphasis' ] = sprintf( __( '%s Emphasis', 'ayecode-connect' ), $color['name'] );
			}
		}

		return $colors;
	}
}
