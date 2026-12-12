<?php
/**
 * Plugin entry point, loaded by ../pulsetech-core-loader.php.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/vendor/autoload.php';

// The framework would otherwise write src/class-loader-cache/ on production and
// staging, and a stale cache would hide classes added by a later deploy.
if ( ! defined( 'TENUP_FRAMEWORK_DISABLE_CLASS_CACHE' ) ) {
	define( 'TENUP_FRAMEWORK_DISABLE_CLASS_CACHE', true );
}

add_action( 'plugins_loaded', [ new Plugin(), 'register' ] );
