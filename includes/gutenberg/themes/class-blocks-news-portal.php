<?php
/**
 * News Portal Gutenberg Blocks Integration Class
 *
 * Registers the 9 free News Portal Gutenberg blocks and provides backward compatibility
 * render functions and asset management.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MysteryThemes_Toolkit_News_Portal_Blocks' ) ) {

	/**
	 * Class MysteryThemes_Toolkit_News_Portal_Blocks
	 */
	class MysteryThemes_Toolkit_News_Portal_Blocks {

		/**
		 * Instance of this class.
		 *
		 * @var MysteryThemes_Toolkit_News_Portal_Blocks
		 */
		private static $instance = null;

		/**
		 * List of News Portal free blocks.
		 *
		 * @var array
		 */
		protected $blocks = array(
			'ads-banner',
			'block-posts',
			'carousel',
			'featured-posts',
			'featured-slider',
			'recent-posts',
			'social-media',
			'tabbed-posts',
			'timeline',
		);

		/**
		 * Check if the active theme is News Portal Free (or a child theme of News Portal Free).
		 *
		 * @since 1.1.0
		 * @return bool
		 */
		public static function is_theme_active() {
			if ( class_exists( 'MysteryThemes_Toolkit' ) && method_exists( 'MysteryThemes_Toolkit', 'get_current_supported_theme' ) ) {
				$active_theme = MysteryThemes_Toolkit::get_current_supported_theme();
				$is_active    = ( 'news-portal' === $active_theme );
				return (bool) apply_filters( 'mysterythemes_toolkit_is_news_portal_active', $is_active, function_exists( 'wp_get_theme' ) ? wp_get_theme() : null );
			}

			if ( ! function_exists( 'wp_get_theme' ) ) {
				return false;
			}

			$theme    = wp_get_theme();
			$template = $theme ? $theme->get_template() : '';

			if ( 'news-portal-pro' === $template ) {
				return false;
			}

			$is_active = ( 'news-portal' === $template );

			return (bool) apply_filters( 'mysterythemes_toolkit_is_news_portal_active', $is_active, $theme );
		}

		/**
		 * Get instance of the class.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit_News_Portal_Blocks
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
			if ( ! self::is_theme_active() ) {
				return;
			}

			add_action( 'init', array( $this, 'register_blocks' ) );
			add_action( 'enqueue_block_assets', array( $this, 'enqueue_editor_canvas_assets' ) );
			add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

			// Register legacy render functions so that themes and templates can call them.
			$this->register_legacy_render_functions();
		}

		/**
		 * Register all 9 News Portal Gutenberg blocks.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function register_blocks() {
			if ( ! self::is_theme_active() || ! function_exists( 'register_block_type' ) ) {
				return;
			}

			$blocks_dir = MYSTERYTHEMES_TOOLKIT_DIR . 'includes/gutenberg/blocks/themes/news-portal/';

			foreach ( $this->blocks as $block ) {
				$block_path = $blocks_dir . $block;
				if ( file_exists( $block_path . '/block.json' ) ) {
					register_block_type( $block_path );
				}
			}
		}

		/**
		 * Register shared vendor styles/scripts and News Portal block stylesheets.
		 *
		 * @since 1.1.2
		 * @return void
		 */
		protected function register_shared_assets() {
			// Register FontAwesome.
			wp_register_style(
				'font-awesome',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/vendor/font-awesome/css/all.min.css',
				array(),
				'5.15.3'
			);

			// Register LightSlider CSS & JS.
			wp_register_style(
				'lightslider-style',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/vendor/lightslider/css/lightslider.min.css',
				array(),
				'1.1.6'
			);

			wp_register_script(
				'lightslider',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/vendor/lightslider/js/lightslider.min.js',
				array( 'jquery' ),
				'1.1.6',
				true
			);

			wp_register_style(
				'mysterythemes-toolkit-news-portal-blocks',
				MYSTERYTHEMES_TOOLKIT_URL . 'includes/gutenberg/blocks/themes/news-portal/assets/css/news-portal-blocks.css',
				array( 'font-awesome', 'lightslider-style' ),
				MYSTERYTHEMES_TOOLKIT_VERSION
			);

			wp_register_style(
				'mysterythemes-toolkit-news-portal-editor',
				MYSTERYTHEMES_TOOLKIT_URL . 'includes/gutenberg/blocks/themes/news-portal/assets/css/news-portal-editor.css',
				array( 'mysterythemes-toolkit-news-portal-blocks' ),
				MYSTERYTHEMES_TOOLKIT_VERSION
			);
		}

		/**
		 * Attach News Portal dynamic Customizer CSS to the active WP_Styles instance once.
		 *
		 * Checks the active WP_Styles registry so both the iframed editor canvas (which uses
		 * a separate WP_Styles instance during enqueue_block_assets) and non-iframed editors
		 * receive the dynamic CSS without duplication.
		 *
		 * @since 1.1.2
		 * @return void
		 */
		protected function attach_editor_dynamic_css() {
			if ( ! function_exists( 'wp_add_inline_style' ) ) {
				return;
			}

			if ( function_exists( 'wp_styles' ) ) {
				$styles = wp_styles();
				if ( $styles && method_exists( $styles, 'get_data' ) ) {
					$existing = $styles->get_data( 'mysterythemes-toolkit-news-portal-blocks', 'after' );
					if ( ! empty( $existing ) ) {
						return;
					}
				}
			}

			wp_add_inline_style( 'mysterythemes-toolkit-news-portal-blocks', $this->get_editor_dynamic_css() );
		}

		/**
		 * Enqueue block styles and dynamic colors inside the WP 6.3+ iframed editor canvas.
		 *
		 * @since 1.1.2
		 * @return void
		 */
		public function enqueue_editor_canvas_assets() {
			if ( ! is_admin() || ! self::is_theme_active() ) {
				return;
			}

			$this->register_shared_assets();

			wp_enqueue_style( 'mysterythemes-toolkit-news-portal-blocks' );
			wp_enqueue_style( 'mysterythemes-toolkit-news-portal-editor' );

			$this->attach_editor_dynamic_css();
		}

		/**
		 * Enqueue editor assets for News Portal blocks.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function enqueue_editor_assets() {
			if ( ! self::is_theme_active() ) {
				return;
			}

			$this->register_shared_assets();

			// Enqueue editor stylesheets for News Portal blocks.
			wp_enqueue_style( 'mysterythemes-toolkit-news-portal-blocks' );
			wp_enqueue_style( 'mysterythemes-toolkit-news-portal-editor' );

			// Inject News Portal theme dynamic Customizer colors into editor stylesheet.
			$this->attach_editor_dynamic_css();

			// Enqueue unified React block editor script.
			wp_enqueue_script(
				'mysterythemes-toolkit-news-portal-blocks-editor',
				MYSTERYTHEMES_TOOLKIT_URL . 'includes/gutenberg/blocks/themes/news-portal/assets/js/news-portal-blocks.js',
				array(
					'wp-blocks',
					'wp-i18n',
					'wp-element',
					'wp-editor',
					'wp-block-editor',
					'wp-components',
					'wp-server-side-render',
					'wp-api-fetch',
					'jquery',
					'jquery-ui-tabs',
					'lightslider',
				),
				MYSTERYTHEMES_TOOLKIT_VERSION,
				true
			);

			wp_localize_script(
				'mysterythemes-toolkit-news-portal-blocks-editor',
				'newsPortalBlockCategories',
				$this->get_categories_for_editor()
			);
		}

		/**
		 * Generate darker/lighter hover color fallback if theme function is not loaded in current scope.
		 *
		 * @since 1.2.0
		 * @param string $hex Hex color code.
		 * @param int $steps Steps to adjust brightness.
		 * @return string
		 */
		protected function calculate_hover_color( $hex, $steps = -50 ) {
			if ( function_exists( 'news_portal_hover_color' ) ) {
				return news_portal_hover_color( $hex, $steps );
			}

			$steps = max( -255, min( 255, (int) $steps ) );
			$hex   = str_replace( '#', '', (string) $hex );
			if ( 3 === strlen( $hex ) ) {
				$hex = str_repeat( substr( $hex, 0, 1 ), 2 ) . str_repeat( substr( $hex, 1, 1 ), 2 ) . str_repeat( substr( $hex, 2, 1 ), 2 );
			}
			if ( 6 !== strlen( $hex ) ) {
				return '#' . $hex;
			}
			$color_parts = str_split( $hex, 2 );
			$return      = '#';
			foreach ( $color_parts as $color ) {
				$dec     = hexdec( $color );
				$dec     = max( 0, min( 255, $dec + $steps ) );
				$return .= str_pad( dechex( $dec ), 2, '0', STR_PAD_LEFT );
			}
			return $return;
		}

		/**
		 * Generate editor-scoped dynamic styles reflecting active News Portal Customizer colors.
		 *
		 * @since 1.2.0
		 * @return string Dynamic CSS string for Gutenberg editor canvas.
		 */
		public function get_editor_dynamic_css() {
			$theme_color = function_exists( 'get_theme_mod' ) ? get_theme_mod( 'news_portal_theme_color', '#029FB2' ) : '#029FB2';
			$hover_color = $this->calculate_hover_color( $theme_color, -50 );

			$css = "
.editor-styles-wrapper .np-block-title,
.editor-styles-wrapper .widget-title,
.editor-styles-wrapper .np-post-title.large-size a:hover,
.editor-styles-wrapper .np-post-title.small-size a:hover,
.editor-styles-wrapper .np-post-meta span:hover,
.editor-styles-wrapper .np-post-meta span a:hover,
.editor-styles-wrapper .np-slide-content-wrap .post-title a:hover,
.editor-styles-wrapper .news_portal_featured_posts .np-single-post .np-post-content .np-post-title a:hover,
.editor-styles-wrapper .news_portal_featured_posts .np-single-post-wrap .np-post-content .np-post-title a:hover,
.editor-styles-wrapper .news_portal_featured_posts .np-single-post-wrap .np-post-content .np-post-meta span:hover,
.editor-styles-wrapper .news_portal_featured_posts .np-single-post-wrap .np-post-content .np-post-meta span a:hover,
.editor-styles-wrapper .news_portal_featured_slider .featured-posts .np-single-post .np-post-content .np-post-title a:hover,
.editor-styles-wrapper .news_portal_featured_slider .np-slide-content-wrap .post-title a:hover,
.editor-styles-wrapper .news_portal_carousel .np-single-post .np-post-title a:hover,
.editor-styles-wrapper .news_portal_block_posts .layout3 .np-primary-block-wrap .np-single-post .np-post-title a:hover,
.editor-styles-wrapper .news_portal_default_tabbed #comments ul .np-comment-desc-wrap a,
.editor-styles-wrapper .news_portal_timeline_classic .np-timeline-classic-wrapper.layout2 .np-timeline-rank {
	color: " . esc_attr( $theme_color ) . ";
}
.editor-styles-wrapper .news_portal_default_tabbed ul.widget-tabs li,
.editor-styles-wrapper .news_portal_social_media .social-link a,
.editor-styles-wrapper .news_portal_featured_slider .slider-posts .lSAction > a:hover,
.editor-styles-wrapper .news_portal_slider .lSAction > a:hover,
.editor-styles-wrapper .news_portal_carousel .carousel-controls:hover,
.editor-styles-wrapper .np-full-width-title-nav-wrap .carousel-nav-action .carousel-controls:hover,
.editor-styles-wrapper .news_portal_timeline_classic .np-timeline-classic-wrapper.layout1 .np-timeline-rank,
.editor-styles-wrapper .news_portal_timeline_classic .np-timeline-classic-wrapper.layout3 .np-timeline-rank {
	background: " . esc_attr( $theme_color ) . ";
}
.editor-styles-wrapper .news_portal_timeline_classic .np-timeline-classic-wrapper.layout3 .np-timeline-content {
	border-left-color: " . esc_attr( $theme_color ) . ";
}
.editor-styles-wrapper .news_portal_default_tabbed ul.widget-tabs li.ui-tabs-active,
.editor-styles-wrapper .news_portal_default_tabbed ul.widget-tabs li:hover {
	background: " . esc_attr( $hover_color ) . ";
}
";

			if ( function_exists( 'get_categories' ) ) {
				$categories = get_categories( array( 'hide_empty' => 0 ) );
				if ( ! empty( $categories ) && is_array( $categories ) ) {
					foreach ( $categories as $cat ) {
						if ( ! is_object( $cat ) || empty( $cat->slug ) ) {
							continue;
						}
						$cat_color = function_exists( 'get_theme_mod' ) ? get_theme_mod( 'news_portal_category_color_' . strtolower( $cat->slug ), '#00a9e0' ) : '#00a9e0';
						if ( ! empty( $cat_color ) ) {
							$cat_hover = $this->calculate_hover_color( $cat_color, -50 );
							$cat_id    = isset( $cat->term_id ) ? (int) $cat->term_id : 0;
							if ( $cat_id > 0 ) {
								$css .= "
.editor-styles-wrapper .category-button.np-cat-" . esc_attr( $cat_id ) . " a { background: " . esc_attr( $cat_color ) . "; }
.editor-styles-wrapper .category-button.np-cat-" . esc_attr( $cat_id ) . " a:hover { background: " . esc_attr( $cat_hover ) . "; }
.editor-styles-wrapper .np-block-title .np-cat-" . esc_attr( $cat_id ) . " { color: " . esc_attr( $cat_color ) . "; }
";
							}
						}
					}
				}
			}

			return $css;
		}

		/**
		 * Retrieve categories array for editor controls.
		 *
		 * @since 1.1.0
		 * @return array
		 */
		protected function get_categories_for_editor() {
			$categories = get_categories(
				array(
					'hide_empty' => false,
					'number'     => 100,
				)
			);

			$cat_list = array(
				array(
					'value' => 0,
					'label' => __( 'All Categories / Select Category', 'mysterythemes-toolkit' ),
				),
			);

			if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
				foreach ( $categories as $cat ) {
					$cat_list[] = array(
						'value' => $cat->term_id,
						'label' => $cat->name . ' (' . $cat->count . ')',
					);
				}
			}

			return $cat_list;
		}

		/**
		 * Enqueue frontend assets for News Portal blocks.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function enqueue_frontend_assets() {
			if ( ! self::is_theme_active() ) {
				return;
			}

			// Register FontAwesome.
			wp_register_style(
				'font-awesome',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/vendor/font-awesome/css/all.min.css',
				array(),
				'5.15.3'
			);

			// Register LightSlider CSS & JS.
			wp_register_style(
				'lightslider-style',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/vendor/lightslider/css/lightslider.min.css',
				array(),
				'1.1.6'
			);

			wp_register_script(
				'lightslider',
				MYSTERYTHEMES_TOOLKIT_URL . 'assets/vendor/lightslider/js/lightslider.min.js',
				array( 'jquery' ),
				'1.1.6',
				true
			);

			// Enqueue News Portal block styles.
			wp_enqueue_style(
				'mysterythemes-toolkit-news-portal-blocks',
				MYSTERYTHEMES_TOOLKIT_URL . 'includes/gutenberg/blocks/themes/news-portal/assets/css/news-portal-blocks.css',
				array( 'font-awesome', 'lightslider-style' ),
				MYSTERYTHEMES_TOOLKIT_VERSION
			);

			// Enqueue News Portal frontend scripts (tabs & sliders).
			wp_enqueue_script(
				'mysterythemes-toolkit-news-portal-frontend',
				MYSTERYTHEMES_TOOLKIT_URL . 'includes/gutenberg/blocks/themes/news-portal/assets/js/news-portal-frontend.js',
				array( 'jquery', 'jquery-ui-tabs', 'lightslider' ),
				MYSTERYTHEMES_TOOLKIT_VERSION,
				true
			);
		}

		/**
		 * Render block-posts layout dispatcher matching classic widget layouts.
		 *
		 * @since 1.1.0
		 * @param string $layout Layout slug (layout1, layout2, layout3, layout4).
		 * @param int    $cat_id Category ID (0 for all categories).
		 * @return void
		 */
		public static function render_block_posts_layout( $layout, $cat_id ) {
			$cat_id = absint( $cat_id );

			switch ( $layout ) {
				case 'layout2':
					if ( ! empty( $cat_id ) && function_exists( 'news_portal_block_second_layout_section' ) ) {
						news_portal_block_second_layout_section( $cat_id );
					} else {
						self::render_layout2_fallback( $cat_id );
					}
					break;

				case 'layout3':
					if ( ! empty( $cat_id ) && function_exists( 'news_portal_block_box_layout_section' ) ) {
						news_portal_block_box_layout_section( $cat_id );
					} else {
						self::render_layout3_fallback( $cat_id );
					}
					break;

				case 'layout4':
					if ( ! empty( $cat_id ) && function_exists( 'news_portal_block_alternate_grid_section' ) ) {
						news_portal_block_alternate_grid_section( $cat_id );
					} else {
						self::render_layout4_fallback( $cat_id );
					}
					break;

				default:
					if ( ! empty( $cat_id ) && function_exists( 'news_portal_block_default_layout_section' ) ) {
						news_portal_block_default_layout_section( $cat_id );
					} else {
						self::render_layout1_fallback( $cat_id );
					}
					break;
			}
		}

		/**
		 * Layout 1 (Default): 1 Large post left (48%) + 5 Small posts right (49%).
		 *
		 * @since 1.1.0
		 * @param int $cat_id Category ID.
		 * @return void
		 */
		public static function render_layout1_fallback( $cat_id ) {
			$post_count = apply_filters( 'news_portal_block_default_posts_count', 6 );
			$args       = array(
				'posts_per_page'      => absint( $post_count ),
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
			);
			if ( ! empty( $cat_id ) ) {
				$args['cat'] = $cat_id;
			}

			$query = new WP_Query( $args );
			$total = $query->post_count;

			if ( $query->have_posts() ) {
				$count = 1;
				while ( $query->have_posts() ) {
					$query->the_post();
					if ( 1 === $count ) {
						echo '<div class="np-primary-block-wrap">';
						$title_size = 'large-size';
					} elseif ( 2 === $count ) {
						echo '<div class="np-secondary-block-wrap">';
						$title_size = 'small-size';
					} else {
						$title_size = 'small-size';
					}
					?>
					<div class="np-single-post np-clearfix">
						<div class="np-post-thumb">
							<a href="<?php the_permalink(); ?>">
								<?php
								if ( 1 === $count ) {
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'news-portal-slider-medium' );
									}
								} else {
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'news-portal-block-thumb' );
									}
								}
								?>
							</a>
						</div><!-- .np-post-thumb -->
						<div class="np-post-content">
							<h3 class="np-post-title <?php echo esc_attr( $title_size ); ?>"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
							<?php if ( 1 === $count ) : ?>
								<div class="np-post-excerpt"><?php the_excerpt(); ?></div>
							<?php endif; ?>
						</div><!-- .np-post-content -->
					</div><!-- .np-single-post -->
					<?php
					if ( 1 === $count ) {
						echo '</div><!-- .np-primary-block-wrap -->';
					} elseif ( $count === $total ) {
						echo '</div><!-- .np-secondary-block-wrap -->';
					}
					$count++;
				}
			}
			wp_reset_postdata();
		}

		/**
		 * Layout 2 (Two Big Posts): 2 Big posts top (47% each) + 4 Small posts bottom (47% each in 2 cols).
		 *
		 * @since 1.1.0
		 * @param int $cat_id Category ID.
		 * @return void
		 */
		public static function render_layout2_fallback( $cat_id ) {
			$post_count = apply_filters( 'news_portal_block_second_layout_posts_count', 6 );
			$args       = array(
				'posts_per_page'      => absint( $post_count ),
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
			);
			if ( ! empty( $cat_id ) ) {
				$args['cat'] = $cat_id;
			}

			$query = new WP_Query( $args );
			$total = $query->post_count;

			if ( $query->have_posts() ) {
				$count = 1;
				while ( $query->have_posts() ) {
					$query->the_post();
					if ( 1 === $count ) {
						echo '<div class="np-primary-block-wrap">';
					} elseif ( 3 === $count ) {
						echo '<div class="np-secondary-block-wrap">';
					}
					$title_size = ( $count <= 2 ) ? 'large-size' : 'small-size';
					?>
					<div class="np-single-post np-clearfix">
						<div class="np-post-thumb">
							<a href="<?php the_permalink(); ?>">
								<?php
								if ( $count <= 2 ) {
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'news-portal-slider-medium' );
									}
								} else {
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'news-portal-block-thumb' );
									}
								}
								?>
							</a>
						</div><!-- .np-post-thumb -->
						<div class="np-post-content">
							<h3 class="np-post-title <?php echo esc_attr( $title_size ); ?>"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
							<?php if ( $count <= 2 ) : ?>
								<div class="np-post-excerpt"><?php the_excerpt(); ?></div>
							<?php endif; ?>
						</div><!-- .np-post-content -->
					</div><!-- .np-single-post -->
					<?php
					if ( 2 === $count ) {
						echo '</div><!-- .np-primary-block-wrap -->';
					} elseif ( $count === $total ) {
						echo '</div><!-- .np-secondary-block-wrap -->';
					}
					$count++;
				}
			}
			wp_reset_postdata();
		}

		/**
		 * Layout 3 (Grid Box): 1 Hero post top with dark overlay text + 3 small cards bottom (31.33% each).
		 *
		 * @since 1.1.0
		 * @param int $cat_id Category ID.
		 * @return void
		 */
		public static function render_layout3_fallback( $cat_id ) {
			$post_count = apply_filters( 'news_portal_block_box_posts_count', 4 );
			$args       = array(
				'posts_per_page'      => absint( $post_count ),
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
			);
			if ( ! empty( $cat_id ) ) {
				$args['cat'] = $cat_id;
			}

			$query = new WP_Query( $args );
			$total = $query->post_count;

			if ( $query->have_posts() ) {
				$count = 1;
				while ( $query->have_posts() ) {
					$query->the_post();
					if ( 1 === $count ) {
						echo '<div class="np-primary-block-wrap">';
						$title_size = 'large-size';
					} elseif ( 2 === $count ) {
						echo '<div class="np-secondary-block-wrap np-clearfix">';
						$title_size = 'small-size';
					} else {
						$title_size = 'small-size';
					}
					?>
					<div class="np-single-post">
						<div class="np-post-thumb">
							<a href="<?php the_permalink(); ?>">
								<?php
								if ( 1 === $count ) {
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'full' );
									}
								} else {
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'news-portal-block-medium' );
									}
								}
								?>
							</a>
						</div><!-- .np-post-thumb -->
						<div class="np-post-content">
							<h3 class="np-post-title <?php echo esc_attr( $title_size ); ?>"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
						</div><!-- .np-post-content -->
					</div><!-- .np-single-post -->
					<?php
					if ( 1 === $count ) {
						echo '</div><!-- .np-primary-block-wrap -->';
					} elseif ( $count === $total ) {
						echo '</div><!-- .np-secondary-block-wrap -->';
					}
					$count++;
				}
			}
			wp_reset_postdata();
		}

		/**
		 * Layout 4 (Alternate Grid): 3 Columns alternating (Col 1: img/txt, Col 2: txt/img, Col 3: img/txt).
		 *
		 * @since 1.1.0
		 * @param int $cat_id Category ID.
		 * @return void
		 */
		public static function render_layout4_fallback( $cat_id ) {
			$post_count = apply_filters( 'news_portal_block_alternate_grid_posts_count', 3 );
			$args       = array(
				'posts_per_page'      => absint( $post_count ),
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
			);
			if ( ! empty( $cat_id ) ) {
				$args['cat'] = $cat_id;
			}

			$query = new WP_Query( $args );

			if ( $query->have_posts() ) {
				while ( $query->have_posts() ) {
					$query->the_post();
					?>
					<div class="np-alt-grid-post np-single-post np-clearfix">
						<div class="np-post-thumb">
							<a href="<?php the_permalink(); ?>">
								<?php
								if ( has_post_thumbnail() ) {
									the_post_thumbnail( 'news-portal-alternate-grid' );
								}
								?>
							</a>
						</div><!-- .np-post-thumb -->
						<div class="np-post-content">
							<h3 class="np-post-title small-size"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
							<div class="np-post-excerpt"><?php the_excerpt(); ?></div>
						</div><!-- .np-post-content -->
					</div><!-- .np-single-post -->
					<?php
				}
			}
			wp_reset_postdata();
		}

		/**
		 * Modify SQL clauses to order Timeline posts by latest approved comment activity.
		 *
		 * Mirrors News_Portal_Timeline_Classic::filter_latest_commented_clauses().
		 *
		 * @since 1.1.2
		 * @param array    $clauses Associative array of SQL clauses for the query.
		 * @param WP_Query $query   The WP_Query instance.
		 * @return array
		 */
		public static function filter_timeline_latest_commented_clauses( $clauses, $query ) {
			if ( ! $query->get( 'news_portal_timeline_latest_commented' ) ) {
				return $clauses;
			}

			global $wpdb;

			$clauses['join'] .= " INNER JOIN {$wpdb->comments} AS np_tc_comments ON ( {$wpdb->posts}.ID = np_tc_comments.comment_post_ID AND np_tc_comments.comment_approved = '1' )";

			if ( empty( $clauses['groupby'] ) ) {
				$clauses['groupby'] = "{$wpdb->posts}.ID";
			}

			$clauses['orderby'] = "MAX( np_tc_comments.comment_date_gmt ) DESC, {$wpdb->posts}.post_date_gmt DESC";

			return $clauses;
		}

		/**
		 * Resolve whether Timeline thumbnails should be displayed for block attributes.
		 *
		 * Defaults to true when the attribute is omitted.
		 *
		 * @since 1.1.2
		 * @param array $attributes Block attributes.
		 * @return bool
		 */
		protected static function is_timeline_thumbnail_enabled( $attributes ) {
			if ( ! is_array( $attributes ) || ! array_key_exists( 'showThumbnail', $attributes ) ) {
				return true;
			}

			$value = $attributes['showThumbnail'];
			if ( false === $value || 0 === $value || '0' === $value || '' === $value || 'false' === $value || 'hide' === $value ) {
				return false;
			}

			return true;
		}

		/**
		 * Resolve News Portal image size for the selected Timeline layout.
		 *
		 * @since 1.1.2
		 * @param string $layout Selected Timeline layout slug.
		 * @return string
		 */
		protected static function get_timeline_thumbnail_size( $layout ) {
			if ( 'layout3' === $layout ) {
				return 'news-portal-block-medium';
			}

			return 'news-portal-block-thumb';
		}

		/**
		 * Build WP_Query arguments for the Timeline block post source.
		 *
		 * @since 1.1.2
		 * @param string $post_source    Selected post source slug.
		 * @param int    $posts_count    Number of posts to query.
		 * @param bool   $show_thumbnail Whether thumbnails are enabled.
		 * @param array  $attributes     Block attributes.
		 * @return array
		 */
		public static function get_timeline_query_args( $post_source, $posts_count, $show_thumbnail, $attributes = array() ) {
			$query_args = array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'posts_per_page'         => $posts_count,
				'ignore_sticky_posts'    => true,
				'has_password'           => false,
				'no_found_rows'          => true,
				'update_post_meta_cache' => (bool) $show_thumbnail,
			);

			switch ( $post_source ) {
				case 'random':
					$query_args['orderby'] = 'rand';
					break;

				case 'latest_commented':
					$query_args['news_portal_timeline_latest_commented'] = true;
					break;

				case 'recent':
				default:
					$query_args['orderby'] = 'date';
					$query_args['order']   = 'DESC';
					break;
			}

			/**
			 * Filters the query arguments for the News Portal Timeline block.
			 *
			 * Uses the same filter hook as News_Portal_Timeline_Classic for compatibility.
			 *
			 * @since 1.1.2
			 *
			 * @param array  $query_args  Query arguments passed to WP_Query.
			 * @param string $post_source Selected post source key.
			 * @param array  $attributes  Block attributes.
			 */
			return apply_filters( 'news_portal_timeline_classic_query_args', $query_args, $post_source, $attributes );
		}

		/**
		 * Execute the Timeline WP_Query with scoped SQL clauses when needed.
		 *
		 * @since 1.1.2
		 * @param string $post_source    Selected post source slug.
		 * @param int    $posts_count    Number of posts to query.
		 * @param bool   $show_thumbnail Whether thumbnails are enabled.
		 * @param array  $attributes     Block attributes.
		 * @return WP_Query
		 */
		protected static function run_timeline_query( $post_source, $posts_count, $show_thumbnail, $attributes = array() ) {
			$query_args = self::get_timeline_query_args( $post_source, $posts_count, $show_thumbnail, $attributes );

			if ( ! empty( $query_args['news_portal_timeline_latest_commented'] ) ) {
				add_filter( 'posts_clauses', array( __CLASS__, 'filter_timeline_latest_commented_clauses' ), 10, 2 );
				try {
					$timeline_query = new WP_Query( $query_args );
				} finally {
					remove_filter( 'posts_clauses', array( __CLASS__, 'filter_timeline_latest_commented_clauses' ), 10 );
				}
			} else {
				$timeline_query = new WP_Query( $query_args );
			}

			if ( $show_thumbnail && function_exists( 'update_post_thumbnail_cache' ) && $timeline_query->have_posts() ) {
				update_post_thumbnail_cache( $timeline_query );
			}

			return $timeline_query;
		}

		/**
		 * Render News Portal Timeline Gutenberg block matching News_Portal_Timeline_Classic output.
		 *
		 * @since 1.1.2
		 * @param array $attributes Block attributes.
		 * @return string Rendered HTML markup.
		 */
		public static function render_timeline_block( $attributes ) {
			$attributes = is_array( $attributes ) ? $attributes : array();

			$allowed_sources = array( 'recent', 'random', 'latest_commented' );
			$allowed_layouts = array( 'layout1', 'layout2', 'layout3' );

			$timeline_title = isset( $attributes['timelineTitle'] ) ? sanitize_text_field( $attributes['timelineTitle'] ) : '';

			$raw_source  = isset( $attributes['postSource'] ) ? sanitize_key( $attributes['postSource'] ) : 'recent';
			$post_source = in_array( $raw_source, $allowed_sources, true ) ? $raw_source : 'recent';

			$raw_layout      = isset( $attributes['layout'] ) ? sanitize_key( $attributes['layout'] ) : 'layout1';
			$timeline_layout = in_array( $raw_layout, $allowed_layouts, true ) ? $raw_layout : 'layout1';

			$show_thumbnail = self::is_timeline_thumbnail_enabled( $attributes );

			$posts_count = isset( $attributes['postsCount'] ) ? absint( $attributes['postsCount'] ) : 5;
			if ( $posts_count < 1 ) {
				$posts_count = 5;
			}

			$wrapper_classes = array( 'np-block', 'news_portal_timeline_classic', 'np-clearfix' );
			if ( ! empty( $attributes['className'] ) && is_string( $attributes['className'] ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				$custom_classes = preg_split( '/\s+/', trim( $attributes['className'] ) );
				if ( is_array( $custom_classes ) ) {
					foreach ( $custom_classes as $custom_class ) {
						$sanitized_class = sanitize_html_class( $custom_class );
						if ( ! empty( $sanitized_class ) ) {
							$wrapper_classes[] = $sanitized_class;
						}
					}
				}
			}

			$thumb_size     = self::get_timeline_thumbnail_size( $timeline_layout );
			$timeline_query = self::run_timeline_query( $post_source, $posts_count, $show_thumbnail, $attributes );

			ob_start();
			?>
			<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>">
				<div class="np-timeline-classic-wrapper <?php echo esc_attr( $timeline_layout ); ?>">
					<?php if ( ! empty( $timeline_title ) ) : ?>
						<h4 class="widget-title"><?php echo esc_html( $timeline_title ); ?></h4>
					<?php endif; ?>

					<?php if ( $timeline_query->have_posts() ) : ?>
						<?php $rank = 1; ?>
						<ol class="np-timeline-list">
							<?php
							while ( $timeline_query->have_posts() ) :
								$timeline_query->the_post();
								$has_thumb = ( $show_thumbnail && has_post_thumbnail() );
								?>
								<li class="np-timeline-item">
									<span class="np-timeline-rank" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $rank ) ); ?></span>
									<div class="np-timeline-content<?php echo $has_thumb ? ' has-thumb' : ''; ?>">
										<?php if ( $has_thumb ) : ?>
											<div class="np-timeline-thumb">
												<a href="<?php echo esc_url( get_permalink() ); ?>">
													<?php
													the_post_thumbnail(
														$thumb_size,
														array(
															'loading' => 'lazy',
														)
													);
													?>
												</a>
											</div><!-- .np-timeline-thumb -->
										<?php endif; ?>
										<div class="np-timeline-body">
											<?php
											if ( function_exists( 'news_portal_post_categories_list' ) ) {
												news_portal_post_categories_list();
											}
											?>
											<h3 class="np-post-title small-size">
												<a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( get_the_title() ); ?></a>
											</h3>
											<div class="np-post-meta">
												<span class="posted-on">
													<a href="<?php echo esc_url( get_permalink() ); ?>" rel="bookmark">
														<time class="entry-date published" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
															<?php echo esc_html( get_the_date() ); ?>
														</time>
													</a>
												</span>
											</div><!-- .np-post-meta -->
										</div><!-- .np-timeline-body -->
									</div><!-- .np-timeline-content -->
								</li><!-- .np-timeline-item -->
								<?php
								$rank++;
							endwhile;
							?>
						</ol>
					<?php else : ?>
						<?php
						$empty_message = ( 'latest_commented' === $post_source )
							? __( 'No commented posts found.', 'mysterythemes-toolkit' )
							: __( 'No posts found.', 'mysterythemes-toolkit' );
						?>
						<p class="np-timeline-empty"><?php echo esc_html( $empty_message ); ?></p>
					<?php endif; ?>
					<?php wp_reset_postdata(); ?>
				</div><!-- .np-timeline-classic-wrapper -->
			</div>
			<?php
			return ob_get_clean();
		}

		/**
		 * Register legacy render functions for backward compatibility.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function register_legacy_render_functions() {
			// 1. Ads Banner
			if ( ! function_exists( 'news_portal_render_ads_banner_block' ) ) {
				function news_portal_render_ads_banner_block( $attributes ) {
					$banner_title  = isset( $attributes['bannerTitle'] ) ? sanitize_text_field( $attributes['bannerTitle'] ) : '';
					$banner_image  = isset( $attributes['bannerImage'] ) ? esc_url_raw( $attributes['bannerImage'] ) : '';
					$banner_url    = isset( $attributes['bannerUrl'] ) ? esc_url_raw( $attributes['bannerUrl'] ) : '';
					$banner_target = ! empty( $attributes['bannerTarget'] ) ? '_blank' : '_self';
					$banner_rel    = ! empty( $attributes['bannerRel'] ) ? 'nofollow' : '';

					if ( empty( $banner_image ) ) {
						return '';
					}

					ob_start();
					?>
					<div class="np-block news_portal_ads_banner">
						<div class="np-ads-wrapper">
							<?php if ( ! empty( $banner_title ) ) : ?>
								<h4 class="widget-title"><?php echo esc_html( $banner_title ); ?></h4>
							<?php endif; ?>

							<?php if ( ! empty( $banner_url ) ) : ?>
								<a href="<?php echo esc_url( $banner_url ); ?>" target="<?php echo esc_attr( $banner_target ); ?>" rel="<?php echo esc_attr( $banner_rel ); ?>">
									<img src="<?php echo esc_url( $banner_image ); ?>" alt="<?php echo esc_attr( $banner_title ); ?>" />
								</a>
							<?php else : ?>
								<img src="<?php echo esc_url( $banner_image ); ?>" alt="<?php echo esc_attr( $banner_title ); ?>" />
							<?php endif; ?>
						</div><!-- .np-ads-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 2. Recent Posts
			if ( ! function_exists( 'news_portal_render_recent_posts_block' ) ) {
				function news_portal_render_recent_posts_block( $attributes ) {
					$widget_title = isset( $attributes['widgetTitle'] ) ? sanitize_text_field( $attributes['widgetTitle'] ) : '';
					$posts_count  = isset( $attributes['postsCount'] ) ? absint( $attributes['postsCount'] ) : 5;

					$posts_args = array(
						'posts_per_page'      => $posts_count,
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);

					$post_query = new WP_Query( $posts_args );

					ob_start();
					?>
					<div class="np-block news_portal_recent_posts">
						<div class="np-recent-posts-wrapper">
							<?php if ( ! empty( $widget_title ) ) : ?>
								<h4 class="widget-title"><?php echo esc_html( $widget_title ); ?></h4>
							<?php endif; ?>

							<?php if ( $post_query->have_posts() ) : ?>
								<ul>
									<?php
									while ( $post_query->have_posts() ) :
										$post_query->the_post();
										?>
										<li>
											<div class="np-single-post np-clearfix">
												<div class="np-post-thumb">
													<a href="<?php the_permalink(); ?>">
														<?php
														if ( has_post_thumbnail() ) {
															the_post_thumbnail( 'news-portal-block-thumb' );
														}
														?>
													</a>
												</div><!-- .np-post-thumb -->
												<div class="np-post-content">
													<h3 class="np-post-title small-size"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
													<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
												</div><!-- .np-post-content -->
											</div><!-- .np-single-post -->
										</li>
									<?php endwhile; ?>
								</ul>
							<?php endif; ?>
							<?php wp_reset_postdata(); ?>
						</div><!-- .np-recent-posts-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 3. Social Media
			if ( ! function_exists( 'news_portal_render_social_media_block' ) ) {
				function news_portal_render_social_media_block( $attributes ) {
					$widget_title            = isset( $attributes['widgetTitle'] ) ? sanitize_text_field( $attributes['widgetTitle'] ) : '';
					$get_social_media_icons  = function_exists( 'news_portal_get_customizer_option_value' ) ? news_portal_get_customizer_option_value( 'social_media_icons' ) : get_theme_mod( 'social_media_icons', '' );
					$get_decode_social_media = json_decode( $get_social_media_icons );

					if ( empty( $get_decode_social_media ) ) {
						$get_decode_social_media = array(
							(object) array( 'social_icon_class' => 'fab fa-facebook-f', 'social_icon_url' => '#' ),
							(object) array( 'social_icon_class' => 'fab fa-twitter', 'social_icon_url' => '#' ),
							(object) array( 'social_icon_class' => 'fab fa-youtube', 'social_icon_url' => '#' ),
							(object) array( 'social_icon_class' => 'fab fa-instagram', 'social_icon_url' => '#' ),
						);
					}

					ob_start();
					?>
					<div class="np-block news_portal_social_media">
						<div class="np-aside-social-wrapper">
							<?php if ( ! empty( $widget_title ) ) : ?>
								<h4 class="widget-title"><?php echo esc_html( $widget_title ); ?></h4>
							<?php endif; ?>
							<div class="mt-social-icons-wrapper">
								<?php
								if ( ! empty( $get_decode_social_media ) ) {
									foreach ( $get_decode_social_media as $single_icon ) {
										$icon_class = isset( $single_icon->social_icon_class ) ? $single_icon->social_icon_class : '';
										$icon_url   = isset( $single_icon->social_icon_url ) ? $single_icon->social_icon_url : '';
										if ( ! empty( $icon_url ) ) {
											echo '<span class="social-link"><a href="' . esc_url( $icon_url ) . '" target="_blank"><i class="' . esc_attr( $icon_class ) . '"></i></a></span>';
										}
									}
								}
								?>
							</div><!-- .mt-social-icons-wrapper -->
						</div><!-- .np-aside-social-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 4. Block Posts
			if ( ! function_exists( 'news_portal_render_block_posts_block' ) ) {
				function news_portal_render_block_posts_block( $attributes ) {
					$block_title  = isset( $attributes['blockTitle'] ) ? sanitize_text_field( $attributes['blockTitle'] ) : '';
					$block_cat_id = isset( $attributes['categoryId'] ) ? absint( $attributes['categoryId'] ) : 0;
					$block_layout = isset( $attributes['layout'] ) ? sanitize_key( $attributes['layout'] ) : 'layout1';

					$widget_title_args = array(
						'title'  => $block_title,
						'cat_id' => $block_cat_id,
					);

					ob_start();
					?>
					<div class="np-block news_portal_block_posts np-clearfix">
						<div class="np-block-wrapper block-posts np-clearfix <?php echo esc_attr( $block_layout ); ?>">
							<?php
							if ( ! empty( $block_title ) ) {
								do_action( 'news_portal_widget_title', $widget_title_args );
							}
							?>
							<div class="np-block-posts-wrapper">
								<?php
								MysteryThemes_Toolkit_News_Portal_Blocks::render_block_posts_layout( $block_layout, $block_cat_id );
								?>
							</div><!-- .np-block-posts-wrapper -->
						</div><!-- .np-block-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 5. Featured Posts
			if ( ! function_exists( 'news_portal_render_featured_posts_block' ) ) {
				function news_portal_render_featured_posts_block( $attributes ) {
					$block_title  = isset( $attributes['blockTitle'] ) ? sanitize_text_field( $attributes['blockTitle'] ) : '';
					$category_ids = isset( $attributes['categoryIds'] ) && is_array( $attributes['categoryIds'] ) ? array_map( 'absint', $attributes['categoryIds'] ) : array();

					$cat_string = implode( ',', array_filter( $category_ids ) );
					$post_count = apply_filters( 'news_portal_featured_posts_count', 4 );

					$posts_args = array(
						'post_type'           => 'post',
						'posts_per_page'      => absint( $post_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);

					if ( ! empty( $cat_string ) ) {
						$posts_args['cat'] = $cat_string;
					}

					$posts_query = new WP_Query( $posts_args );

					$first_cat         = ! empty( $category_ids[0] ) ? $category_ids[0] : 0;
					$widget_title_args = array(
						'title'  => $block_title,
						'cat_id' => $first_cat,
					);

					ob_start();
					?>
					<div class="np-block news_portal_featured_posts np-clearfix">
						<div class="np-block-wrapper featured-posts np-clearfix">
							<?php
							if ( ! empty( $block_title ) ) {
								do_action( 'news_portal_widget_title', $widget_title_args );
							}
							?>

							<div class="np-featured-posts-wrapper">
								<?php
								if ( $posts_query->have_posts() ) {
									while ( $posts_query->have_posts() ) {
										$posts_query->the_post();
										?>
										<div class="np-single-post-wrap np-clearfix">
											<div class="np-single-post">
												<div class="np-post-thumb">
													<a href="<?php the_permalink(); ?>">
														<?php
														if ( has_post_thumbnail() ) {
															the_post_thumbnail( 'news-portal-block-thumb' );
														}
														?>
													</a>
												</div><!-- .np-post-thumb -->
												<div class="np-post-content">
													<h3 class="np-post-title small-size"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
													<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
												</div><!-- .np-post-content -->
											</div><!-- .np-single-post -->
										</div><!-- .np-single-post-wrap -->
										<?php
									}
								}
								wp_reset_postdata();
								?>
							</div><!-- .np-featured-posts-wrapper -->
						</div><!-- .np-block-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 6. Default Tabbed
			if ( ! function_exists( 'news_portal_render_tabbed_posts_block' ) ) {
				function news_portal_render_tabbed_posts_block( $attributes ) {
					$latest_title   = isset( $attributes['latestTabTitle'] ) ? sanitize_text_field( $attributes['latestTabTitle'] ) : __( 'Latest', 'mysterythemes-toolkit' );
					$comments_title = isset( $attributes['commentsTabTitle'] ) ? sanitize_text_field( $attributes['commentsTabTitle'] ) : __( 'Comments', 'mysterythemes-toolkit' );

					static $instance_count = 0;
					$instance_count++;
					$unique_id = 'np-tabbed-block-' . $instance_count . '-' . wp_rand( 100, 999 );

					ob_start();
					?>
					<div class="np-block news_portal_default_tabbed">
						<div class="np-default-tabbed-wrapper np-clearfix" id="<?php echo esc_attr( $unique_id ); ?>">

							<ul class="widget-tabs np-clearfix" id="np-widget-tab">
								<li><a href="#<?php echo esc_attr( $unique_id ); ?>-latest"><?php echo esc_html( $latest_title ); ?></a></li>
								<li><a href="#<?php echo esc_attr( $unique_id ); ?>-comments"><?php echo esc_html( $comments_title ); ?></a></li>
							</ul><!-- .widget-tabs -->

							<div id="<?php echo esc_attr( $unique_id ); ?>-latest" class="np-tabbed-section np-clearfix">
								<?php
								$post_count   = apply_filters( 'news_portal_latest_tabbed_posts_count', 5 );
								$latest_args  = array(
									'post_type'           => 'post',
									'posts_per_page'      => absint( $post_count ),
									'post_status'         => 'publish',
									'ignore_sticky_posts' => true,
								);
								$latest_query = new WP_Query( $latest_args );

								if ( $latest_query->have_posts() ) {
									while ( $latest_query->have_posts() ) {
										$latest_query->the_post();
										?>
										<div class="np-single-post np-clearfix">
											<div class="np-post-thumb">
												<a href="<?php the_permalink(); ?>">
													<?php
													if ( has_post_thumbnail() ) {
														the_post_thumbnail( 'news-portal-block-thumb' );
													}
													?>
												</a>
											</div><!-- .np-post-thumb -->
											<div class="np-post-content">
												<h3 class="np-post-title small-size"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
												<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
											</div><!-- .np-post-content -->
										</div><!-- .np-single-post -->
										<?php
									}
								}
								wp_reset_postdata();
								?>
							</div><!-- #latest -->

							<div id="<?php echo esc_attr( $unique_id ); ?>-comments" class="np-tabbed-section np-clearfix">
								<ul>
									<?php
									$comments_count = apply_filters( 'news_portal_comment_tabbed_posts_count', 5 );
									$comments_args  = array(
										'number'      => absint( $comments_count ),
										'status'      => 'approve',
										'post_status' => 'publish',
									);
									$comments_query = new WP_Comment_Query();
									$comments       = $comments_query->query( $comments_args );

									if ( ! empty( $comments ) ) {
										foreach ( $comments as $comment ) {
											$comment_post_title = get_the_title( $comment->comment_post_ID );
											?>
											<li class="np-single-comment np-clearfix">
												<div class="np-comment-avatar">
													<?php echo get_avatar( $comment, 55 ); ?>
												</div>
												<div class="np-comment-desc-wrap">
													<strong><?php echo esc_html( $comment->comment_author ); ?></strong>
													<?php esc_html_e( '&nbsp;commented on', 'mysterythemes-toolkit' ); ?>
													<a href="<?php echo esc_url( get_permalink( $comment->comment_post_ID ) ); ?>" rel="external nofollow" title="<?php echo esc_attr( $comment_post_title ); ?>"> <?php echo esc_html( $comment_post_title ); ?></a>: <?php echo esc_html( wp_html_excerpt( $comment->comment_content, 50 ) ); ?>
												</div><!-- .np-comment-desc-wrap -->
											</li>
											<?php
										}
									}
									?>
								</ul>
							</div><!-- #comments -->

						</div><!-- .np-default-tabbed-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 7. Carousel
			if ( ! function_exists( 'news_portal_render_carousel_block' ) ) {
				function news_portal_render_carousel_block( $attributes ) {
					$block_title  = isset( $attributes['blockTitle'] ) ? sanitize_text_field( $attributes['blockTitle'] ) : '';
					$category_ids = isset( $attributes['categoryIds'] ) && is_array( $attributes['categoryIds'] ) ? array_map( 'absint', $attributes['categoryIds'] ) : array();

					$cat_string = implode( ',', array_filter( $category_ids ) );
					$post_count = apply_filters( 'news_portal_carousel_posts_count', 8 );

					$posts_args = array(
						'post_type'           => 'post',
						'posts_per_page'      => absint( $post_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);

					if ( ! empty( $cat_string ) ) {
						$posts_args['cat'] = $cat_string;
					}

					static $instance_count = 0;
					$instance_count++;
					$unique_id = 'np-carousel-block-' . $instance_count . '-' . wp_rand( 100, 999 );

					$first_cat         = ! empty( $category_ids[0] ) ? $category_ids[0] : 0;
					$widget_title_args = array(
						'title'  => $block_title,
						'cat_id' => $first_cat,
					);

					ob_start();
					?>
					<div class="np-block news_portal_carousel np-clearfix" id="<?php echo esc_attr( $unique_id ); ?>">
						<div class="np-block-wrapper carousel-posts np-clearfix">
							<div class="np-block-title-nav-wrap np-clearfix">
								<?php
								if ( ! empty( $block_title ) ) {
									do_action( 'news_portal_widget_title', $widget_title_args );
								}
								?>
								<div class="carousel-nav-action">
									<div class="carousel-controls np-navPrev"><i class="fa fa-angle-left"></i></div>
									<div class="carousel-controls np-navNext"><i class="fa fa-angle-right"></i></div>
								</div><!-- .carousel-nav-action -->
							</div><!-- .np-block-title-nav-wrap -->

							<div class="np-carousel-posts-wrapper">
								<?php news_portal_carousel_default_layout_section( $posts_args ); ?>
							</div><!-- .np-carousel-posts-wrapper -->
						</div><!-- .np-block-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 8. Featured Slider
			if ( ! function_exists( 'news_portal_render_featured_slider_block' ) ) {
				function news_portal_render_featured_slider_block( $attributes ) {
					$slider_cats   = isset( $attributes['sliderCategoryIds'] ) && is_array( $attributes['sliderCategoryIds'] ) ? array_map( 'absint', $attributes['sliderCategoryIds'] ) : array();
					$featured_cats = isset( $attributes['featuredCategoryIds'] ) && is_array( $attributes['featuredCategoryIds'] ) ? array_map( 'absint', $attributes['featuredCategoryIds'] ) : array();

					$slider_cat_string   = implode( ',', array_filter( $slider_cats ) );
					$featured_cat_string = implode( ',', array_filter( $featured_cats ) );

					$slider_posts_count = apply_filters( 'news_portal_slider_posts_count', 4 );
					$slider_args        = array(
						'post_type'           => 'post',
						'posts_per_page'      => absint( $slider_posts_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);
					if ( ! empty( $slider_cat_string ) ) {
						$slider_args['cat'] = $slider_cat_string;
					}
					$slider_query = new WP_Query( $slider_args );

					$featured_posts_count = apply_filters( 'news_portal_slider_featured_posts_count', 4 );
					$featured_args        = array(
						'post_type'           => 'post',
						'posts_per_page'      => absint( $featured_posts_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);
					if ( ! empty( $featured_cat_string ) ) {
						$featured_args['cat'] = $featured_cat_string;
					}
					$featured_query = new WP_Query( $featured_args );

					static $instance_count = 0;
					$instance_count++;
					$unique_id = 'np-slider-block-' . $instance_count . '-' . wp_rand( 100, 999 );

					ob_start();
					?>
					<div class="np-block news_portal_featured_slider np-clearfix" id="<?php echo esc_attr( $unique_id ); ?>">
						<div class="np-block-wrapper np-clearfix">

							<div class="slider-posts">
								<?php if ( $slider_query->have_posts() ) : ?>
									<ul id="npSlider" class="cS-hidden np-main-slider">
										<?php
										while ( $slider_query->have_posts() ) :
											$slider_query->the_post();
											if ( has_post_thumbnail() ) :
												?>
												<li>
													<div class="np-single-slide-wrap">
														<div class="np-slide-thumb">
															<a href="<?php the_permalink(); ?>">
																<?php the_post_thumbnail( 'news-portal-slider-medium' ); ?>
															</a>
														</div><!-- .np-slide-thumb -->
														<div class="np-slide-content-wrap">
															<?php news_portal_post_categories_list(); ?>
															<h3 class="post-title large-size"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
															<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
														</div><!-- .np-slide-content-wrap -->
													</div><!-- .np-single-slide-wrap -->
												</li>
												<?php
											endif;
										endwhile;
										?>
									</ul>
								<?php endif; ?>
								<?php wp_reset_postdata(); ?>
							</div><!-- .slider-posts -->

							<div class="featured-posts">
								<div class="featured-posts-wrapper">
									<?php
									if ( $featured_query->have_posts() ) :
										while ( $featured_query->have_posts() ) :
											$featured_query->the_post();
											?>
											<div class="np-single-post-wrap np-clearfix">
												<div class="np-single-post">
													<div class="np-post-thumb">
														<a href="<?php the_permalink(); ?>">
															<?php
															if ( has_post_thumbnail() ) {
																the_post_thumbnail( 'news-portal-block-medium' );
															}
															?>
														</a>
													</div><!-- .np-post-thumb -->
													<div class="np-post-content">
														<?php news_portal_post_categories_list(); ?>
														<h3 class="np-post-title small-size"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
														<div class="np-post-meta"><?php news_portal_posted_on(); ?></div>
													</div><!-- .np-post-content -->
												</div><!-- .np-single-post -->
											</div><!-- .np-single-post-wrap -->
										<?php endwhile; ?>
									<?php endif; ?>
									<?php wp_reset_postdata(); ?>
								</div><!-- .featured-posts-wrapper -->
							</div><!-- .featured-posts -->

						</div><!-- .np-block-wrapper -->
					</div>
					<?php
					return ob_get_clean();
				}
			}

			// 9. Timeline
			if ( ! function_exists( 'news_portal_render_timeline_block' ) ) {
				function news_portal_render_timeline_block( $attributes ) {
					return MysteryThemes_Toolkit_News_Portal_Blocks::render_timeline_block( $attributes );
				}
			}
		}
	}
}
