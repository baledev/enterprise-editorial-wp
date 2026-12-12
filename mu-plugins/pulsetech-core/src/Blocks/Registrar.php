<?php
/**
 * Block registration.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Blocks;

/**
 * Registers the built blocks and their editor category.
 */
final class Registrar {
	/**
	 * Slug of the category that block.json files refer to.
	 */
	private const CATEGORY = 'pulsetech';

	/**
	 * Sets where the built blocks live.
	 *
	 * @param string $build_dir Directory holding one folder per built block.
	 */
	public function __construct( private readonly string $build_dir ) {}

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
		$metadata_files = glob( $this->build_dir . '/*/block.json' );

		if ( false === $metadata_files ) {
			return;
		}

		foreach ( $metadata_files as $metadata_file ) {
			register_block_type( $metadata_file );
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
