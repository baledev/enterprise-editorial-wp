<?php
/**
 * Guest Author post type.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\PostTypes;

/**
 * Registers the guest_author post type.
 */
final class GuestAuthor {
	/**
	 * Registers the post type.
	 *
	 * @return void
	 */
	public function register(): void {
		register_post_type(
			'guest_author',
			[
				'label'        => __( 'Guest Authors', 'pulsetech-core' ),
				'public'       => true,
				'show_in_rest' => true, // wajib agar muncul di block editor
				'supports'     => [ 'title', 'editor', 'thumbnail', 'custom-fields' ],
				'rewrite'      => [ 'slug' => 'guest-author' ],
				'has_archive'  => true,
				'menu_icon'    => 'dashicons-admin-users',
			]
		);
	}
}
