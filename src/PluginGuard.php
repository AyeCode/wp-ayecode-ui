<?php
/**
 * AyeCode Plugin Guard
 *
 * A version 3 core (GeoDirectory, UsersWP, GetPaid, BlockStrap) keeps the slug and
 * folder of its version 2 and arrives as an ordinary update, while most of its
 * addons are still version 2 builds written against the old core. This class keeps
 * such an addon from running beside the new core: it deactivates it, tells the
 * administrator which plugins were stopped and why, and refuses to activate it
 * until its own version 3 build is installed.
 *
 * A site that was running the previous version of the core is asked first. The guard
 * reads the version the core stored before its update (the `version_option` in
 * get_products()) and, while that is older than version 3 and old addons are active,
 * deactivates nothing: every admin page shows a notice with two choices. Continue
 * deactivates the old addons as described above. Go back installs the latest previous
 * version of the core from WordPress.org over the new one, and since nothing was
 * deactivated the site is as it was. Until one is chosen the core is expected to hold
 * its own upgrade routine, see the `ayecode_plugin_guard_choice_pending` filter. With
 * no stored previous version there is nothing to go back to and the old addons are
 * deactivated at once. So are all of them after a fatal error, choice or no choice.
 *
 * How a plugin is recognised, all of it read from the plugin file headers on disk:
 *
 * - A core is version 3 when it sits at the path listed in get_products(), is
 *   active, is an AyeCode plugin and its `Version` header is 3.0.0 or higher.
 * - A plugin is an addon of that core when it is an AyeCode plugin and either its
 *   `Requires Plugins` header names the core folder, or (when that header names no
 *   AyeCode core) its `Update URL` header points at that product's store, or
 *   (when it has neither) its folder starts with one of the product's prefixes.
 * - The addon is a version 2 build when its `Version` header is lower than 3.0.0.
 *   Version 3 builds of every AyeCode plugin start at 3.0.0, version 2 builds never
 *   reach it. A plugin can state its generation outright with an
 *   `AyeCode Generation: 3` header, which wins over the version number.
 *
 * Anything that cannot be read or does not match every test is left alone.
 *
 * Filters and constants, for a product or a site owner:
 *
 * - `AYECODE_PLUGIN_GUARD_DISABLED`: define as true in wp-config.php to switch the
 *   guard off entirely.
 * - `ayecode_plugin_guard_enabled` (bool): return false to switch the guard off.
 * - `ayecode_plugin_guard_is_stale` (bool $stale, string $plugin_file, array|null $info):
 *   return false to exempt a plugin. It can only exempt: returning true for a plugin
 *   the guard did not match has no effect.
 *       add_filter( 'ayecode_plugin_guard_is_stale', function ( $stale, $plugin_file ) {
 *           return 'geodir_my_addon/geodir_my_addon.php' === $plugin_file ? false : $stale;
 *       }, 10, 2 );
 *   An addon that is not active cannot add this filter in time to allow its own
 *   activation, it has to use the `AyeCode Generation` header instead.
 * - `ayecode_plugin_guard_products` (array): the product map, see get_products().
 * - `ayecode_plugin_guard_auto_reactivate` (bool $reactivate, string $plugin_file, array $entry):
 *   return false to leave a plugin the guard deactivated inactive after its version 3
 *   build is installed, instead of activating it again.
 * - `ayecode_plugin_guard_reload` (bool): return false to stop the guard reloading a
 *   page request in which it has just deactivated a plugin.
 * - `ayecode_plugin_guard_choice_pending` (bool $pending, string $product): for a core
 *   to read, not to change. True while the administrator has not yet chosen between
 *   continuing and going back, during which the core must not upgrade its data:
 *       if ( apply_filters( 'ayecode_plugin_guard_choice_pending', false, 'geodirectory' ) ) {
 *           return;
 *       }
 *   `$product` is the product slug from get_products() or the core plugin file.
 *
 * Actions: `ayecode_plugin_guard_deactivated` and `ayecode_plugin_guard_reactivated`,
 * both with ( string $plugin_file, bool $network_wide ).
 *
 * This file is loaded through plugin-guard.php, never by the package autoloader, and
 * uses nothing else from the package.
 *
 * @package AyeCode\UI
 * @since 3.0.3
 */

namespace AyeCode\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin guard class.
 */
class PluginGuard {

	/**
	 * Option holding the signature of the last checked plugin state. Autoloaded.
	 */
	const OPTION = 'ayecode_plugin_guard';

	/**
	 * Option (per site) and site option (network wide) holding the plugins the guard stopped.
	 */
	const HELD_OPTION = 'ayecode_plugin_guard_held';

	/**
	 * First major version of the current generation.
	 */
	const GENERATION = 3;

	/**
	 * Version of the guard, part of the state signature.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Whether init() has run.
	 *
	 * @var bool
	 */
	protected $hooked = false;

	/**
	 * Whether the plugin state was checked in this request.
	 *
	 * @var bool
	 */
	protected $checked = false;

	/**
	 * Plugin headers read in this request, keyed by plugin file.
	 *
	 * @var array
	 */
	protected $headers = [];

	/**
	 * Plugins whose activation is being refused in this request, keyed by plugin file.
	 *
	 * @var array
	 */
	protected $refusing = [];

	/**
	 * Constructor.
	 *
	 * @param string $version Version of the guard.
	 */
	public function __construct( $version = '' ) {
		$this->version = (string) $version;
	}

	/**
	 * Register the hooks and check the plugin state.
	 *
	 * Runs on plugins_loaded before anything else, see plugin-guard.php.
	 *
	 * @return void
	 */
	public function init() {
		if ( $this->hooked ) {
			return;
		}

		$this->hooked = true;

		if ( ! $this->is_enabled() ) {
			return;
		}

		// The moment plugin files change. The code running in that request is the copy
		// that was loaded before the update, so this also has to work from an old core.
		add_filter( 'upgrader_post_install', [ $this, 'on_upgrader_post_install' ], 10, 2 );
		add_action( 'upgrader_process_complete', [ $this, 'on_upgrader_process_complete' ], 5, 2 );

		// Activation, of an addon (refused) or of a core (its old addons are stopped).
		add_action( 'load-plugins.php', [ $this, 'refuse_on_plugins_screen' ], 1 );
		add_action( 'activate_plugin', [ $this, 'on_activate_plugin' ], 1 );
		add_action( 'activated_plugin', [ $this, 'on_activated_plugin' ], 1, 2 );

		// The notice.
		add_action( 'admin_init', [ $this, 'on_admin_init' ] );
		add_action( 'admin_notices', [ $this, 'render_notice' ] );
		add_action( 'network_admin_notices', [ $this, 'render_notice' ] );

		// For the cores: whether the administrator still has to choose.
		add_filter( 'ayecode_plugin_guard_choice_pending', [ $this, 'filter_choice_pending' ], 10, 2 );

		if ( $this->check() ) {
			$this->maybe_reload();
		}
	}

	/**
	 * Run the check after a fatal error that stopped the request before init().
	 *
	 * Called on shutdown from plugin-guard.php. It cannot save the failed request,
	 * it makes the next one load without the version 2 addons.
	 *
	 * @return void
	 */
	public function rescue() {
		if ( $this->checked || ! did_action( 'muplugins_loaded' ) || ! $this->is_enabled() ) {
			return;
		}

		$this->check( true, true );
	}

	/**
	 * Whether the guard is switched on.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		if ( defined( 'AYECODE_PLUGIN_GUARD_DISABLED' ) && AYECODE_PLUGIN_GUARD_DISABLED ) {
			return false;
		}

		if ( function_exists( 'wp_installing' ) && wp_installing() ) {
			return false;
		}

		/**
		 * Filters whether the plugin guard runs.
		 *
		 * @since 3.0.3
		 *
		 * @param bool $enabled Whether the guard is enabled. Default true.
		 */
		return (bool) apply_filters( 'ayecode_plugin_guard_enabled', true );
	}

	/**
	 * The products the guard knows about.
	 *
	 * Mirrors the product map in the AyeCode standards (commands/products.yml). This
	 * is the only list in the guard and it names products, not addons: nothing here
	 * changes when an addon is released.
	 *
	 * - `name`     Display name of the core.
	 * - `core`     The core plugin file, relative to the plugins folder. Its folder is
	 *              what an addon names in `Requires Plugins`.
	 * - `prefixes` Folder prefixes of the product's addons. Used only for an addon that
	 *              has neither a matching `Requires Plugins` nor a matching `Update URL`.
	 * - `hosts`    Hosts of the product's store, matched against `Update URL`.
	 * - `version_option` Option the core stores its installed version in. Read before
	 *              the version 3 core has booted, so it still holds the version the
	 *              site came from. Empty when the core stores none, which means no
	 *              choice is offered for it.
	 *
	 * BlockStrap has no prefixes or hosts: only a plugin that names it in
	 * `Requires Plugins` counts as its addon.
	 *
	 * @return array
	 */
	public function get_products() {
		$products = [
			'geodirectory' => [
				'name'           => 'GeoDirectory',
				'core'           => 'geodirectory/geodirectory.php',
				'prefixes'       => [ 'geodir_', 'geodir-' ],
				'hosts'          => [ 'wpgeodirectory.com' ],
				'version_option' => 'geodirectory_version',
			],
			'getpaid'      => [
				'name'           => 'GetPaid',
				'core'           => 'invoicing/invoicing.php',
				'prefixes'       => [ 'getpaid-', 'wpinv-', 'invoicing-' ],
				'hosts'          => [ 'wpgetpaid.com', 'wpinvoicing.com' ],
				'version_option' => 'wpinv_version',
			],
			'userswp'      => [
				'name'           => 'UsersWP',
				'core'           => 'userswp/userswp.php',
				'prefixes'       => [ 'uwp_', 'uwp-' ],
				'hosts'          => [ 'userswp.io' ],
				'version_option' => 'uwp_db_version',
			],
			'blockstrap'   => [
				'name'           => 'BlockStrap',
				'core'           => 'blockstrap-page-builder-blocks/blockstrap-page-builder-blocks.php',
				'prefixes'       => [],
				'hosts'          => [],
				'version_option' => '',
			],
		];

		/**
		 * Filters the product map of the plugin guard.
		 *
		 * @since 3.0.3
		 *
		 * @param array $products Products keyed by product slug, see PluginGuard::get_products().
		 */
		$products = apply_filters( 'ayecode_plugin_guard_products', $products );
		$clean    = [];

		foreach ( (array) $products as $key => $product ) {
			if ( ! is_array( $product ) || empty( $product['core'] ) || ! is_string( $product['core'] ) ) {
				continue;
			}

			$clean[ $key ] = [
				'name'           => ! empty( $product['name'] ) ? (string) $product['name'] : (string) $key,
				'core'           => $product['core'],
				'prefixes'       => ! empty( $product['prefixes'] ) ? (array) $product['prefixes'] : [],
				'hosts'          => ! empty( $product['hosts'] ) ? (array) $product['hosts'] : [],
				'version_option' => ! empty( $product['version_option'] ) && is_string( $product['version_option'] ) ? $product['version_option'] : '',
			];
		}

		return $clean;
	}

	/**
	 * Check the active plugins and deactivate version 2 addons of a version 3 core.
	 *
	 * Cheap when nothing changed: one autoloaded option and a file time per active
	 * plugin. Plugin headers are only read when the active plugin list or one of
	 * those file times differs from the last check.
	 *
	 * @param bool $force  Check even when the state looks unchanged.
	 * @param bool $rescue After a fatal error: deactivate without waiting for a choice.
	 * @return array Plugin files deactivated by this call.
	 */
	public function check( $force = false, $rescue = false ) {
		$this->checked = true;

		$state = get_option( self::OPTION );
		$state = is_array( $state ) ? $state : [];

		if ( ! $force && isset( $state['sig'] ) && $this->get_signature() === $state['sig'] ) {
			return [];
		}

		$this->load_plugin_functions();
		clearstatcache();

		$this->headers = [];
		$cores         = $this->get_active_cores();
		$deactivated   = [];
		$waiting       = [];

		$state['cores'] = $this->get_core_records( $cores, isset( $state['cores'] ) ? $state['cores'] : [] );

		foreach ( $this->get_active_plugins() as $plugin => $network ) {
			$info = $this->get_stale_info( $plugin, $cores );

			if ( ! $info ) {
				continue;
			}

			// The administrator has not chosen yet: the addon is listed, not stopped.
			if ( ! $rescue && $this->is_record_pending( $state['cores'], $info['product'] ) ) {
				$waiting[ $info['product'] ][ $plugin ] = [
					'name'    => (string) $info['name'],
					'version' => (string) $info['version'],
				];
				continue;
			}

			if ( $this->deactivate( $plugin, $network ) ) {
				$this->hold( $plugin, $info, 'deactivated', $network );
				$deactivated[] = $plugin;
			}
		}

		$this->review_held();

		// A choice with nothing left to choose about is settled: no old addon is active
		// and none is held, so the core has no reason to keep waiting.
		foreach ( $state['cores'] as $key => $record ) {
			if ( $this->is_record_pending( $state['cores'], $key ) && empty( $waiting[ $key ] ) && ! $this->has_held( $key ) ) {
				$state['cores'][ $key ]['choice'] = 'continue';
			}
		}

		$state['waiting'] = $waiting;
		$state['sig']     = $this->get_signature();

		update_option( self::OPTION, $state, true );

		return $deactivated;
	}

	/**
	 * The record kept per version 3 core: the version the site came from and the choice made.
	 *
	 * A core is recorded the first time it is seen on version 3, which is before it has
	 * booted, so its stored version is still the previous one. The record goes when the
	 * core is no longer an active version 3 core.
	 *
	 * @param array $cores   Active version 3 cores, from get_active_cores().
	 * @param mixed $records The records saved so far.
	 * @return array Product slug => [ from, choice, error ].
	 */
	protected function get_core_records( $cores, $records ) {
		$records  = is_array( $records ) ? $records : [];
		$products = $this->get_products();
		$clean    = [];

		foreach ( $cores as $key => $core ) {
			if ( isset( $records[ $key ] ) && is_array( $records[ $key ] ) ) {
				$clean[ $key ] = [
					'from'   => isset( $records[ $key ]['from'] ) ? (string) $records[ $key ]['from'] : '',
					'choice' => isset( $records[ $key ]['choice'] ) ? (string) $records[ $key ]['choice'] : '',
					'error'  => isset( $records[ $key ]['error'] ) ? (string) $records[ $key ]['error'] : '',
				];
				continue;
			}

			$from   = '';
			$option = isset( $products[ $key ] ) ? $products[ $key ]['version_option'] : '';

			if ( '' !== $option ) {
				$stored = get_option( $option );

				if ( is_string( $stored ) && preg_match( '/^v?(\d+)(\.[0-9A-Za-z.+-]*)?$/', $stored, $match ) && (int) $match[1] < self::GENERATION ) {
					$from = $stored;
				}
			}

			$clean[ $key ] = [
				'from'   => $from,
				'choice' => '',
				'error'  => '',
			];
		}

		return $clean;
	}

	/**
	 * Whether a core record is waiting for the administrator to choose.
	 *
	 * @param mixed  $records Core records, from get_core_records().
	 * @param string $key     Product slug.
	 * @return bool
	 */
	protected function is_record_pending( $records, $key ) {
		return is_array( $records ) && isset( $records[ $key ]['from'], $records[ $key ]['choice'] ) && '' !== $records[ $key ]['from'] && '' === $records[ $key ]['choice'];
	}

	/**
	 * Whether a plugin of this product is on record as deactivated by the guard.
	 *
	 * @param string $key Product slug.
	 * @return bool
	 */
	protected function has_held( $key ) {
		$scopes = is_multisite() ? [ false, true ] : [ false ];

		foreach ( $scopes as $network ) {
			foreach ( $this->get_held( $network ) as $entry ) {
				if ( is_array( $entry ) && isset( $entry['product'], $entry['status'] ) && $key === $entry['product'] && 'deactivated' === $entry['status'] ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * The products whose choice is still open, with what the notice needs to show.
	 *
	 * @return array Product slug => [ name, from, error, plugins, stopped ].
	 */
	protected function get_pending() {
		$state = get_option( self::OPTION );

		if ( ! is_array( $state ) || empty( $state['cores'] ) || ! is_array( $state['cores'] ) ) {
			return [];
		}

		$products = $this->get_products();
		$pending  = [];

		foreach ( $state['cores'] as $key => $record ) {
			if ( ! isset( $products[ $key ] ) || ! $this->is_record_pending( $state['cores'], $key ) ) {
				continue;
			}

			$pending[ $key ] = [
				'name'    => $products[ $key ]['name'],
				'from'    => $record['from'],
				'error'   => isset( $record['error'] ) ? (string) $record['error'] : '',
				'plugins' => isset( $state['waiting'][ $key ] ) && is_array( $state['waiting'][ $key ] ) ? $state['waiting'][ $key ] : [],
				'stopped' => false,
			];
		}

		if ( empty( $pending ) ) {
			return [];
		}

		// Addons already stopped after a fatal error belong in the same list.
		$scopes = is_multisite() ? [ false, true ] : [ false ];

		foreach ( $scopes as $network ) {
			foreach ( $this->get_held( $network ) as $plugin => $entry ) {
				if ( is_array( $entry ) && isset( $entry['product'], $entry['status'], $pending[ $entry['product'] ] ) && 'deactivated' === $entry['status'] ) {
					$pending[ $entry['product'] ]['stopped']            = true;
					$pending[ $entry['product'] ]['plugins'][ $plugin ] = [
						'name'    => isset( $entry['name'] ) ? (string) $entry['name'] : $plugin,
						'version' => isset( $entry['version'] ) ? (string) $entry['version'] : '',
					];
				}
			}
		}

		return $pending;
	}

	/**
	 * Answer a core asking whether the administrator still has to choose.
	 *
	 * @param bool   $pending Default false.
	 * @param string $product Product slug or core plugin file.
	 * @return bool
	 */
	public function filter_choice_pending( $pending, $product = '' ) {
		$open = $this->get_pending();

		if ( isset( $open[ $product ] ) ) {
			return true;
		}

		foreach ( $this->get_products() as $key => $entry ) {
			if ( $entry['core'] === $product ) {
				return isset( $open[ $key ] );
			}
		}

		return (bool) $pending;
	}

	/**
	 * Whether the current user may make the choice.
	 *
	 * It stops plugins for the whole install, so on a network it belongs to the network admin.
	 *
	 * @return bool
	 */
	protected function can_choose() {
		return is_multisite() ? current_user_can( 'manage_network_plugins' ) : current_user_can( 'activate_plugins' );
	}

	/**
	 * Save the choice to continue with version 3 and stop the old addons of that core.
	 *
	 * @param string $key Product slug.
	 * @return void
	 */
	protected function choose_continue( $key ) {
		$state = get_option( self::OPTION );
		$state = is_array( $state ) ? $state : [];

		if ( ! $this->is_record_pending( isset( $state['cores'] ) ? $state['cores'] : [], $key ) ) {
			return;
		}

		$state['cores'][ $key ]['choice'] = 'continue';
		$state['cores'][ $key ]['error']  = '';

		update_option( self::OPTION, $state, true );

		$this->check( true );
	}

	/**
	 * Put the latest previous version of a core back, from WordPress.org.
	 *
	 * Runs the WordPress plugin installer with the package of the highest released
	 * version below 3, over the version 3 files. The upgrader hooks then run check(),
	 * which finds no version 3 core, forgets the choice and activates anything the
	 * guard had deactivated for it.
	 *
	 * @param string $key Product slug.
	 * @return true|\WP_Error
	 */
	protected function go_back( $key ) {
		$products = $this->get_products();

		if ( ! isset( $products[ $key ] ) ) {
			return new \WP_Error( 'ayecode_plugin_guard_product', __( 'Unknown plugin.', 'ayecode-connect' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$api = plugins_api(
			'plugin_information',
			[
				'slug'   => dirname( $products[ $key ]['core'] ),
				'fields' => [
					'versions' => true,
					'sections' => false,
				],
			]
		);

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$package = $this->get_previous_package( isset( $api->versions ) ? (array) $api->versions : [] );

		if ( ! $package ) {
			return new \WP_Error( 'ayecode_plugin_guard_no_package', __( 'No previous version was found on WordPress.org.', 'ayecode-connect' ) );
		}

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $package['url'], [ 'overwrite_package' => true ] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( is_wp_error( $skin->result ) ) {
			return $skin->result;
		}

		if ( true !== $result ) {
			return new \WP_Error( 'ayecode_plugin_guard_install', __( 'The previous version could not be installed. WordPress may not be able to write to the plugins folder.', 'ayecode-connect' ) );
		}

		return true;
	}

	/**
	 * Pick the highest released version below 3 from a WordPress.org version list.
	 *
	 * @param array $versions Version => package URL.
	 * @return array|null [ version, url ], or null when there is none.
	 */
	protected function get_previous_package( $versions ) {
		$best = null;

		foreach ( $versions as $version => $url ) {
			$version = (string) $version;

			// Plain release numbers only: no trunk, no beta or release candidate.
			if ( ! is_string( $url ) || ! preg_match( '/^(\d+)(\.\d+)*$/', $version, $match ) || (int) $match[1] >= self::GENERATION ) {
				continue;
			}

			if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || 'downloads.wordpress.org' !== $this->get_host( $url ) ) {
				continue;
			}

			if ( null === $best || version_compare( $version, $best['version'], '>' ) ) {
				$best = [
					'version' => $version,
					'url'     => $url,
				];
			}
		}

		return $best;
	}

	/**
	 * Whether the core of a product is active on a version older than 3.
	 *
	 * @param string $key Product slug.
	 * @return bool
	 */
	protected function is_previous_core( $key ) {
		$products = $this->get_products();
		$active   = $this->get_active_plugins();

		if ( ! isset( $products[ $key ] ) || ! isset( $active[ $products[ $key ]['core'] ] ) ) {
			return false;
		}

		$headers = $this->get_headers( $products[ $key ]['core'] );

		return $headers && $this->is_ayecode( $headers ) && false === $this->is_current_generation( $headers );
	}

	/**
	 * Signature of the plugin state: the active plugins and the time each main file changed.
	 *
	 * An update replaces the main file, so its time changes with no need to read it.
	 *
	 * @return string
	 */
	protected function get_signature() {
		$parts = [ $this->version ];

		foreach ( $this->get_active_plugins() as $plugin => $network ) {
			$path    = WP_PLUGIN_DIR . '/' . $plugin;
			$parts[] = $plugin . '|' . ( $network ? 1 : 0 ) . '|' . ( file_exists( $path ) ? (int) filemtime( $path ) : 0 );
		}

		return md5( implode( "\n", $parts ) );
	}

	/**
	 * The active plugins of this site, network activated ones included.
	 *
	 * @return array Plugin file => whether it is network activated.
	 */
	protected function get_active_plugins() {
		$plugins = [];

		foreach ( (array) get_option( 'active_plugins', [] ) as $plugin ) {
			if ( is_string( $plugin ) && '' !== $plugin ) {
				$plugins[ $plugin ] = false;
			}
		}

		if ( is_multisite() ) {
			foreach ( array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) as $plugin ) {
				if ( is_string( $plugin ) && '' !== $plugin ) {
					$plugins[ $plugin ] = true;
				}
			}
		}

		ksort( $plugins );

		return $plugins;
	}

	/**
	 * The version 3 cores that are active on this site.
	 *
	 * @return array Product slug => [ file, name, version ].
	 */
	protected function get_active_cores() {
		$active = $this->get_active_plugins();
		$cores  = [];

		foreach ( $this->get_products() as $key => $product ) {
			if ( ! isset( $active[ $product['core'] ] ) ) {
				continue;
			}

			$headers = $this->get_headers( $product['core'] );

			if ( $headers && true === $this->is_current_generation( $headers ) && $this->is_ayecode( $headers ) ) {
				$cores[ $key ] = [
					'file'    => $product['core'],
					'name'    => $product['name'],
					'version' => $headers['Version'],
				];
			}
		}

		return $cores;
	}

	/**
	 * Describe why a plugin must not run, or return null when it may.
	 *
	 * @param string $plugin Plugin file, relative to the plugins folder.
	 * @param array  $cores  Active version 3 cores, from get_active_cores().
	 * @return array|null
	 */
	protected function get_stale_info( $plugin, $cores ) {
		if ( empty( $cores ) ) {
			return null;
		}

		$products = $this->get_products();

		// A core is never treated as an addon.
		foreach ( $products as $product ) {
			if ( $product['core'] === $plugin ) {
				return null;
			}
		}

		$headers = $this->get_headers( $plugin );
		$info    = null;

		// Stale only when the plugin is known to be an older build. Unknown is not stale.
		if ( $headers && $this->is_ayecode( $headers ) && false === $this->is_current_generation( $headers ) ) {
			foreach ( $this->get_plugin_products( $plugin, $headers, $products ) as $key ) {
				if ( isset( $cores[ $key ] ) ) {
					$info = [
						'name'         => '' !== $headers['Name'] ? $headers['Name'] : $plugin,
						'version'      => $headers['Version'],
						'product'      => $key,
						'core'         => $cores[ $key ]['name'],
						'core_version' => $cores[ $key ]['version'],
					];
					break;
				}
			}
		}

		/**
		 * Filters whether an active plugin is a version 2 addon of a version 3 core.
		 *
		 * Return false to exempt a plugin. Returning true for a plugin the guard did
		 * not match has no effect, the filter cannot make the guard stop more plugins.
		 *
		 * @since 3.0.3
		 *
		 * @param bool       $stale  Whether the plugin will be stopped.
		 * @param string     $plugin Plugin file, relative to the plugins folder.
		 * @param array|null $info   Name, version, product, core and core_version, or null when not matched.
		 */
		$stale = (bool) apply_filters( 'ayecode_plugin_guard_is_stale', null !== $info, $plugin, $info );

		return ( $stale && $info ) ? $info : null;
	}

	/**
	 * The products a plugin is an addon of.
	 *
	 * The strongest signal present decides and the weaker ones are then ignored, so a
	 * GetPaid addon in a `geodir-` folder is not taken for a GeoDirectory addon.
	 *
	 * @param string $plugin   Plugin file, relative to the plugins folder.
	 * @param array  $headers  Plugin headers.
	 * @param array  $products Product map.
	 * @return array Product slugs.
	 */
	protected function get_plugin_products( $plugin, $headers, $products ) {
		$found = [];

		// 1. The WordPress dependency header, matched against each core's folder.
		$requires = array_filter( array_map( 'trim', explode( ',', strtolower( $headers['RequiresPlugins'] ) ) ) );

		foreach ( $products as $key => $product ) {
			if ( in_array( strtolower( dirname( $product['core'] ) ), $requires, true ) ) {
				$found[] = $key;
			}
		}

		if ( $found ) {
			return $found;
		}

		// 2. The store the plugin updates from.
		$host = $this->get_host( $headers['UpdateURL'] );

		if ( '' !== $host ) {
			foreach ( $products as $key => $product ) {
				if ( $this->host_matches( $host, $product['hosts'] ) ) {
					return [ $key ];
				}
			}
		}

		// 3. The folder name. The longest matching prefix wins.
		$folder = strtolower( dirname( $plugin ) );
		$best   = '';

		if ( '.' === $folder ) {
			return [];
		}

		foreach ( $products as $key => $product ) {
			foreach ( $product['prefixes'] as $prefix ) {
				$prefix = strtolower( (string) $prefix );

				if ( '' !== $prefix && 0 === strpos( $folder, $prefix ) && strlen( $prefix ) > strlen( $best ) ) {
					$best  = $prefix;
					$found = [ $key ];
				}
			}
		}

		return $found;
	}

	/**
	 * Whether the headers describe a build of the current generation.
	 *
	 * @param array $headers Plugin headers.
	 * @return bool|null True or false when known, null when it cannot be told.
	 */
	protected function is_current_generation( $headers ) {
		if ( preg_match( '/^\d+$/', $headers['Generation'] ) ) {
			return (int) $headers['Generation'] >= self::GENERATION;
		}

		if ( preg_match( '/^v?(\d+)(\.|$)/i', $headers['Version'], $match ) ) {
			return (int) $match[1] >= self::GENERATION;
		}

		return null;
	}

	/**
	 * Whether the headers describe an AyeCode plugin.
	 *
	 * @param array $headers Plugin headers.
	 * @return bool
	 */
	protected function is_ayecode( $headers ) {
		if ( false !== stripos( $headers['Author'], 'ayecode' ) ) {
			return true;
		}

		$hosts = [ 'ayecode.io' ];

		foreach ( $this->get_products() as $product ) {
			$hosts = array_merge( $hosts, $product['hosts'] );
		}

		// Older addons carry a team name as the author and one of our sites as its URL.
		return $this->host_matches( $this->get_host( $headers['AuthorURI'] ), $hosts )
			|| $this->host_matches( $this->get_host( $headers['UpdateURL'] ), $hosts );
	}

	/**
	 * Host of a URL, lower case.
	 *
	 * @param string $url URL.
	 * @return string Empty when the URL has no host.
	 */
	protected function get_host( $url ) {
		$host = '' !== $url ? wp_parse_url( $url, PHP_URL_HOST ) : '';

		return is_string( $host ) ? strtolower( $host ) : '';
	}

	/**
	 * Whether a host is one of the given hosts or a subdomain of one.
	 *
	 * @param string $host  Host to test.
	 * @param array  $hosts Hosts to match against.
	 * @return bool
	 */
	protected function host_matches( $host, $hosts ) {
		if ( '' === $host ) {
			return false;
		}

		foreach ( (array) $hosts as $candidate ) {
			$candidate = strtolower( (string) $candidate );

			if ( '' !== $candidate && ( $host === $candidate || substr( $host, -strlen( '.' . $candidate ) ) === '.' . $candidate ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Read the headers of a plugin from disk.
	 *
	 * Reads the file itself, not the plugin cache: during an update the cache and the
	 * code in memory still describe the version that was just replaced.
	 *
	 * @param string $plugin Plugin file, relative to the plugins folder.
	 * @return array|null Null when the file is not a readable plugin file.
	 */
	protected function get_headers( $plugin ) {
		if ( array_key_exists( $plugin, $this->headers ) ) {
			return $this->headers[ $plugin ];
		}

		$headers = null;
		$path    = WP_PLUGIN_DIR . '/' . $plugin;

		if ( is_string( $plugin ) && 0 === validate_file( $plugin ) && '.php' === substr( $plugin, -4 ) && is_file( $path ) && is_readable( $path ) ) {
			$headers = get_file_data(
				$path,
				[
					'Name'            => 'Plugin Name',
					'Version'         => 'Version',
					'Author'          => 'Author',
					'AuthorURI'       => 'Author URI',
					'RequiresPlugins' => 'Requires Plugins',
					'UpdateURL'       => 'Update URL',
					'Generation'      => 'AyeCode Generation',
				]
			);

			// Without a name it is not a plugin file.
			if ( '' === $headers['Name'] ) {
				$headers = null;
			}
		}

		$this->headers[ $plugin ] = $headers;

		return $headers;
	}

	/**
	 * Load the WordPress plugin functions on requests that do not have them.
	 *
	 * @return void
	 */
	protected function load_plugin_functions() {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}

	/**
	 * Deactivate a plugin without running its deactivation routine.
	 *
	 * That routine is version 2 code and would run against the version 3 core. Nothing
	 * the plugin stored is removed.
	 *
	 * @param string $plugin  Plugin file.
	 * @param bool   $network Whether it is network activated.
	 * @return bool Whether the plugin is no longer active.
	 */
	protected function deactivate( $plugin, $network ) {
		deactivate_plugins( $plugin, true, (bool) $network );

		$active = $this->get_active_plugins();

		if ( isset( $active[ $plugin ] ) ) {
			return false;
		}

		/**
		 * Fires after the plugin guard deactivated a version 2 addon.
		 *
		 * @since 3.0.3
		 *
		 * @param string $plugin  Plugin file, relative to the plugins folder.
		 * @param bool   $network Whether it was network activated.
		 */
		do_action( 'ayecode_plugin_guard_deactivated', $plugin, (bool) $network );

		return true;
	}

	/**
	 * Put a plugin back among the active plugins once its version 3 build is installed.
	 *
	 * The list is written directly, like an update of an active plugin: the plugin
	 * file is not included into this request and no activation routine runs.
	 *
	 * @param string $plugin  Plugin file.
	 * @param bool   $network Whether it was network activated.
	 * @return bool
	 */
	protected function reactivate( $plugin, $network ) {
		if ( is_wp_error( validate_plugin( $plugin ) ) ) {
			return false;
		}

		if ( function_exists( 'validate_plugin_requirements' ) && is_wp_error( validate_plugin_requirements( $plugin ) ) ) {
			return false;
		}

		if ( $network ) {
			$plugins            = (array) get_site_option( 'active_sitewide_plugins', [] );
			$plugins[ $plugin ] = time();

			update_site_option( 'active_sitewide_plugins', $plugins );
		} else {
			$plugins = (array) get_option( 'active_plugins', [] );

			if ( ! in_array( $plugin, $plugins, true ) ) {
				$plugins[] = $plugin;
				sort( $plugins );

				update_option( 'active_plugins', $plugins );
			}
		}

		/**
		 * Fires after the plugin guard activated a plugin again.
		 *
		 * @since 3.0.3
		 *
		 * @param string $plugin  Plugin file, relative to the plugins folder.
		 * @param bool   $network Whether it is network activated.
		 */
		do_action( 'ayecode_plugin_guard_reactivated', $plugin, (bool) $network );

		return true;
	}

	/**
	 * The plugins the guard stopped, for this site or for the network.
	 *
	 * @param bool $network Network wide list.
	 * @return array Plugin file => entry.
	 */
	protected function get_held( $network ) {
		$held = $network ? get_site_option( self::HELD_OPTION, [] ) : get_option( self::HELD_OPTION, [] );

		return is_array( $held ) ? $held : [];
	}

	/**
	 * Save the plugins the guard stopped.
	 *
	 * @param bool  $network Network wide list.
	 * @param array $held    Plugin file => entry.
	 * @return void
	 */
	protected function set_held( $network, $held ) {
		if ( $this->get_held( $network ) === $held ) {
			return;
		}

		if ( $network ) {
			empty( $held ) ? delete_site_option( self::HELD_OPTION ) : update_site_option( self::HELD_OPTION, $held );
		} else {
			empty( $held ) ? delete_option( self::HELD_OPTION ) : update_option( self::HELD_OPTION, $held, true );
		}
	}

	/**
	 * Record a plugin the guard stopped, which also brings the notice back.
	 *
	 * @param string $plugin  Plugin file.
	 * @param array  $info    From get_stale_info().
	 * @param string $status  `deactivated` or `refused`.
	 * @param bool   $network Whether the network wide list is meant.
	 * @return void
	 */
	protected function hold( $plugin, $info, $status, $network ) {
		$network = $network && is_multisite();
		$held    = $this->get_held( $network );

		// A refused activation of a plugin the guard deactivated keeps the first record,
		// which is what lets the plugin be activated again after its update.
		if ( 'refused' === $status && isset( $held[ $plugin ]['status'] ) && 'deactivated' === $held[ $plugin ]['status'] ) {
			$status = 'deactivated';
		}

		$held[ $plugin ] = [
			'name'         => (string) $info['name'],
			'version'      => (string) $info['version'],
			'core'         => (string) $info['core'],
			'core_version' => (string) $info['core_version'],
			'product'      => isset( $info['product'] ) ? (string) $info['product'] : '',
			'status'       => $status,
			'dismissed'    => false,
			'time'         => time(),
		];

		$this->set_held( $network, $held );
	}

	/**
	 * Bring the recorded plugins up to date with what is installed now.
	 *
	 * Drops a record when its plugin is gone or active again, and activates a plugin
	 * the guard deactivated once its installed build is version 3, or once its core
	 * is back on the previous version.
	 *
	 * @return void
	 */
	protected function review_held() {
		$scopes = is_multisite() ? [ false, true ] : [ false ];

		foreach ( $scopes as $network ) {
			$held = $this->get_held( $network );

			if ( empty( $held ) ) {
				continue;
			}

			$this->load_plugin_functions();

			$active = $this->get_active_plugins();

			foreach ( $held as $plugin => $entry ) {
				$headers = $this->get_headers( $plugin );
				$status  = isset( $entry['status'] ) ? $entry['status'] : '';

				if ( ! $headers || ! is_array( $entry ) ) {
					unset( $held[ $plugin ] );
					continue;
				}

				// Already reported as activated again, kept until the notice is dismissed.
				if ( 'restored' === $status ) {
					continue;
				}

				if ( isset( $active[ $plugin ] ) ) {
					unset( $held[ $plugin ] );
					continue;
				}

				if ( true !== $this->is_current_generation( $headers ) ) {
					// The core went back to the version this build was written for.
					if ( 'deactivated' === $status && ! empty( $entry['product'] ) && $this->is_previous_core( $entry['product'] ) && $this->reactivate( $plugin, $network ) ) {
						unset( $held[ $plugin ] );
					}

					continue;
				}

				if ( 'deactivated' !== $status ) {
					unset( $held[ $plugin ] );
					continue;
				}

				/**
				 * Filters whether a plugin the guard deactivated is activated again
				 * once its version 3 build is installed.
				 *
				 * @since 3.0.3
				 *
				 * @param bool   $reactivate Default true.
				 * @param string $plugin     Plugin file, relative to the plugins folder.
				 * @param array  $entry      The record of the deactivation.
				 */
				if ( apply_filters( 'ayecode_plugin_guard_auto_reactivate', true, $plugin, $entry ) && $this->reactivate( $plugin, $network ) ) {
					$held[ $plugin ]['status']    = 'restored';
					$held[ $plugin ]['version']   = $headers['Version'];
					$held[ $plugin ]['dismissed'] = false;
				} else {
					// Left for the administrator to activate, nothing more to report.
					unset( $held[ $plugin ] );
				}
			}

			$this->set_held( $network, $held );
		}
	}

	/**
	 * Reload a page request in which a plugin was just deactivated.
	 *
	 * The deactivated plugin is already included in this request and would go on to
	 * run against the new core. The reloaded request starts without it. Only plain
	 * page requests are reloaded, and at most once a minute.
	 *
	 * @return void
	 */
	protected function maybe_reload() {
		/**
		 * Filters whether a request in which the guard deactivated a plugin is reloaded.
		 *
		 * @since 3.0.3
		 *
		 * @param bool $reload Default true.
		 */
		if ( ! apply_filters( 'ayecode_plugin_guard_reload', true ) ) {
			return;
		}

		if ( 'cli' === PHP_SAPI || ( defined( 'WP_CLI' ) && WP_CLI ) || defined( 'XMLRPC_REQUEST' ) || wp_doing_ajax() || wp_doing_cron() || headers_sent() ) {
			return;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';

		if ( ( 'GET' !== $method && 'HEAD' !== $method ) || empty( $_SERVER['HTTP_HOST'] ) || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$state = get_option( self::OPTION );
		$state = is_array( $state ) ? $state : [];

		if ( ! empty( $state['reloaded'] ) && ( time() - (int) $state['reloaded'] ) < MINUTE_IN_SECONDS ) {
			return;
		}

		$url = ( is_ssl() ? 'https://' : 'http://' ) . wp_unslash( $_SERVER['HTTP_HOST'] ) . wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by esc_url_raw() and checked by wp_validate_redirect() below.
		$url = wp_validate_redirect( esc_url_raw( $url ), '' );

		if ( '' === $url ) {
			return;
		}

		$state['reloaded'] = time();

		update_option( self::OPTION, $state, true );

		nocache_headers();

		// Validated above; wp_safe_redirect() would send a failed check to wp-admin instead of skipping.
		wp_redirect( $url, 302, 'AyeCode Plugin Guard' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * A plugin package was put in place: check before the next request loads it.
	 *
	 * @param bool|\WP_Error $response   Installation response.
	 * @param array          $hook_extra Extra arguments passed to the upgrader.
	 * @return bool|\WP_Error The response, unchanged.
	 */
	public function on_upgrader_post_install( $response, $hook_extra = [] ) {
		if ( ! is_wp_error( $response ) && $this->is_plugin_upgrade( $hook_extra ) ) {
			$this->check( true );
		}

		return $response;
	}

	/**
	 * An update run finished: check again, which also activates the addons that were
	 * stopped earlier in the run and have since received their version 3 build.
	 *
	 * @param object $upgrader   Upgrader instance.
	 * @param array  $hook_extra Extra arguments passed to the upgrader.
	 * @return void
	 */
	public function on_upgrader_process_complete( $upgrader, $hook_extra = [] ) {
		if ( $this->is_plugin_upgrade( $hook_extra ) ) {
			$this->check( true );
		}
	}

	/**
	 * Whether upgrader arguments describe a plugin install or update.
	 *
	 * @param mixed $hook_extra Extra arguments passed to the upgrader.
	 * @return bool
	 */
	protected function is_plugin_upgrade( $hook_extra ) {
		if ( ! is_array( $hook_extra ) ) {
			return false;
		}

		return ( isset( $hook_extra['type'] ) && 'plugin' === $hook_extra['type'] ) || ! empty( $hook_extra['plugin'] ) || ! empty( $hook_extra['plugins'] );
	}

	/**
	 * Describe why a plugin may not be activated, or return null when it may.
	 *
	 * @param string $plugin Plugin file.
	 * @return array|null
	 */
	protected function get_refusal( $plugin ) {
		if ( ! is_string( $plugin ) || '' === $plugin ) {
			return null;
		}

		$this->load_plugin_functions();

		unset( $this->headers[ $plugin ] );

		return $this->get_stale_info( $plugin, $this->get_active_cores() );
	}

	/**
	 * Refuse activation from the Plugins screen before WordPress includes the plugin.
	 *
	 * Only reads the request. WordPress still does its own permission and nonce checks
	 * for whatever is left to activate.
	 *
	 * @return void
	 */
	public function refuse_on_plugins_screen() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification -- Nothing is activated here, a request is only turned down.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( 'activate' === $action && isset( $_REQUEST['plugin'] ) && is_string( $_REQUEST['plugin'] ) ) {
			$plugin = sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) );
			$info   = $this->get_refusal( $plugin );

			if ( $info ) {
				$this->hold( $plugin, $info, 'refused', is_network_admin() );

				wp_safe_redirect( self_admin_url( 'plugins.php' ) );
				exit;
			}
		} elseif ( 'activate-selected' === $action && ! empty( $_POST['checked'] ) && is_array( $_POST['checked'] ) ) {
			foreach ( $_POST['checked'] as $index => $raw ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Each value is sanitized below, the rest are left for WordPress untouched.
				$plugin = is_string( $raw ) ? sanitize_text_field( wp_unslash( $raw ) ) : '';
				$info   = $this->get_refusal( $plugin );

				if ( $info ) {
					$this->hold( $plugin, $info, 'refused', is_network_admin() );

					unset( $_POST['checked'][ $index ] );
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Activation by any other route (WP-CLI, REST, AJAX, another plugin): WordPress has
	 * already included the plugin file, so stop its activation routine from running.
	 *
	 * @param string $plugin Plugin file.
	 * @return void
	 */
	public function on_activate_plugin( $plugin ) {
		$info = $this->get_refusal( $plugin );

		if ( $info ) {
			remove_all_actions( 'activate_' . $plugin );

			$this->refusing[ $plugin ] = $info;
		}
	}

	/**
	 * Undo an activation that had to be refused, or check the addons of a core that
	 * was just activated.
	 *
	 * @param string $plugin       Plugin file.
	 * @param bool   $network_wide Whether it was activated for the network.
	 * @return void
	 */
	public function on_activated_plugin( $plugin, $network_wide = false ) {
		if ( isset( $this->refusing[ $plugin ] ) ) {
			$info    = $this->refusing[ $plugin ];
			$network = $network_wide && is_multisite();

			unset( $this->refusing[ $plugin ] );

			deactivate_plugins( $plugin, true, $network );

			$this->hold( $plugin, $info, 'refused', $network );

			if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
				\WP_CLI::warning(
					sprintf(
						/* translators: 1: plugin name, 2: plugin version, 3: core plugin name, 4: core plugin version */
						__( '%1$s %2$s was not activated: it was built for the previous major version of %3$s and cannot run with %3$s %4$s. Install its version 3 update first.', 'ayecode-connect' ),
						$info['name'],
						$info['version'],
						$info['core'],
						$info['core_version']
					)
				);
			}

			return;
		}

		foreach ( $this->get_products() as $product ) {
			if ( $product['core'] === $plugin ) {
				$this->check( true );
				break;
			}
		}
	}

	/**
	 * The notice lists the current user may see and dismiss.
	 *
	 * @return array Values for get_held(): false for this site, true for the network.
	 */
	protected function get_visible_scopes() {
		$scopes = [];

		if ( ! is_network_admin() && current_user_can( 'activate_plugins' ) ) {
			$scopes[] = false;
		}

		if ( is_multisite() && current_user_can( 'manage_network_plugins' ) ) {
			$scopes[] = true;
		}

		return $scopes;
	}

	/**
	 * Keep the records current while a notice is pending, and handle its dismissal.
	 *
	 * @return void
	 */
	public function on_admin_init() {
		$scopes = $this->get_visible_scopes();

		if ( empty( $scopes ) ) {
			return;
		}

		if ( ! wp_doing_ajax() ) {
			$this->review_held();
		}

		$this->maybe_handle_choice();

		if ( ! isset( $_GET['ayecode_plugin_guard_dismiss'], $_GET['_wpnonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ayecode_plugin_guard_dismiss' ) ) {
			return;
		}

		foreach ( $scopes as $network ) {
			$held = $this->get_held( $network );

			foreach ( $held as $plugin => $entry ) {
				// Only a deactivated plugin is kept on record: it is activated again after its update.
				if ( isset( $entry['status'] ) && 'deactivated' === $entry['status'] ) {
					$held[ $plugin ]['dismissed'] = true;
				} else {
					unset( $held[ $plugin ] );
				}
			}

			$this->set_held( $network, $held );
		}

		wp_safe_redirect( remove_query_arg( [ 'ayecode_plugin_guard_dismiss', '_wpnonce' ] ) );
		exit;
	}

	/**
	 * Act on the choice made in the notice: continue with version 3, or go back.
	 *
	 * @return void
	 */
	protected function maybe_handle_choice() {
		if ( ! isset( $_GET['ayecode_plugin_guard_choice'], $_GET['ayecode_plugin_guard_product'], $_GET['_wpnonce'] ) || ! $this->can_choose() ) {
			return;
		}

		$choice = sanitize_key( wp_unslash( $_GET['ayecode_plugin_guard_choice'] ) );
		$key    = sanitize_key( wp_unslash( $_GET['ayecode_plugin_guard_product'] ) );

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ayecode_plugin_guard_choice_' . $key ) ) {
			return;
		}

		$pending = $this->get_pending();

		if ( ! isset( $pending[ $key ] ) ) {
			return;
		}

		$back = remove_query_arg( [ 'ayecode_plugin_guard_choice', 'ayecode_plugin_guard_product', '_wpnonce' ] );

		if ( 'continue' === $choice ) {
			$this->choose_continue( $key );
		} elseif ( 'back' === $choice && current_user_can( 'update_plugins' ) ) {
			$result = $this->go_back( $key );

			if ( is_wp_error( $result ) ) {
				$state = get_option( self::OPTION );

				if ( is_array( $state ) && isset( $state['cores'][ $key ] ) ) {
					$state['cores'][ $key ]['error'] = $result->get_error_message();

					update_option( self::OPTION, $state, true );
				}
			} else {
				// The files on disk are the previous version now and this request is still
				// running version 3: leave before anything else runs.
				$back = self_admin_url( 'plugins.php' );
			}
		} else {
			return;
		}

		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Ask the administrator to continue with version 3 or go back, per core.
	 *
	 * On every admin page and without a dismiss button: it goes when the choice is made.
	 *
	 * @return void
	 */
	protected function render_choice_notice() {
		if ( ! $this->can_choose() ) {
			return;
		}

		foreach ( $this->get_pending() as $key => $pending ) {
			$url = wp_nonce_url(
				add_query_arg( 'ayecode_plugin_guard_product', $key ),
				'ayecode_plugin_guard_choice_' . $key
			);

			echo '<div class="notice notice-warning ayecode-plugin-guard-choice">';
			echo '<p><strong>' . esc_html(
				sprintf(
					/* translators: %s: core plugin name */
					__( '%s version 3 is installed, but some of your plugins are not ready for it', 'ayecode-connect' ),
					$pending['name']
				)
			) . '</strong></p>';

			if ( '' !== $pending['error'] ) {
				echo '<p class="notice notice-error inline">' . esc_html(
					sprintf(
						/* translators: %s: error message */
						__( 'Going back did not work: %s', 'ayecode-connect' ),
						$pending['error']
					)
				) . '</p>';
			}

			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: core plugin name */
					__( 'These plugins were built for the previous major version of %s and cannot run with version 3:', 'ayecode-connect' ),
					$pending['name']
				)
			) . '</p><ul class="ul-disc">';

			foreach ( $pending['plugins'] as $entry ) {
				echo '<li>' . esc_html( trim( $entry['name'] . ' ' . $entry['version'] ) ) . '</li>';
			}

			echo '</ul>';

			if ( $pending['stopped'] ) {
				echo '<p>' . esc_html__( 'An error stopped your site from loading, so some of them have already been deactivated.', 'ayecode-connect' ) . '</p>';
			}

			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: core plugin name */
					__( 'Continue with version 3 and these plugins are deactivated until their own version 3 updates are installed, then they are activated again. Or go back: the latest previous version of %s is installed from WordPress.org and these plugins keep running with it. Nothing is deleted either way.', 'ayecode-connect' ),
					$pending['name']
				)
			) . '</p>';

			echo '<p><a class="button button-primary" href="' . esc_url( add_query_arg( 'ayecode_plugin_guard_choice', 'continue', $url ) ) . '">' . esc_html__( 'Continue with version 3', 'ayecode-connect' ) . '</a> ';

			if ( current_user_can( 'update_plugins' ) ) {
				echo '<a class="button" href="' . esc_url( add_query_arg( 'ayecode_plugin_guard_choice', 'back', $url ) ) . '">' . esc_html__( 'Go back to the previous version', 'ayecode-connect' ) . '</a>';
			}

			echo '</p></div>';
		}
	}

	/**
	 * Show which plugins were stopped and why, until the notice is dismissed.
	 *
	 * Uses the WordPress notice markup only, so it follows the admin color scheme.
	 *
	 * @return void
	 */
	public function render_notice() {
		$this->render_choice_notice();

		$groups = [
			'deactivated' => [],
			'refused'     => [],
			'restored'    => [],
		];

		foreach ( $this->get_visible_scopes() as $network ) {
			foreach ( $this->get_held( $network ) as $entry ) {
				if ( is_array( $entry ) && empty( $entry['dismissed'] ) && isset( $entry['status'], $groups[ $entry['status'] ] ) ) {
					$groups[ $entry['status'] ][] = $entry;
				}
			}
		}

		if ( ! array_filter( $groups ) ) {
			return;
		}

		$intros = [
			'deactivated' => __( 'These plugins were built for the previous major version of the plugin they extend. That plugin is now on version 3, so they were deactivated to prevent errors on your site:', 'ayecode-connect' ),
			'refused'     => __( 'These plugins could not be activated. They were built for the previous major version of the plugin they extend, which is now on version 3:', 'ayecode-connect' ),
			'restored'    => __( 'These plugins have been updated to a compatible version and were activated again:', 'ayecode-connect' ),
		];

		$dismiss_url = wp_nonce_url( add_query_arg( 'ayecode_plugin_guard_dismiss', 1 ), 'ayecode_plugin_guard_dismiss' );
		$waiting     = $groups['deactivated'] || $groups['refused'];

		echo '<div id="ayecode-plugin-guard-notice" class="notice ' . ( $waiting ? 'notice-warning' : 'notice-success' ) . ' is-dismissible">';
		echo '<p><strong>' . esc_html( $waiting ? __( 'Some plugins need an update before they can run', 'ayecode-connect' ) : __( 'Plugins activated again', 'ayecode-connect' ) ) . '</strong></p>';

		foreach ( $groups as $status => $entries ) {
			if ( empty( $entries ) ) {
				continue;
			}

			echo '<p>' . esc_html( $intros[ $status ] ) . '</p><ul class="ul-disc">';

			foreach ( $entries as $entry ) {
				if ( 'restored' === $status ) {
					$line = trim( $entry['name'] . ' ' . $entry['version'] );
				} else {
					$line = sprintf(
						/* translators: 1: plugin name, 2: plugin version, 3: core plugin name, 4: core plugin version */
						__( '%1$s %2$s (extends %3$s, now version %4$s)', 'ayecode-connect' ),
						$entry['name'],
						$entry['version'],
						$entry['core'],
						$entry['core_version']
					);
				}

				echo '<li>' . esc_html( $line ) . '</li>';
			}

			echo '</ul>';
		}

		if ( $waiting ) {
			echo '<p>' . esc_html__( 'Each plugin can be activated again as soon as its own version 3 update is installed. Nothing was deleted: the plugins are still installed and their settings and data are untouched.', 'ayecode-connect' ) . '</p>';
		}

		echo '<p><a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Dismiss this notice', 'ayecode-connect' ) . '</a></p>';
		echo '</div>';

		// The close button WordPress adds only hides the notice, this makes it dismiss it.
		$script = sprintf(
			'(function(){var n=document.getElementById("ayecode-plugin-guard-notice");if(!n||!window.fetch){return;}n.addEventListener("click",function(e){if(e.target&&e.target.closest&&e.target.closest(".notice-dismiss")){window.fetch(%s,{credentials:"same-origin"});}});})();',
			wp_json_encode( html_entity_decode( $dismiss_url, ENT_QUOTES ) )
		);

		if ( function_exists( 'wp_print_inline_script_tag' ) ) {
			wp_print_inline_script_tag( $script );
		} else {
			echo '<script>' . $script . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static script, the URL is JSON encoded.
		}
	}
}
