<?php
/**
 * Theme Compatibility & Fallback Layer
 *
 * Provides safe fallback implementations for theme functions and layout renderers
 * when running on non-News Portal themes or when theme functions are missing.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MysteryThemes_Toolkit_Compatibility' ) ) {

	/**
	 * Class MysteryThemes_Toolkit_Compatibility
	 */
	class MysteryThemes_Toolkit_Compatibility {

		/**
		 * Initialize compatibility hooks and definitions.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public static function init() {
			if ( did_action( 'after_setup_theme' ) ) {
				self::load_fallbacks();
			} else {
				add_action( 'after_setup_theme', array( __CLASS__, 'load_fallbacks' ), 20 );
			}
		}

		/**
		 * Load fallback helper functions and hooks after active theme has loaded.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public static function load_fallbacks() {
			self::define_theme_fallbacks();
			self::define_layout_fallbacks();
			self::define_title_hook_fallback();
		}

		/**
		 * Define fallback helper functions if not provided by the active theme.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public static function define_theme_fallbacks() {
			if ( ! function_exists( 'news_portal_posted_on' ) ) {
				/**
				 * Fallback for news_portal_posted_on template tag.
				 */
				function news_portal_posted_on() {
					$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
					if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
						$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
					}

					$time_string = sprintf(
						$time_string,
						esc_attr( get_the_date( 'c' ) ),
						esc_html( get_the_date() ),
						esc_attr( get_the_modified_date( 'c' ) ),
						esc_html( get_the_modified_date() )
					);

					echo '<span class="posted-on"><a href="' . esc_url( get_permalink() ) . '" rel="bookmark">' . wp_kses_post( $time_string ) . '</a></span><span class="byline"><span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span></span>';
				}
			}

			if ( ! function_exists( 'news_portal_post_categories_list' ) ) {
				/**
				 * Fallback for news_portal_post_categories_list template tag.
				 */
				function news_portal_post_categories_list() {
					global $post;
					if ( empty( $post ) ) {
						return;
					}
					$categories_list = get_the_category( $post->ID );
					if ( ! empty( $categories_list ) ) {
						$cat_count = apply_filters( 'news_portal_cat_list_count', 2 );
						$count     = 0;
						echo '<div class="post-cats-list">';
						foreach ( $categories_list as $cat_data ) {
							$cat_name = $cat_data->name;
							$cat_id   = $cat_data->term_id;
							$cat_link = get_category_link( $cat_id );
							if ( $count < $cat_count ) {
								echo '<span class="category-button np-cat-' . esc_attr( $cat_id ) . '"><a href="' . esc_url( $cat_link ) . '">' . esc_html( $cat_name ) . '</a></span>';
							}
							$count++;
						}
						echo '</div>';
					}
				}
			}

			if ( ! function_exists( 'news_portal_get_customizer_option_value' ) ) {
				/**
				 * Fallback for news_portal_get_customizer_option_value.
				 *
				 * @param string $option_name Option name.
				 * @param mixed  $default     Default value.
				 * @return mixed
				 */
				function news_portal_get_customizer_option_value( $option_name, $default = '' ) {
					if ( empty( $default ) && function_exists( 'news_portal_get_customizer_default' ) ) {
						$default = news_portal_get_customizer_default( $option_name );
					}
					return get_theme_mod( $option_name, $default );
				}
			}
		}

		/**
		 * Define fallback layout sections for block-posts and carousel.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public static function define_layout_fallbacks() {
			if ( ! function_exists( 'news_portal_block_default_layout_section' ) ) {
				/**
				 * Fallback for news_portal_block_default_layout_section (Layout 1).
				 *
				 * @param int $cat_id Category ID.
				 */
				function news_portal_block_default_layout_section( $cat_id ) {
					$news_portal_post_count = apply_filters( 'news_portal_block_default_posts_count', 6 );
					$block_args             = array(
						'posts_per_page'      => absint( $news_portal_post_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);
					if ( ! empty( $cat_id ) ) {
						$block_args['cat'] = $cat_id;
					}

					$block_query       = new WP_Query( $block_args );
					$total_posts_count = $block_query->post_count;

					if ( $block_query->have_posts() ) {
						$post_count = 1;
						while ( $block_query->have_posts() ) {
							$block_query->the_post();
							if ( 1 === $post_count ) {
								echo '<div class="np-primary-block-wrap">';
								$title_size = 'large-size';
							} elseif ( 2 === $post_count ) {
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
										if ( 1 === $post_count ) {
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
									<?php if ( 1 === $post_count ) : ?>
										<div class="np-post-excerpt"><?php the_excerpt(); ?></div>
									<?php endif; ?>
								</div><!-- .np-post-content -->
							</div><!-- .np-single-post -->
							<?php
							if ( 1 === $post_count ) {
								echo '</div><!-- .np-primary-block-wrap -->';
							} elseif ( $post_count === $total_posts_count ) {
								echo '</div><!-- .np-secondary-block-wrap -->';
							}
							$post_count++;
						}
					}
					wp_reset_postdata();
				}
			}

			if ( ! function_exists( 'news_portal_block_second_layout_section' ) ) {
				/**
				 * Fallback for news_portal_block_second_layout_section (Layout 2).
				 *
				 * @param int $cat_id Category ID.
				 */
				function news_portal_block_second_layout_section( $cat_id ) {
					$news_portal_post_count = apply_filters( 'news_portal_block_second_layout_posts_count', 6 );
					$block_args             = array(
						'posts_per_page'      => absint( $news_portal_post_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);
					if ( ! empty( $cat_id ) ) {
						$block_args['cat'] = $cat_id;
					}

					$block_query       = new WP_Query( $block_args );
					$total_posts_count = $block_query->post_count;

					if ( $block_query->have_posts() ) {
						$post_count = 1;
						while ( $block_query->have_posts() ) {
							$block_query->the_post();
							if ( 1 === $post_count ) {
								echo '<div class="np-primary-block-wrap">';
							} elseif ( 3 === $post_count ) {
								echo '<div class="np-secondary-block-wrap">';
							}
							$title_size = ( $post_count <= 2 ) ? 'large-size' : 'small-size';
							?>
							<div class="np-single-post np-clearfix">
								<div class="np-post-thumb">
									<a href="<?php the_permalink(); ?>">
										<?php
										if ( $post_count <= 2 ) {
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
									<?php if ( $post_count <= 2 ) : ?>
										<div class="np-post-excerpt"><?php the_excerpt(); ?></div>
									<?php endif; ?>
								</div><!-- .np-post-content -->
							</div><!-- .np-single-post -->
							<?php
							if ( 2 === $post_count ) {
								echo '</div><!-- .np-primary-block-wrap -->';
							} elseif ( $post_count === $total_posts_count ) {
								echo '</div><!-- .np-secondary-block-wrap -->';
							}
							$post_count++;
						}
					}
					wp_reset_postdata();
				}
			}

			if ( ! function_exists( 'news_portal_block_box_layout_section' ) ) {
				/**
				 * Fallback for news_portal_block_box_layout_section (Layout 3).
				 *
				 * @param int $cat_id Category ID.
				 */
				function news_portal_block_box_layout_section( $cat_id ) {
					$news_portal_post_count = apply_filters( 'news_portal_block_box_posts_count', 4 );
					$block_args             = array(
						'posts_per_page'      => absint( $news_portal_post_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);
					if ( ! empty( $cat_id ) ) {
						$block_args['cat'] = $cat_id;
					}

					$block_query       = new WP_Query( $block_args );
					$total_posts_count = $block_query->post_count;

					if ( $block_query->have_posts() ) {
						$post_count = 1;
						while ( $block_query->have_posts() ) {
							$block_query->the_post();
							if ( 1 === $post_count ) {
								echo '<div class="np-primary-block-wrap">';
								$title_size = 'large-size';
							} elseif ( 2 === $post_count ) {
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
										if ( 1 === $post_count ) {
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
							if ( 1 === $post_count ) {
								echo '</div><!-- .np-primary-block-wrap -->';
							} elseif ( $post_count === $total_posts_count ) {
								echo '</div><!-- .np-secondary-block-wrap -->';
							}
							$post_count++;
						}
					}
					wp_reset_postdata();
				}
			}

			if ( ! function_exists( 'news_portal_block_alternate_grid_section' ) ) {
				/**
				 * Fallback for news_portal_block_alternate_grid_section (Layout 4).
				 *
				 * @param int $cat_id Category ID.
				 */
				function news_portal_block_alternate_grid_section( $cat_id ) {
					$news_portal_post_count = apply_filters( 'news_portal_block_alternate_grid_posts_count', 3 );
					$block_args             = array(
						'posts_per_page'      => absint( $news_portal_post_count ),
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
					);
					if ( ! empty( $cat_id ) ) {
						$block_args['cat'] = $cat_id;
					}

					$block_query = new WP_Query( $block_args );

					if ( $block_query->have_posts() ) {
						while ( $block_query->have_posts() ) {
							$block_query->the_post();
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
			}

			if ( ! function_exists( 'news_portal_carousel_default_layout_section' ) ) {
				/**
				 * Fallback for news_portal_carousel_default_layout_section.
				 *
				 * @param array $news_portal_block_args Query args.
				 */
				function news_portal_carousel_default_layout_section( $news_portal_block_args ) {
					$news_portal_block_query = new WP_Query( $news_portal_block_args );
					if ( $news_portal_block_query->have_posts() ) {
						echo '<ul id="blockCarousel" class="cS-hidden">';
						while ( $news_portal_block_query->have_posts() ) {
							$news_portal_block_query->the_post();
							?>
							<li>
								<div class="np-single-post np-clearfix">
									<div class="np-post-thumb">
										<a href="<?php the_permalink(); ?>">
											<?php
											if ( has_post_thumbnail() ) {
												the_post_thumbnail( 'news-portal-carousel-portrait' );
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
							</li>
							<?php
						}
						echo '</ul>';
					}
					wp_reset_postdata();
				}
			}
		}

		/**
		 * Define fallback callback for news_portal_widget_title action.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public static function define_title_hook_fallback() {
			add_action( 'news_portal_widget_title', array( __CLASS__, 'widget_title_callback' ), 999 );
		}

		/**
		 * Widget title callback fallback.
		 *
		 * @since 1.1.0
		 * @param array $args Title args.
		 * @return void
		 */
		public static function widget_title_callback( $args ) {
			// If theme provides its own title callback, let it handle the rendering to avoid duplicates.
			if ( function_exists( 'news_portal_widget_title_callback' ) ) {
				return;
			}

			$title        = isset( $args['title'] ) ? $args['title'] : '';
			$cat_id       = isset( $args['cat_id'] ) ? absint( $args['cat_id'] ) : 0;
			$cat_link_opt = news_portal_get_customizer_option_value( 'news_portal_widget_cat_link_option', false );
			$cat_color    = news_portal_get_customizer_option_value( 'news_portal_widget_cat_color_option', false );

			$title_class = $cat_color ? 'np-title np-cat-' . $cat_id : 'np-title';

			if ( ! empty( $cat_id ) && $cat_link_opt ) {
				$cat_link = get_category_link( $cat_id );
				echo '<h2 class="np-block-title"><a href="' . esc_url( $cat_link ) . '"><span class="' . esc_attr( $title_class ) . '">' . esc_html( $title ) . '</span></a></h2>';
			} else {
				echo '<h2 class="np-block-title"><span class="' . esc_attr( $title_class ) . '">' . esc_html( $title ) . '</span></h2>';
			}
		}
	}
}
