<?php
/**
 * Plugin bootstrap.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core;

use TenupFramework\ModuleInitialization;

/**
 * Starts the plugin's modules.
 */
final class Plugin {
	/**
	 * Registers the plugin's hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		// Priority 8 as in wp-scaffold. Modules may hook "init" at the default 10.
		add_action( 'init', [ $this, 'init_modules' ], 8 );
	}

	/**
	 * Registers every class under src/ that implements ModuleInterface.
	 *
	 * @return void
	 */
	public function init_modules(): void {
		ModuleInitialization::instance()->init_classes( __DIR__ );
	}
}
