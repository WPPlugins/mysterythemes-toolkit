<?php
/**
 * MysteryThemes Toolkit Gutenberg Framework
 *
 * Reusable Gutenberg framework and common block registration engine.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MysteryThemes_Toolkit_Gutenberg_Framework' ) ) {

	/**
	 * Class MysteryThemes_Toolkit_Gutenberg_Framework
	 */
	class MysteryThemes_Toolkit_Gutenberg_Framework {

		/**
		 * Instance of this class.
		 *
		 * @var MysteryThemes_Toolkit_Gutenberg_Framework
		 */
		private static $instance = null;

		/**
		 * Registered block types.
		 *
		 * @var array
		 */
		private $registered_blocks = array();

		/**
		 * Get instance of this class.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit_Gutenberg_Framework
		 */
		public static function get_instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Constructor.
		 *
		 * @since 1.1.0
		 */
		public function __construct() {
			if ( version_compare( get_bloginfo( 'version' ), '5.8', '>=' ) ) {
				add_filter( 'block_categories_all', array( $this, 'register_block_categories' ), 10, 2 );
			} else {
				add_filter( 'block_categories', array( $this, 'register_block_categories' ), 10, 2 );
			}
			add_action( 'init', array( $this, 'register_core_blocks' ), 10 );
			add_action( 'init', array( $this, 'trigger_block_registrations' ), 20 );
			add_action( 'enqueue_block_assets', array( $this, 'enqueue_common_block_assets' ) );

			do_action( 'mysterythemes_toolkit_gutenberg_loaded', $this );
		}

		/**
		 * Register block categories.
		 *
		 * Places News Portal first, followed by MysteryThemes Toolkit at the top of the inserter.
		 *
		 * @since 1.1.0
		 * @param array                   $categories Array of block categories.
		 * @param WP_Block_Editor_Context $context    Block editor context.
		 * @return array
		 */
		public function register_block_categories( $categories, $context = null ) {
			// Clean any existing instances to maintain exact order.
			$cleaned_categories = array();
			foreach ( $categories as $cat ) {
				if ( ! in_array( $cat['slug'], array( 'news-portal', 'mysterythemes-toolkit' ), true ) ) {
					$cleaned_categories[] = $cat;
				}
			}

			$top_categories = array();

			// Prepend News Portal category only when News Portal Free theme is active.
			if ( class_exists( 'MysteryThemes_Toolkit_News_Portal_Blocks' ) && MysteryThemes_Toolkit_News_Portal_Blocks::is_theme_active() ) {
				$top_categories[] = array(
					'slug'  => 'news-portal',
					'title' => __( 'News Portal', 'mysterythemes-toolkit' ),
					'icon'  => null,
				);
			}

			// Prepend MysteryThemes Toolkit category.
			$top_categories[] = array(
				'slug'  => 'mysterythemes-toolkit',
				'title' => __( 'MysteryThemes Toolkit', 'mysterythemes-toolkit' ),
				'icon'  => null,
			);

			$categories = array_merge( $top_categories, $cleaned_categories );

			return apply_filters( 'mysterythemes_toolkit_block_categories', $categories, $context );
		}

		/**
		 * Register Core MysteryThemes Toolkit blocks.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function register_core_blocks() {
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

			wp_register_style(
				'mysterythemes-toolkit-blocks',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/css/blocks.css',
				array(),
				MYSTERYTHEMES_TOOLKIT_VERSION
			);

			wp_register_style(
				'mysterythemes-toolkit-editor',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/css/editor.css',
				array( 'mysterythemes-toolkit-blocks' ),
				MYSTERYTHEMES_TOOLKIT_VERSION
			);

			$core_blocks = array(
				'post-meta',
				'content-info',
				'post-navigation',
			);

			foreach ( $core_blocks as $block ) {
				$block_path = MYSTERYTHEMES_TOOLKIT_DIR . 'includes/gutenberg/blocks/common/' . $block;
				$this->register_block( $block_path );
			}
		}

		/**
		 * Trigger custom block registrations via action hook.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function trigger_block_registrations() {
			do_action( 'mysterythemes_toolkit_register_blocks', $this );
		}

		/**
		 * Register a single Gutenberg block from a folder containing block.json.
		 *
		 * @since 1.1.0
		 * @param string $block_path Path to block directory or block.json file.
		 * @param array  $args       Optional additional registration args.
		 * @return WP_Block_Type|false
		 */
		public function register_block( $block_path, $args = array() ) {
			if ( ! function_exists( 'register_block_type' ) ) {
				return false;
			}

			$json_file = is_dir( $block_path ) ? rtrim( $block_path, '/' ) . '/block.json' : $block_path;

			if ( file_exists( $json_file ) ) {
				$registered = register_block_type( $block_path, $args );
				if ( $registered ) {
					$this->registered_blocks[ $registered->name ] = $registered;
					return $registered;
				}
			}

			return false;
		}

		/**
		 * Public API to register a collection of blocks for a specific theme or addon.
		 *
		 * @since 1.1.0
		 * @param string $theme_slug Theme or addon identifier slug.
		 * @param array  $blocks     Array of block directory slugs.
		 * @param string $blocks_dir Base directory where blocks reside.
		 * @param array  $args       Optional registration arguments.
		 * @return array Array of registered WP_Block_Type instances.
		 */
		public function register_theme_blocks( $theme_slug, $blocks = array(), $blocks_dir = '', $args = array() ) {
			$registered = array();

			if ( empty( $blocks_dir ) ) {
				$blocks_dir = MYSTERYTHEMES_TOOLKIT_DIR . 'includes/gutenberg/blocks/themes/' . sanitize_key( $theme_slug ) . '/';
			} else {
				$blocks_dir = trailingslashit( $blocks_dir );
			}

			foreach ( $blocks as $block_slug ) {
				$path       = $blocks_dir . $block_slug;
				$block_type = $this->register_block( $path, $args );
				if ( $block_type ) {
					$registered[ $block_slug ] = $block_type;
				}
			}

			return $registered;
		}

		/**
		 * Enqueue common assets required by blocks.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function enqueue_common_block_assets() {
			wp_enqueue_style( 'dashicons' );
		}

		/**
		 * Get all registered block types.
		 *
		 * @since 1.1.0
		 * @return array
		 */
		public function get_registered_blocks() {
			return $this->registered_blocks;
		}
	}
}
