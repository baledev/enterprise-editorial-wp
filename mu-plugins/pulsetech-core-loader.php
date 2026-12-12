<?php
/**
 * Plugin Name: PulseTech Core
 * Description: Business logic: CPT, taxonomy, REST, cache.
 * Version: 0.1.0
 * Requires PHP: 8.4
 *
 * WordPress loads only the PHP files at the top of mu-plugins, so this file
 * loads the plugin from its directory.
 *
 * @package PulseTech_Core
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/pulsetech-core/plugin.php';
