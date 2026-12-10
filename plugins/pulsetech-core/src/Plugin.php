<?php
/**
 * Plugin bootstrap.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core;

use PulseTech\Core\Blocks\Registrar;
use PulseTech\Core\Cache\QueryCache;
use PulseTech\Core\Editor\AllowedBlocks;
use PulseTech\Core\Http\CacheHeaders;
use PulseTech\Core\PostTypes\GuestAuthor;
use PulseTech\Core\Rest\ArticlesController;
use PulseTech\Core\Taxonomies\Topic;

/**
 * Wires the plugin's components into WordPress.
 */
final class Plugin {
	/**
	 * Registers the plugin's hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', [ new GuestAuthor(), 'register' ] );
		add_action( 'init', [ new Topic(), 'register' ] );

		( new AllowedBlocks() )->register();
		( new ArticlesController() )->register();
		( new CacheHeaders() )->register();
		( new QueryCache() )->register();
		( new Registrar( dirname( __DIR__ ) . '/blocks/build' ) )->register();
	}
}
