<?php
/**
 * Plugin entry point, loaded by ../pulsetech-core-loader.php.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core;

defined( 'ABSPATH' ) || exit;

// A must-use plugin cannot be deactivated, so a fatal error here would take down
// the whole site. Without the Composer autoloader, skip the plugin and say why.
if ( ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%1$s <code>composer install</code></p></div>',
				esc_html__( 'PulseTech Core is not running because its Composer dependencies are missing. In wp-content/mu-plugins/pulsetech-core, run:', 'pulsetech-core' )
			);
		}
	);

	return;
}

require_once __DIR__ . '/vendor/autoload.php';

// The framework would otherwise write src/class-loader-cache/ on production and
// staging, and a stale cache would hide classes added by a later deploy.
if ( ! defined( 'TENUP_FRAMEWORK_DISABLE_CLASS_CACHE' ) ) {
	define( 'TENUP_FRAMEWORK_DISABLE_CLASS_CACHE', true );
}

add_action( 'plugins_loaded', [ new Plugin(), 'register' ] );
