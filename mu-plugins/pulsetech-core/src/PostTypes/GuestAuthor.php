<?php
/**
 * Guest Author post type.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\PostTypes;

use TenupFramework\PostTypes\AbstractPostType;

/**
 * Registers the guest_author post type.
 */
final class GuestAuthor extends AbstractPostType {
	/**
	 * Post type name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'guest_author';
	}

	/**
	 * Singular label.
	 *
	 * @return string
	 */
	public function get_singular_label(): string {
		return __( 'Guest Author', 'pulsetech-core' );
	}

	/**
	 * Plural label.
	 *
	 * @return string
	 */
	public function get_plural_label(): string {
		return __( 'Guest Authors', 'pulsetech-core' );
	}

	/**
	 * Menu icon.
	 *
	 * @return string
	 */
	public function get_menu_icon(): string {
		return 'dashicons-admin-users';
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
	 * Replaces the framework defaults, which differ in supports and labels.
	 *
	 * @return array<string, mixed>
	 */
	public function get_options(): array {
		return [
			'label'        => $this->get_plural_label(),
			'public'       => true,
			'show_in_rest' => true, // Required for the block editor.
			'supports'     => [ 'title', 'editor', 'thumbnail', 'custom-fields' ],
			'rewrite'      => [ 'slug' => 'guest-author' ],
			'has_archive'  => true,
			'menu_icon'    => $this->get_menu_icon(),
		];
	}
}
