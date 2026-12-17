<?php
/**
 * Editorial flag taxonomy.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Taxonomies;

use TenupFramework\Taxonomies\AbstractTaxonomy;

/**
 * Registers the flags that select articles, such as "featured" (ADR-012).
 */
final class Flag extends AbstractTaxonomy {
	/**
	 * Taxonomy name.
	 */
	public const NAME = 'pt_flag';

	/**
	 * Taxonomy name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return self::NAME;
	}

	/**
	 * Singular label.
	 *
	 * @return string
	 */
	public function get_singular_label(): string {
		return __( 'Flag', 'pulsetech-core' );
	}

	/**
	 * Plural label.
	 *
	 * @return string
	 */
	public function get_plural_label(): string {
		return __( 'Flags', 'pulsetech-core' );
	}

	/**
	 * Post types that use the taxonomy.
	 *
	 * @return string[]
	 */
	public function get_post_types(): array {
		return [ 'post' ];
	}

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Registration arguments.
	 *
	 * Flags have no archive pages. The terms are fixed, because code refers to
	 * their slugs: editors only assign them.
	 *
	 * @return array<string, mixed>
	 */
	public function get_options(): array {
		return [
			'labels'            => $this->get_labels(),
			'hierarchical'      => true, // Checkboxes in the editor.
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'manage_options',
				'edit_terms'   => 'do_not_allow',
				'delete_terms' => 'do_not_allow',
				'assign_terms' => 'edit_posts',
			],
		];
	}

	/**
	 * Hooks the term creation.
	 *
	 * A must-use plugin has no activation hook, so the terms are checked in the
	 * admin, which is where they are assigned.
	 *
	 * @return void
	 */
	public function after_register(): void {
		add_action( 'admin_init', [ self::class, 'create_terms' ] );
	}

	/**
	 * Creates the flags that do not exist yet.
	 *
	 * @return void
	 */
	public static function create_terms(): void {
		$flags = [
			'featured'  => __( 'Featured', 'pulsetech-core' ),
			'opinion'   => __( 'Opinion', 'pulsetech-core' ),
			'tutorial'  => __( 'Tutorial', 'pulsetech-core' ),
			'sponsored' => __( 'Sponsored', 'pulsetech-core' ),
		];

		foreach ( $flags as $slug => $name ) {
			if ( ! term_exists( $slug, self::NAME ) ) {
				wp_insert_term( $name, self::NAME, [ 'slug' => $slug ] );
			}
		}
	}
}
