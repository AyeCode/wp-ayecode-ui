<?php
/**
 * AyeCode Plugin Guard bootstrap (v1.0.0)
 *
 * Stops version 2 addons from running beside a version 3 core. The logic lives in
 * src/PluginGuard.php, this file only decides which copy of it runs.
 *
 * Every plugin that bundles this package includes this file, so several copies can
 * be present in one request. Each copy records its version here at include time and
 * the newest one is used, whichever plugin was loaded first. This is separate from
 * the package's own version negotiation on purpose: the guard has to be chosen and
 * running before anything boots, and it must not depend on which AyeCode UI wins.
 *
 * The file has no dependencies and keeps to syntax that older PHP versions parse,
 * so the same two files can be dropped into another package line unchanged.
 *
 * @package AyeCode\UI
 * @since 3.0.3
 */

// `return`, not `exit`: this file is reached through a composer `autoload.files`
// entry, see the note at the top of package-loader.php.
if ( ! defined( 'ABSPATH' ) ) {
	return;
}

call_user_func(
	function () {
		// Bump when src/PluginGuard.php changes, so the newest copy on a site wins.
		$this_version = '1.0.0';
		$this_file    = __DIR__ . '/src/PluginGuard.php';
		$registry_key = 'ayecode_plugin_guard_registry';

		$first = empty( $GLOBALS[ $registry_key ] );

		// Once the guard is running the choice is made, a copy included later cannot replace it.
		if ( ! $first && ! empty( $GLOBALS[ $registry_key ]['instance'] ) ) {
			return;
		}

		if ( $first || version_compare( $this_version, $GLOBALS[ $registry_key ]['version'], '>' ) ) {
			$GLOBALS[ $registry_key ] = [
				'version'  => $this_version,
				'file'     => $this_file,
				'instance' => null,
			];
		}

		// Only the first copy registers the hooks, they serve whichever copy wins.
		if ( ! $first ) {
			return;
		}

		$boot = function () use ( $registry_key ) {
			if ( empty( $GLOBALS[ $registry_key ]['instance'] ) ) {
				require_once $GLOBALS[ $registry_key ]['file'];

				$GLOBALS[ $registry_key ]['instance'] = new \AyeCode\UI\PluginGuard( $GLOBALS[ $registry_key ]['version'] );
			}

			return $GLOBALS[ $registry_key ]['instance'];
		};

		// As early as a plugin can act: every plugin file is included, nothing has booted.
		add_action(
			'plugins_loaded',
			function () use ( $boot ) {
				$boot()->init();
			},
			-9999
		);

		// A fatal error before plugins_loaded means the check above never ran. Run it
		// now, so the request after this one loads without the plugins that caused it.
		register_shutdown_function(
			function () use ( $boot ) {
				$error = error_get_last();
				$fatal = [ E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ];

				if ( empty( $error ) || ! in_array( $error['type'], $fatal, true ) || ! function_exists( 'get_option' ) ) {
					return;
				}

				try {
					$boot()->rescue();
				} catch ( \Exception $e ) {
					return;
				} catch ( \Throwable $e ) {
					return;
				}
			}
		);
	}
);
