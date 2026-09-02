<?php
/**
 * MysteryThemes Toolkit
 *
 * Common Gutenberg blocks and reusable functionality for MysteryThemes themes.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.0.0
 *
 * Plugin Name: MysteryThemes Toolkit
 * Plugin URI: 
 * Description: Common Gutenberg blocks and reusable content tools for MysteryThemes themes and any WordPress theme.
 * Version: 1.0.0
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
	define( 'MYSTERYTHEMES_TOOLKIT_VERSION', '1.0.0' );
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

/**
 * Load plugin textdomain.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mysterythemes_toolkit_load_textdomain() {
	load_plugin_textdomain(
		'mysterythemes-toolkit',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'init', 'mysterythemes_toolkit_load_textdomain' );

/**
 * Register MysteryThemes Toolkit blocks.
 *
 * Blocks are registered from their block.json metadata so that WordPress can
 * manage their editor and frontend assets correctly.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mysterythemes_toolkit_register_blocks() {
	wp_register_script(
		'mysterythemes-toolkit-blocks',
		MYSTERYTHEMES_TOOLKIT_URL . 'assets/js/blocks.js',
		array(
			'wp-blocks',
			'wp-block-editor',
			'wp-components',
			'wp-element',
			'wp-i18n',
			'wp-server-side-render',
		),
		MYSTERYTHEMES_TOOLKIT_VERSION,
		true
	);

	$blocks = array(
		'post-meta',
		'content-info',
		'post-navigation',
	);

	foreach ( $blocks as $block ) {
		$block_path = MYSTERYTHEMES_TOOLKIT_DIR . 'blocks/' . $block;

		if ( file_exists( $block_path . '/block.json' ) ) {
			register_block_type( $block_path );
		}
	}
}
add_action( 'init', 'mysterythemes_toolkit_register_blocks' );

/**
 * Register MysteryThemes Toolkit block category and place it first in the inserter.
 *
 * @since 1.0.0
 *
 * @param array                   $block_categories Array of categories for block types.
 * @param WP_Block_Editor_Context $editor_context   The current block editor context.
 * @return array
 */
function mysterythemes_toolkit_block_categories( $block_categories, $editor_context ) {
	$category = array(
		'slug'  => 'mysterythemes-toolkit',
		'title' => __( 'MysteryThemes Toolkit', 'mysterythemes-toolkit' ),
		'icon'  => null,
	);

	array_unshift( $block_categories, $category );

	return $block_categories;
}
add_filter( 'block_categories_all', 'mysterythemes_toolkit_block_categories', 10, 2 );

/**
 * Enqueue Dashicons stylesheet for frontend and editor block rendering.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mysterythemes_toolkit_enqueue_block_assets() {
	wp_enqueue_style( 'dashicons' );
}
add_action( 'enqueue_block_assets', 'mysterythemes_toolkit_enqueue_block_assets' );

/**
 * Load common helper functions.
 *
 * @since 1.0.0
 */
require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/common/functions.php';
