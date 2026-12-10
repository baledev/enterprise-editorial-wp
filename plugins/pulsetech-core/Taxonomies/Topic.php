<?php
/**
 * Topic taxonomy.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Taxonomies;

/**
 * Registers the topic taxonomy.
 */
final class Topic {
	/**
	 * Registers the taxonomy.
	 *
	 * @return void
	 */
	public function register(): void {
		register_taxonomy(
			'topic',
			[ 'post' ],
			[
				'label'             => __( 'Topics', 'pulsetech-core' ),
				'hierarchical'      => true,
				'show_in_rest'      => true, // wajib agar muncul di block editor
				'rewrite'           => [ 'slug' => 'topic' ],
				'show_admin_column' => true,
			]
		);
	}
}
