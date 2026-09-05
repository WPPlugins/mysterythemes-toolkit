<?php
/**
 * Main MysteryThemes Toolkit Orchestrator
 *
 * Coordinates Core/Common, Gutenberg Framework, Theme Integrations, and Elementor Framework.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MysteryThemes_Toolkit' ) ) {

	/**
	 * Class MysteryThemes_Toolkit
	 */
	final class MysteryThemes_Toolkit {

		/**
		 * Plugin instance.
		 *
		 * @var MysteryThemes_Toolkit
		 */
		private static $instance = null;

		/**
		 * Gutenberg framework instance.
		 *
		 * @var MysteryThemes_Toolkit_Gutenberg_Framework
		 */
		public $gutenberg = null;

		/**
		 * News Portal blocks integration instance.
		 *
		 * @var MysteryThemes_Toolkit_News_Portal_Blocks|null
		 */
		public $news_portal = null;

		/**
		 * Elementor framework instance.
		 *
		 * @var MysteryThemes_Toolkit_Elementor_Framework
		 */
		public $elementor = null;

		/**
		 * In-memory cache for supported MysteryThemes parent theme slugs.
		 *
		 * @var array|null
		 */
		private static $supported_parent_themes = null;

		/**
		 * Transient key for caching verified MysteryThemes theme list.
		 *
		 * @var string
		 */
		const THEMES_TRANSIENT_KEY = 'mysterythemes_toolkit_supported_themes';

		/**
		 * Cache duration in seconds (12 hours).
		 *
		 * @var int
		 */
		const CACHE_EXPIRATION = 43200;

		/**
		 * Get single instance of this class.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit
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
		private function __construct() {
			$this->includes();
			$this->init();
		}

		/**
		 * Include required files.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		private function includes() {
			// Core & Common.
			require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/common/functions.php';
			require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/common/class-compatibility.php';

			// Gutenberg Framework.
			require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/gutenberg/class-gutenberg-framework.php';

			// Elementor Framework.
			require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/elementor/class-elementor-framework.php';
		}

		/**
		 * Responsibility A: Query official WordPress.org Theme API for MysteryThemes author themes.
		 *
		 * @since 1.2.0
		 * @return array|false Array of normalized parent theme slugs on success, or false on failure.
		 */
		public static function fetch_mysterythemes_from_api() {
			if ( ! function_exists( 'themes_api' ) ) {
				if ( defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/theme.php' ) ) {
					require_once ABSPATH . 'wp-admin/includes/theme.php';
				}
			}

			if ( ! function_exists( 'themes_api' ) ) {
				return false;
			}

			$args = array(
				'author'   => 'mysterythemes',
				'per_page' => 100,
				'fields'   => array(
					'description'  => false,
					'sections'     => false,
					'tags'         => false,
					'rating'       => false,
					'ratings'      => false,
					'downloaded'   => false,
					'downloadlink' => false,
					'last_updated' => false,
					'homepage'     => false,
					'screenshots'  => false,
					'parent'       => true,
				),
			);

			try {
				$response = themes_api( 'query_themes', $args );

				if ( is_wp_error( $response ) || empty( $response->themes ) || ! is_array( $response->themes ) ) {
					return false;
				}

				$parent_slugs = array();

				foreach ( $response->themes as $theme_item ) {
					$theme_obj = (object) $theme_item;

					// Parent themes only: theme either has no 'parent' property or 'parent' is empty.
					$parent_val = isset( $theme_obj->parent ) ? $theme_obj->parent : '';
					if ( empty( $parent_val ) && ! empty( $theme_obj->slug ) ) {
						$parent_slugs[] = sanitize_key( $theme_obj->slug );
					}
				}

				return array_values( array_unique( array_filter( $parent_slugs ) ) );
			} catch ( Exception $e ) {
				return false;
			}
		}

		/**
		 * Responsibility B: Get verified list of supported MysteryThemes parent theme slugs.
		 *
		 * Checks memory cache -> transient cache -> WordPress.org Theme API.
		 * If all fail, returns an empty array (ZERO hardcoded fallback list).
		 *
		 * @since 1.2.0
		 * @return array Array of verified parent theme slugs.
		 */
		public static function get_supported_mysterythemes_list() {
			// 1. In-memory cache.
			if ( null !== self::$supported_parent_themes ) {
				return self::$supported_parent_themes;
			}

			// 2. Transient cache.
			$cached = function_exists( 'get_transient' ) ? get_transient( self::THEMES_TRANSIENT_KEY ) : false;
			if ( false !== $cached && is_array( $cached ) && ! empty( $cached ) ) {
				self::$supported_parent_themes = $cached;
				return self::$supported_parent_themes;
			}

			// 3. Query official Theme API.
			$api_slugs = self::fetch_mysterythemes_from_api();

			if ( false !== $api_slugs && is_array( $api_slugs ) && ! empty( $api_slugs ) ) {
				$parent_slugs = (array) apply_filters( 'mysterythemes_toolkit_supported_parent_themes', $api_slugs );
				$parent_slugs = array_values( array_unique( array_filter( $parent_slugs ) ) );

				if ( function_exists( 'set_transient' ) ) {
					set_transient( self::THEMES_TRANSIENT_KEY, $parent_slugs, self::CACHE_EXPIRATION );
				}

				self::$supported_parent_themes = $parent_slugs;
				return self::$supported_parent_themes;
			}

			// 4. API failure + no cache -> return empty list (never fall back to hardcoded themes).
			self::$supported_parent_themes = array();
			return self::$supported_parent_themes;
		}

		/**
		 * Responsibility C: Detect currently active theme and resolve its parent theme slug.
		 *
		 * Uses wp_get_theme() and theme parent relationships.
		 *
		 * @since 1.2.0
		 * @return string|false Resolved parent theme slug or false if invalid/pro theme.
		 */
		public static function get_active_parent_theme_slug() {
			if ( ! function_exists( 'wp_get_theme' ) ) {
				return false;
			}

			$theme = wp_get_theme();
			if ( ! $theme || ! method_exists( $theme, 'get_template' ) ) {
				return false;
			}

			$template    = $theme->get_template();
			$text_domain = $theme->get( 'TextDomain' );

			// Explicitly reject News Portal Pro (standalone and child themes).
			if ( 'news-portal-pro' === $template || 'news-portal-pro' === $text_domain ) {
				return false;
			}

			$parent = $theme->parent();

			if ( $parent ) {
				$parent_template    = $parent->get_template();
				$parent_text_domain = $parent->get( 'TextDomain' );

				if ( 'news-portal-pro' === $parent_template || 'news-portal-pro' === $parent_text_domain ) {
					return false;
				}

				// For child theme, resolve parent slug.
				$parent_slug = sanitize_key( $parent->get_stylesheet() );
				if ( ! empty( $parent_slug ) ) {
					return $parent_slug;
				}

				$parent_tpl = sanitize_key( $parent_template );
				if ( ! empty( $parent_tpl ) ) {
					return $parent_tpl;
				}
			}

			// For parent theme, use template slug.
			$theme_template = sanitize_key( $template );
			if ( ! empty( $theme_template ) ) {
				return $theme_template;
			}

			$theme_slug = sanitize_key( $theme->get_stylesheet() );
			if ( ! empty( $theme_slug ) ) {
				return $theme_slug;
			}

			return false;
		}

		/**
		 * Responsibility D: Resolve current supported MysteryThemes theme.
		 *
		 * Matches the resolved active parent theme slug against verified WordPress.org MysteryThemes list.
		 *
		 * @since 1.2.0
		 * @return string|false Supported parent theme slug, or false if unsupported.
		 */
		public static function get_current_supported_theme() {
			$active_parent_slug = self::get_active_parent_theme_slug();

			if ( empty( $active_parent_slug ) ) {
				return false;
			}

			$supported_list = self::get_supported_mysterythemes_list();

			if ( empty( $supported_list ) || ! is_array( $supported_list ) ) {
				return false;
			}

			if ( in_array( $active_parent_slug, $supported_list, true ) ) {
				return $active_parent_slug;
			}

			return false;
		}

		/**
		 * Alias for get_current_supported_theme for backward compatibility.
		 *
		 * @since 1.2.0
		 * @return string|false
		 */
		public static function get_supported_mysterythemes_theme() {
			return self::get_current_supported_theme();
		}

		/**
		 * Initialize components.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		private function init() {
			// Detect supported MysteryThemes parent theme.
			$supported_theme = self::get_current_supported_theme();

			if ( $supported_theme ) {
				$this->load_theme_integration( $supported_theme );
			}

			// Initialize Gutenberg Framework.
			$this->gutenberg = MysteryThemes_Toolkit_Gutenberg_Framework::get_instance();

			// Initialize Elementor Framework stub.
			$this->elementor = MysteryThemes_Toolkit_Elementor_Framework::get_instance();

			do_action( 'mysterythemes_toolkit_loaded', $this );
		}

		/**
		 * Responsibility E: Load theme-specific integration based on resolved supported theme.
		 *
		 * @since 1.2.0
		 * @param string $theme_slug Supported theme slug.
		 * @return void
		 */
		public function load_theme_integration( $theme_slug ) {
			switch ( $theme_slug ) {
				case 'news-portal':
					require_once MYSTERYTHEMES_TOOLKIT_DIR . 'includes/gutenberg/themes/class-blocks-news-portal.php';
					MysteryThemes_Toolkit_Compatibility::init();
					$this->news_portal = MysteryThemes_Toolkit_News_Portal_Blocks::get_instance();
					break;

				default:
					// Future themes can register their integration classes here.
					do_action( 'mysterythemes_toolkit_load_theme_integration', $theme_slug, $this );
					break;
			}
		}

		/**
		 * Get Gutenberg framework instance.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit_Gutenberg_Framework
		 */
		public function get_gutenberg() {
			return $this->gutenberg;
		}

		/**
		 * Get News Portal blocks integration instance.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit_News_Portal_Blocks|null
		 */
		public function get_news_portal() {
			return $this->news_portal;
		}

		/**
		 * Get Elementor framework instance.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit_Elementor_Framework
		 */
		public function get_elementor() {
			return $this->elementor;
		}
	}
}
