<?php
/**
 * AyeCode Package Loader (v1.0.1)
 *
 * Handles version negotiation, PSR-4 autoloading, and bootstrapping for AyeCode UI.
 * Shared across all copies of the package (standalone plugin install + composer dependency).
 *
 * Do NOT edit below the configuration block.
 *
 * @since 1.0.0 Initial release.
 * @since 1.0.1 Bail with `return` instead of `exit`, so composer CLI tooling survives.
 */

// Bail if accessed directly.
//
// `return`, not `exit`: this file is a composer `autoload.files` entry, so it runs
// on every `require vendor/autoload.php` including CLI tooling (phpcs, phpunit,
// phpstan) where ABSPATH is undefined. `exit` there terminates the calling tool
// with status 0 and no output, so the run looks clean while doing nothing. A
// top-level `return` still halts this file when it is requested directly.
if ( ! defined( 'ABSPATH' ) ) {
	return;
}

// Plugin guard: stops version 2 addons from running beside a version 3 core. It is
// loaded here, outside the negotiation below, because it has its own (the newest
// guard on the site runs, whichever AyeCode UI wins) and must be in place before
// plugins_loaded. See plugin-guard.php.
require_once __DIR__ . '/plugin-guard.php';

// AyeCode Package Loader (v1.0.1)
( function () {
	// -------------------------------------------------------------------------
	// CONFIGURATION
	// -------------------------------------------------------------------------

	$registry_key = 'ayecode_ui_registry';
	$this_version = '3.0.4-beta';
	$this_path    = dirname( __FILE__ );
	$prefix       = 'AyeCode\\UI\\';
	$loader_class = 'AyeCode\\UI\\Loader';

	$loader_hook     = 'plugins_loaded';
	$loader_priority = 10;

	$winning_constants = [
		'AYECODE_UI_VERSION'     => $this_version,
		'AYECODE_UI_PLUGIN_DIR'  => $this_path . '/',
		'AYECODE_UI_PLUGIN_FILE' => $this_path . '/wp-ayecode-ui.php',
	];

	// -------------------------------------------------------------------------
	// DO NOT EDIT BELOW THIS LINE. CORE PACKAGE NEGOTIATION LOGIC.
	// -------------------------------------------------------------------------

	/**
	 * Step 1: Version Negotiation (Priority 1)
	 */
	add_action( 'plugins_loaded', function () use ( $registry_key, $this_version, $this_path ) {
		if ( empty( $GLOBALS[ $registry_key ] ) || version_compare( $this_version, $GLOBALS[ $registry_key ]['version'], '>' ) ) {
			$GLOBALS[ $registry_key ] = [
				'version' => $this_version,
				'path'    => $this_path,
			];
		}
	}, 1 );

	/**
	 * Step 2: Lazy Loading Registration (Priority 2)
	 */
	add_action( 'plugins_loaded', function () use ( $registry_key, $this_path, $prefix ) {
		if ( empty( $GLOBALS[ $registry_key ] ) || $GLOBALS[ $registry_key ]['path'] !== $this_path ) {
			return;
		}

		$base_dir = $this_path . '/src/';

		spl_autoload_register( function ( $class ) use ( $prefix, $base_dir ) {
			if ( strpos( $class, $prefix ) !== 0 ) {
				return;
			}

			$relative_class = substr( $class, strlen( $prefix ) );
			$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

			if ( file_exists( $file ) ) {
				require $file;
			}
		}, true, true );

	}, 2 );

	/**
	 * Step 3: Package Initialization (Configurable Hook/Priority)
	 */
	if ( ! empty( $loader_class ) ) {
		add_action( $loader_hook, function () use ( $registry_key, $this_path, $loader_class, $winning_constants ) {
			if ( empty( $GLOBALS[ $registry_key ] ) || $GLOBALS[ $registry_key ]['path'] !== $this_path ) {
				return;
			}

			foreach ( $winning_constants as $name => $value ) {
				if ( ! defined( $name ) ) {
					define( $name, $value );
				}
			}

			// Load global functions that must always be available.
			require_once $this_path . '/src/functions.php';

			// class_exists() triggers the autoloader registered in Step 2.
			if ( class_exists( $loader_class ) ) {
				new $loader_class();
			}
		}, $loader_priority );
	}

} )();
