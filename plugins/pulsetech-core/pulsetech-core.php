<?php
/**
 * Plugin Name: PulseTech Core
 * Description: Business logic: CPT, taxonomy, REST, cache.
 * Version: 0.1.0
 * Requires PHP: 8.2
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/vendor/autoload.php';

add_action( 'plugins_loaded', [ new Plugin(), 'register' ] );
