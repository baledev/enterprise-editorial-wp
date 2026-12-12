<?php
/**
 * Plugin entry point, loaded by ../pulsetech-core-loader.php.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/vendor/autoload.php';

add_action( 'plugins_loaded', [ new Plugin(), 'register' ] );
