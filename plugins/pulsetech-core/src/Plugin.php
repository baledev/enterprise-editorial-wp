<?php
namespace PulseTech\Core;

use PulseTech\Core\PostTypes\GuestAuthor;
use PulseTech\Core\Taxonomies\Topic;

final class Plugin {
	public function register(): void {
		add_action( 'init', [ new GuestAuthor(), 'register' ] );
		add_action( 'init', [ new Topic(), 'register' ] );
	}
}
