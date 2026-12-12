<?php
/**
 * Topic taxonomy.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Taxonomies;

use TenupFramework\Taxonomies\AbstractTaxonomy;

/**
 * Registers the topic taxonomy.
 */
final class Topic extends AbstractTaxonomy {
	/**
	 * Taxonomy name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'topic';
	}

	/**
	 * Singular label.
	 *
	 * @return string
	 */
	public function get_singular_label(): string {
		return __( 'Topic', 'pulsetech-core' );
	}

	/**
	 * Plural label.
	 *
	 * @return string
	 */
	public function get_plural_label(): string {
		return __( 'Topics', 'pulsetech-core' );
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
	 * Replaces the framework defaults, which differ in hierarchy, rewrite and labels.
	 *
	 * @return array<string, mixed>
	 */
	public function get_options(): array {
		return [
			'label'             => $this->get_plural_label(),
			'hierarchical'      => true,
			'show_in_rest'      => true, // Required for the block editor.
			'rewrite'           => [ 'slug' => 'topic' ],
			'show_admin_column' => true,
		];
	}
}
