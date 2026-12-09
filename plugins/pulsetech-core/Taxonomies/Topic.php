<?php
namespace PulseTech\Core\Taxonomies;

final class Topic {
	public function register(): void {
		register_taxonomy( 'topic', [ 'post' ], [
			'label'             => __( 'Topics', 'pulsetech-core' ),
			'hierarchical'      => true,
			'show_in_rest'      => true, // wajib agar muncul di block editor
			'rewrite'           => [ 'slug' => 'topic' ],
			'show_admin_column' => true,
		] );
	}
}
