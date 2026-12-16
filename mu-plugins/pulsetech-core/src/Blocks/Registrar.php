<?php
/**
 * Block registration.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Blocks;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;

/**
 * Registers the built blocks and their editor category.
 */
final class Registrar implements ModuleInterface {
	use Module;

	/**
	 * Slug of the category that block.json files refer to.
	 */
	private const CATEGORY = 'pulsetech';

	/**
	 * Directory holding one folder per built block, relative to the plugin.
	 */
	private const BUILD_DIR = '/dist/blocks';

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_blocks' ] );
		add_filter( 'block_categories_all', [ $this, 'add_category' ] );
	}

	/**
	 * Registers every block found in the build directory.
	 *
	 * A checkout that has not been built yet has no matches and registers nothing.
	 *
	 * @return void
	 */
	public function register_blocks(): void {
		$metadata_files = glob( dirname( __DIR__, 2 ) . self::BUILD_DIR . '/*/block.json' );

		if ( false === $metadata_files ) {
			return;
		}

		foreach ( $metadata_files as $metadata_file ) {
			$block = register_block_type( $metadata_file );

			if ( false === $block ) {
				continue;
			}

			// Core looks for script translations in wp-content/languages only.
			foreach ( $block->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'pulsetech-core', dirname( __DIR__, 2 ) . '/languages' );
			}
		}
	}

	/**
	 * Adds the PulseTech category to the block inserter.
	 *
	 * @param array<int, array<string, mixed>> $categories Registered block categories.
	 * @return array<int, array<string, mixed>>
	 */
	public function add_category( array $categories ): array {
		$categories[] = [
			'slug'  => self::CATEGORY,
			'title' => 'PulseTech',
		];

		return $categories;
	}
}
