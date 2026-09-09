<?php
/**
 * MysteryThemes Toolkit
 *
 * Common Gutenberg blocks, theme integrations, and reusable functionality for MysteryThemes themes.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.0.0
 *
 * Plugin Name: MysteryThemes Toolkit
 * Plugin URI: https://mysterythemes.com/
 * Description: MysteryThemes Toolkit is a companion plugin for MysteryThemes WordPress themes that extends the block editor with reusable Gutenberg blocks and common theme features. It provides blocks such as Post Meta, Content Info, and Post Navigation to help you create and customize content layouts directly in the WordPress block editor. The plugin is designed to work seamlessly with supported MysteryThemes themes while keeping common block functionality separate, reusable, and theme-independent.
 * Version: 1.1.1
 * Author: MysteryThemes
 * Author URI: https://mysterythemes.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mysterythemes-toolkit
 * Requires at least: 6.3
 * Requires PHP: 7.4
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MYSTERYTHEMES_TOOLKIT_VERSION' ) ) {
	define( 'MYSTERYTHEMES_TOOLKIT_VERSION', '1.1.1' );
}

if ( ! defined( 'MYSTERYTHEMES_TOOLKIT_FILE' ) ) {
	define( 'MYSTERYTHEMES_TOOLKIT_FILE', __FILE__ );
}

if ( ! defined( 'MYSTERYTHEMES_TOOLKIT_DIR' ) ) {
	define( 'MYSTERYTHEMES_TOOLKIT_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'MYSTERYTHEMES_TOOLKIT_URL' ) ) {
	define( 'MYSTERYTHEMES_TOOLKIT_URL', plugin_dir_url( __FILE__ ) );
}

// Load main plugin orchestrator class.
require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/class-mysterythemes-toolkit.php';

/**
 * Main instance of MysteryThemes Toolkit.
 *
 * Returns the main instance of MysteryThemes_Toolkit to prevent the need to use globals.
 *
 * @since 1.1.0
 * @return MysteryThemes_Toolkit
 */
function mysterythemes_toolkit() {
	return MysteryThemes_Toolkit::get_instance();
}

// Initialize the plugin.
mysterythemes_toolkit();
