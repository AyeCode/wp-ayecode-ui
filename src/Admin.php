<?php
/**
 * AyeCode UI Admin Interface
 *
 * Handles the admin settings page using the AyeCode Settings Framework.
 *
 * @package AyeCode\UI
 */

namespace AyeCode\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class.
 *
 * Manages the admin interface and settings page. Hooks are registered by
 * Loader, not in this constructor.
 */
class Admin extends \AyeCode\SettingsFramework\Settings_Framework {

	/**
	 * Singleton instance.
	 *
	 * @var Admin|null
	 */
	private static ?Admin $instance = null;

	/**
	 * Package name.
	 *
	 * @var string
	 */
	protected $plugin_name = 'AyeCode UI';

	/**
	 * Option name for settings.
	 *
	 * @var string
	 */
	protected $option_name = 'ayecode-ui-settings';

	/**
	 * Page slug.
	 *
	 * @var string
	 */
	protected $page_slug = 'ayecode-ui-settings';

	/**
	 * Menu title.
	 *
	 * @var string
	 */
	protected $menu_title = 'AyeCode UI';

	/**
	 * Page title.
	 *
	 * @var string
	 */
	protected $page_title = 'Settings';

	/**
	 * Menu icon.
	 *
	 * @var string
	 */
	protected $menu_icon = 'dashicons-admin-settings';

	/**
	 * Menu position.
	 *
	 * @var int
	 */
	protected $menu_position = 80;

	/**
	 * Parent page slug.
	 *
	 * @var string
	 */
	protected $parent_slug = 'options-general.php';

	/**
	 * Get singleton instance.
	 *
	 * @return Admin
	 */
	public static function instance(): Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();
	}

	/**
	 * Get the settings configuration.
	 *
	 * @return array Configuration array with sections and fields.
	 */
	public function get_config(): array {
		$overrides        = apply_filters( 'ayecode_ui_settings', [], [], [] );
		$current_settings = get_option( $this->option_name, [] );
		$version          = AYECODE_UI_VERSION;

		return [
			// array_filter: the Performance section is empty on sites where it does not apply.
			'sections' => array_values(
				array_filter(
					[
						[
							'id'          => 'bootstrap',
							'name'        => __( 'Bootstrap Version', 'ayecode-connect' ),
							'icon'        => 'fa-solid fa-code',
							'description' => __( 'This package now only supports Bootstrap 5.3+ (with dark mode support).', 'ayecode-connect' ),
							'fields'      => [
								[
									'id'               => 'bs_ver',
									'type'             => 'select',
									'label'            => __( 'Bootstrap Version', 'ayecode-connect' ),
									'description'      => __( 'Select the Bootstrap version to use.', 'ayecode-connect' ),
									'options'          => apply_filters(
										'ayecode_ui_versions',
										[
											'5dm' => __( 'Bootstrap 5.3+ (Dark Mode) - v3.0', 'ayecode-connect' ),
										],
										$current_settings,
										$overrides
									),
									'default'          => '5dm',
									'extra_attributes' => ! empty( $overrides['bs_ver'] ) ? [ 'disabled' => true ] : [],
								],
							],
						],

						[
							'id'     => 'loading',
							'name'   => __( 'Asset Loading', 'ayecode-connect' ),
							'icon'   => 'fa-solid fa-bolt',
							'fields' => [
								[
									'id'          => 'load_mode',
									'type'        => 'select',
									'label'       => __( 'Load Mode', 'ayecode-connect' ),
									'description' => __( 'When the AyeCode UI styles and scripts load on the front end. Auto loads them only on pages that use AyeCode blocks.', 'ayecode-connect' ),
									'options'     => [
										'auto'   => __( 'Auto (recommended) - only on pages that need them', 'ayecode-connect' ),
										'always' => __( 'Always - on every page', 'ayecode-connect' ),
										'manual' => __( 'Manual - never, a developer loads them in code', 'ayecode-connect' ),
									],
									'default'     => 'auto',
								],
							],
						],

						$this->performance_section( $current_settings ),

						[
							'id'     => 'frontend',
							'name'   => __( 'Frontend', 'ayecode-connect' ),
							'icon'   => 'fa-solid fa-display',
							'fields' => [
								[
									'id'               => 'css',
									'type'             => 'select',
									'label'            => __( 'Load CSS', 'ayecode-connect' ),
									'options'          => [
										'compatibility' => __( 'Compatibility Mode (default)', 'ayecode-connect' ),
										'core'          => __( 'Full Mode', 'ayecode-connect' ),
										''              => __( 'Disabled', 'ayecode-connect' ),
									],
									'default'          => 'compatibility',
									'extra_attributes' => ! empty( $overrides['css'] ) ? [ 'disabled' => true ] : [],
								],
								[
									'id'               => 'js',
									'type'             => 'select',
									'label'            => __( 'Load JS', 'ayecode-connect' ),
									'options'          => [
										'core-popper' => __( 'Core + Popper (default)', 'ayecode-connect' ),
										'popper'      => __( 'Popper', 'ayecode-connect' ),
										'required'    => __( 'Required functions only', 'ayecode-connect' ),
										''            => __( 'Disabled (not recommended)', 'ayecode-connect' ),
									],
									'default'          => 'core-popper',
									'extra_attributes' => ! empty( $overrides['js'] ) ? [ 'disabled' => true ] : [],
								],
								[
									'id'               => 'html_font_size',
									'type'             => 'number',
									'label'            => __( 'HTML Font Size (px)', 'ayecode-connect' ),
									'description'      => __( 'Our font sizing is rem (responsive based) here you can set the html font size in-case your theme is setting it too low.', 'ayecode-connect' ),
									'default'          => 16,
									'min'              => 10,
									'max'              => 24,
									'placeholder'      => '16',
									'extra_attributes' => ! empty( $overrides['html_font_size'] ) ? [ 'disabled' => true ] : [],
								],
								[
									'id'          => 'toast_style',
									'type'        => 'select',
									'label'       => __( 'Notification Style', 'ayecode-connect' ),
									'description' => __( 'How the small pop-up notifications (toasts) look on the front end.', 'ayecode-connect' ),
									'options'     => [
										'default'  => __( 'Default - neutral with a colored icon', 'ayecode-connect' ),
										'inverted' => __( 'Inverted - dark on a light page, light on a dark page', 'ayecode-connect' ),
										'solid'    => __( 'Solid - filled with the notification color', 'ayecode-connect' ),
										'outline'  => __( 'Outline - neutral with a colored border', 'ayecode-connect' ),
									],
									'default'     => 'default',
								],
								[
									'id'          => 'toast_position',
									'type'        => 'select',
									'label'       => __( 'Notification Position', 'ayecode-connect' ),
									'description' => __( 'Where notifications open on the front end. On phones they always span the top or bottom of the screen.', 'ayecode-connect' ),
									'options'     => [
										'top-start'     => __( 'Top left', 'ayecode-connect' ),
										'top-center'    => __( 'Top center', 'ayecode-connect' ),
										'top-end'       => __( 'Top right', 'ayecode-connect' ),
										'middle-start'  => __( 'Middle left', 'ayecode-connect' ),
										'middle-center' => __( 'Middle center', 'ayecode-connect' ),
										'middle-end'    => __( 'Middle right', 'ayecode-connect' ),
										'bottom-start'  => __( 'Bottom left', 'ayecode-connect' ),
										'bottom-center' => __( 'Bottom center', 'ayecode-connect' ),
										'bottom-end'    => __( 'Bottom right (default)', 'ayecode-connect' ),
									],
									'default'     => 'bottom-end',
								],
								[
									'id'          => 'color_mode_transition',
									'type'        => 'select',
									'label'       => __( 'Color Mode Transition', 'ayecode-connect' ),
									'description' => __( 'How the page changes when a visitor uses a light/dark switcher. Visitors who ask their device for reduced motion always get an instant change.', 'ayecode-connect' ),
									'options'     => [
										'none'   => __( 'None - change instantly', 'ayecode-connect' ),
										'fade'   => __( 'Fade', 'ayecode-connect' ),
										'circle' => __( 'Circle - grows from the switcher (default)', 'ayecode-connect' ),
										'wipe'   => __( 'Wipe - sweeps across from the top corner', 'ayecode-connect' ),
									],
									'default'     => 'circle',
								],
							],
						],

						[
							'id'     => 'backend',
							'name'   => __( 'Backend (wp-admin)', 'ayecode-connect' ),
							'icon'   => 'fa-solid fa-gauge',
							'fields' => [
								[
									'id'               => 'css_backend',
									'type'             => 'select',
									'label'            => __( 'Load CSS', 'ayecode-connect' ),
									'options'          => [
										'compatibility' => __( 'Compatibility Mode (default)', 'ayecode-connect' ),
										'core'          => __( 'Full Mode (will cause style issues)', 'ayecode-connect' ),
										''              => __( 'Disabled', 'ayecode-connect' ),
									],
									'default'          => 'compatibility',
									'extra_attributes' => ! empty( $overrides['css_backend'] ) ? [ 'disabled' => true ] : [],
								],
								[
									'id'               => 'js_backend',
									'type'             => 'select',
									'label'            => __( 'Load JS', 'ayecode-connect' ),
									'options'          => [
										'core-popper' => __( 'Core + Popper (default)', 'ayecode-connect' ),
										'popper'      => __( 'Popper', 'ayecode-connect' ),
										'required'    => __( 'Required functions only', 'ayecode-connect' ),
										''            => __( 'Disabled (not recommended)', 'ayecode-connect' ),
									],
									'default'          => 'core-popper',
									'extra_attributes' => ! empty( $overrides['js_backend'] ) ? [ 'disabled' => true ] : [],
								],
								[
									'id'          => 'disable_admin',
									'type'        => 'textarea',
									'label'       => __( 'Disable load on URL', 'ayecode-connect' ),
									'description' => __( 'If you have backend conflict you can enter a partial URL argument that will disable the loading of AUI on those pages. Add each argument on a new line.', 'ayecode-connect' ),
									'rows'        => 10,
									'placeholder' => "myplugin.php\naction=go",
									'class'       => 'large-text code',
								],
							],
						],

						[
							'id'     => 'tools',
							'name'   => __( 'Tools', 'ayecode-connect' ),
							'icon'   => 'fa-solid fa-wrench',
							'fields' => [
								[
									'type'        => 'alert',
									'label'       => __( 'Test page', 'ayecode-connect' ),
									'description' => sprintf(
										/* translators: %s: test page URL */
										__( 'Every Bootstrap component and AyeCode UI extra on one page, inside your theme, to check how they look in light and dark mode. Only administrators can open it. <a href="%s" target="_blank">Open the test page</a>', 'ayecode-connect' ),
										esc_url( add_query_arg( Preview::QUERY_VAR, '1', home_url( '/' ) ) )
									),
									'alert_type'  => 'info',
								],
								[
									'id'              => 'reset_settings',
									'type'            => 'action_button',
									'label'           => __( 'Reset Settings', 'ayecode-connect' ),
									'description'     => __( 'Reset all settings to their default values.', 'ayecode-connect' ),
									'button_text'     => __( 'Reset to Defaults', 'ayecode-connect' ),
									'button_class'    => 'btn-danger',
									'ajax_action'     => 'reset_settings',
									'confirm'         => true,
									'confirm_message' => __( 'Are you sure you want to reset all settings to their default values? This cannot be undone.', 'ayecode-connect' ),
								],
							],
						],

						[
							'id'     => 'info',
							'name'   => __( 'Info', 'ayecode-connect' ),
							'icon'   => 'fa-solid fa-circle-info',
							'fields' => [
								[
									'type'        => 'alert',
									'label'       => __( 'Version Information', 'ayecode-connect' ),
									'description' => sprintf(
										/* translators: 1: version number, 2: source plugin/theme name */
										__( 'Version: %1$s<br>Loaded from: %2$s', 'ayecode-connect' ),
										$version,
										$this->get_load_source()
									),
									'alert_type'  => 'info',
								],
							],
						],
					]
				)
			),
		];
	}

	/**
	 * Get default settings.
	 *
	 * @return array Default settings values.
	 */
	protected function get_default_settings(): array {
		return [
			'bs_ver'                => '5dm',
			'load_mode'             => 'auto',
			'css'                   => 'compatibility',
			'js'                    => 'core-popper',
			'html_font_size'        => 16,
			'toast_style'           => 'default',
			'toast_position'        => 'bottom-end',
			'color_mode_transition' => 'circle',
			'css_backend'           => 'compatibility',
			'js_backend'            => 'core-popper',
			'disable_admin'         => '',
		];
	}

	/**
	 * The Performance section: two front end switches and the editor block list for the BlockStrap setup.
	 *
	 * Empty on any other setup, so the section does not appear there.
	 *
	 * @param array $current_settings Saved settings.
	 * @return array Section config, or an empty array.
	 */
	private function performance_section( array $current_settings ): array {
		if ( ! Performance::is_available() ) {
			return [];
		}

		$seen    = Performance::seen_blocks();
		$list_on = '[%frontend_blocks%] == 1 || [%editor_blocks%] == 1';
		$fields  = [
			[
				'id'          => 'frontend_widgets',
				'type'        => 'toggle',
				'label'       => __( 'Skip unused WordPress widgets', 'ayecode-connect' ),
				'description' => __( 'BlockStrap has no widget areas, yet WordPress loads its 18 built-in widgets for every visitor. Turn this on to skip them and save server memory on every page view.', 'ayecode-connect' ),
				'custom_desc' => __( 'Leave it off if a page uses the Legacy Widget block. The admin area is not affected.', 'ayecode-connect' ),
				'default'     => 0,
			],
			[
				'id'          => 'frontend_blocks',
				'type'        => 'toggle',
				'label'       => __( 'Load only the blocks this site uses', 'ayecode-connect' ),
				'description' => __( 'WordPress loads all of its own blocks, over 100 of them, for every visitor. Turn this on to load only the ones ticked under "Blocks to keep" and save server memory on every page view.', 'ayecode-connect' ),
				'custom_desc' => __( 'A block that is not ticked can show without its styling, or not at all. If one of your pages uses such a block, a warning appears here with a button to turn it on. The editor is not affected.', 'ayecode-connect' ),
				'default'     => 0,
			],
			[
				'id'          => 'editor_blocks',
				'type'        => 'toggle',
				'label'       => __( 'Hide unused blocks in the editor', 'ayecode-connect' ),
				'description' => __( 'Turn this on to remove the WordPress blocks that are not ticked under "Blocks to keep" from the list you pick blocks from when editing. It makes that list shorter, not the site faster.', 'ayecode-connect' ),
				'custom_desc' => __( 'This applies to every user. Blocks from BlockStrap and other plugins are never hidden. A hidden block that is already in a page can still be edited, but it cannot be added again, duplicated or pasted in. A ready-made pattern built on a hidden block is hidden too.', 'ayecode-connect' ),
				'default'     => 0,
			],
			[
				'id'          => 'frontend_blocks_enabled',
				'type'        => 'checkbox_group',
				'label'       => __( 'Blocks to keep', 'ayecode-connect' ),
				'description' => __( 'Ticked blocks stay available. The blocks ticked to begin with are the ones BlockStrap, its design kits and GeoDirectory use, plus List and Image for pasted content. Tick any other block you want to use.', 'ayecode-connect' ),
				'options'     => Performance::core_block_choices(),
				'default'     => Performance::DEFAULT_BLOCKS,
				'show_if'     => $list_on,
			],
		];

		if ( ! empty( $seen ) ) {
			$enable_url = wp_nonce_url( admin_url( 'options-general.php?page=' . $this->page_slug . '&aui-enable-seen-blocks=1' ), 'aui-enable-seen-blocks', 'nonce' );
			$fields[]   = [
				'type'        => 'alert',
				'label'       => __( 'Your pages use blocks that are turned off', 'ayecode-connect' ),
				'description' => sprintf(
					/* translators: 1: comma separated block names, 2: URL that turns them on. */
					__( 'These blocks are on your pages but are not ticked, so they may show without their styling, or not at all: %1$s. <a href="%2$s">Turn these blocks on</a>.', 'ayecode-connect' ),
					esc_html( implode( ', ', Performance::block_titles( $seen ) ) ),
					esc_url( $enable_url )
				),
				'alert_type'  => 'warning',
				'show_if'     => '[%frontend_blocks%] == 1',
			];
		}

		return [
			'id'          => 'performance',
			'name'        => __( 'Performance', 'ayecode-connect' ),
			'icon'        => 'fa-solid fa-gauge-high',
			'description' => __( 'Optional settings for BlockStrap sites that stop WordPress loading things the site does not use. All of them are off to begin with and are safe to leave off.', 'ayecode-connect' ),
			'fields'      => $fields,
		];
	}

	/**
	 * Handle the "enable these blocks" link on the settings page.
	 *
	 * @return void
	 */
	public function maybe_enable_seen_blocks(): void {
		if ( ! isset( $_GET['aui-enable-seen-blocks'], $_GET['nonce'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['nonce'] ) ), 'aui-enable-seen-blocks' ) ) {
			return;
		}

		Performance::enable_seen_blocks();

		wp_safe_redirect( admin_url( 'options-general.php?page=' . $this->page_slug ) );
		exit;
	}

	/**
	 * Tell the admin when the front end met core blocks that are turned off.
	 *
	 * @return void
	 */
	public function show_seen_blocks_notice(): void {
		if ( ! Performance::is_available() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// The record outlives the switch, and with the switch off every block loads again.
		if ( ! Performance::is_on( $this->get_settings()['frontend_blocks'] ?? 0 ) ) {
			return;
		}

		$seen = Performance::seen_blocks();
		if ( empty( $seen ) ) {
			return;
		}

		$settings_url = admin_url( 'options-general.php?page=' . $this->page_slug );
		$enable_url   = wp_nonce_url( $settings_url . '&aui-enable-seen-blocks=1', 'aui-enable-seen-blocks', 'nonce' );

		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a> | <a href="%s">%s</a></p></div>',
			sprintf(
				/* translators: %s: comma separated block names. */
				esc_html__( 'AyeCode UI: your pages use blocks that are turned off, so they may show without their styling, or not at all: %s.', 'ayecode-connect' ),
				esc_html( implode( ', ', Performance::block_titles( $seen ) ) )
			),
			esc_url( $enable_url ),
			esc_html__( 'Turn them on', 'ayecode-connect' ),
			esc_url( $settings_url ),
			esc_html__( 'Settings', 'ayecode-connect' )
		);
	}

	/**
	 * Show admin notice if backend scripts are not loaded correctly.
	 *
	 * @return void
	 */
	public function show_admin_style_notice(): void {
		// The notice carries a fix-admin nonce, so only show it to users who may act on it.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'settings_page_' . $this->page_slug === $screen->id ) {
			return;
		}

		$settings = $this->get_settings();

		if ( 'compatibility' === $settings['css_backend'] && 'core-popper' === $settings['js_backend'] ) {
			return;
		}

		$fix_url = admin_url( 'options-general.php?page=' . $this->page_slug . '&aui-fix-admin=true&nonce=' . wp_create_nonce( 'aui-fix-admin' ) );
		$button  = '<a href="' . esc_url( $fix_url ) . '" class="button-primary">' . esc_html__( 'Fix Now', 'ayecode-connect' ) . '</a>';
		$message = __( '<b>Style Issue:</b> AyeCode UI is disabled or set wrong.', 'ayecode-connect' ) . ' ' . $button;

		echo '<div class="notice notice-error aui-settings-error-notice"><p>' . wp_kses_post( $message ) . '</p></div>';
	}

	/**
	 * Maybe fix admin settings when the "Fix Now" link is clicked.
	 *
	 * @return void
	 */
	public function maybe_fix_admin_settings(): void {
		if ( ! isset( $_GET['aui-fix-admin'], $_GET['nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['nonce'] ) ), 'aui-fix-admin' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings                = $this->get_settings();
		$settings['css_backend'] = 'compatibility';
		$settings['js_backend']  = 'core-popper';
		update_option( $this->option_name, $settings );

		wp_safe_redirect( admin_url( 'options-general.php?page=' . $this->page_slug ) );
		exit;
	}

	/**
	 * Get the source plugin or theme loading AUI.
	 *
	 * @return string Source name.
	 */
	private function get_load_source(): string {
		$file        = str_replace( [ '/', '\\' ], '/', realpath( AYECODE_UI_PLUGIN_FILE ) );
		$plugins_dir = str_replace( [ '/', '\\' ], '/', realpath( WP_PLUGIN_DIR ) );

		$source = [];
		if ( strpos( $file, $plugins_dir ) !== false ) {
			$source = explode( '/', plugin_basename( $file ) );
		} elseif ( function_exists( 'get_theme_root' ) ) {
			$themes_dir = str_replace( [ '/', '\\' ], '/', realpath( get_theme_root() ) );

			if ( strpos( $file, $themes_dir ) !== false ) {
				$source = explode( '/', ltrim( str_replace( $themes_dir, '', $file ), '/' ) );
			}
		}

		return isset( $source[0] ) ? esc_attr( $source[0] ) : '';
	}
}
