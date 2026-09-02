<?php
/**
 * Post Navigation block render template.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id    = ! empty( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
$is_preview = is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );

$show_title     = ! isset( $attributes['showTitle'] ) || ! empty( $attributes['showTitle'] );
$show_image     = ! isset( $attributes['showImage'] ) || ! empty( $attributes['showImage'] );
$show_date      = ! empty( $attributes['showDate'] );
$show_category  = ! empty( $attributes['showCategory'] );
$layout         = isset( $attributes['layout'] ) && in_array( $attributes['layout'], array( 'grid', 'stack' ), true ) ? $attributes['layout'] : 'grid';
$border_style   = ! empty( $attributes['borderStyle'] ) ? sanitize_text_field( $attributes['borderStyle'] ) : 'solid';
$title_font_size = isset( $attributes['titleFontSize'] ) ? max( 14, absint( $attributes['titleFontSize'] ) ) : 16;
$title_color     = ! empty( $attributes['titleColor'] ) ? sanitize_text_field( $attributes['titleColor'] ) : '';
$thumbnail_size = isset( $attributes['thumbnailSize'] ) ? absint( $attributes['thumbnailSize'] ) : 52;
$gap            = isset( $attributes['gap'] ) ? absint( $attributes['gap'] ) : 20;

$prev_post = null;
$next_post = null;

if ( $post_id ) {
	$prev_post = get_previous_post();
	$next_post = get_next_post();
}

if ( ! $prev_post && ! $next_post && ! $is_preview ) {
	return;
}

$extra_styles = array(
	'--mt-title-font-size' => $title_font_size . 'px',
	'--mt-thumbnail-size'  => $thumbnail_size . 'px',
	'--mt-gap'             => $gap . 'px',
	'--mt-border-style'    => $border_style,
);

if ( $title_color ) {
	$extra_styles['--mt-title-color'] = $title_color;
}

$style_attr    = mysterythemes_toolkit_build_block_style_attribute( $attributes, $extra_styles );
$wrapper_class = 'mt-toolkit-post-navigation mt-toolkit-post-navigation--' . esc_attr( $layout );

if ( ! function_exists( 'mysterythemes_toolkit_render_nav_item' ) ) {
	/**
	 * Helper to render a navigation item.
	 *
	 * @param WP_Post|null $post       Post object or null.
	 * @param string       $direction  'prev' or 'next'.
	 * @param bool         $is_preview Whether rendering in editor preview.
	 * @param array        $opts       Rendering options.
	 */
	function mysterythemes_toolkit_render_nav_item( $post, $direction, $is_preview, $opts ) {
		$label      = 'prev' === $direction ? __( '&laquo; Previous Post', 'mysterythemes-toolkit' ) : __( 'Next Post &raquo;', 'mysterythemes-toolkit' );
		$item_class = 'mt-toolkit-post-navigation__item mt-toolkit-post-navigation__item--' . $direction;

		if ( ! $post && ! $is_preview ) {
			echo '<div class="' . esc_attr( $item_class . ' mt-toolkit-post-navigation__item--empty' ) . '"></div>';
			return;
		}

		$title = $post ? get_the_title( $post ) : ( 'prev' === $direction ? __( 'Sample Previous Post Title', 'mysterythemes-toolkit' ) : __( 'Sample Next Post Title', 'mysterythemes-toolkit' ) );
		$url   = $post ? get_permalink( $post ) : '#';
		$image = ( $post && $opts['show_image'] && has_post_thumbnail( $post ) ) ? get_the_post_thumbnail( $post, 'thumbnail', array( 'class' => 'mt-toolkit-post-navigation__thumbnail' ) ) : '';

		if ( ! $image && $opts['show_image'] && $is_preview ) {
			$image = '<div class="mt-toolkit-post-navigation__thumbnail-placeholder"></div>';
		}

		$date = '';
		if ( $opts['show_date'] ) {
			$date_text = $post ? get_the_date( '', $post ) : date_i18n( get_option( 'date_format' ) );
			$date      = '<span class="mt-toolkit-post-navigation__date">' . esc_html( $date_text ) . '</span>';
		}

		$category = '';
		if ( $opts['show_category'] ) {
			if ( $post ) {
				$cats = get_the_category( $post->ID );
				if ( ! empty( $cats ) ) {
					$category = '<span class="mt-toolkit-post-navigation__category">' . esc_html( $cats[0]->name ) . '</span>';
				}
			} elseif ( $is_preview ) {
				$category = '<span class="mt-toolkit-post-navigation__category">' . esc_html__( 'Category', 'mysterythemes-toolkit' ) . '</span>';
			}
		}
		?>
		<div class="<?php echo esc_attr( $item_class ); ?>">
			<a class="mt-toolkit-post-navigation__link" href="<?php echo esc_url( $url ); ?>">
				<?php if ( $image ) : ?>
					<div class="mt-toolkit-post-navigation__image-wrap">
						<?php echo wp_kses_post( $image ); ?>
					</div>
				<?php endif; ?>
				<div class="mt-toolkit-post-navigation__content">
					<span class="mt-toolkit-post-navigation__label"><?php echo esc_html( $label ); ?></span>
					<?php if ( $opts['show_title'] ) : ?>
						<span class="mt-toolkit-post-meta__title mt-toolkit-post-navigation__title"><?php echo esc_html( $title ); ?></span>
					<?php endif; ?>
					<?php if ( $category || $date ) : ?>
						<div class="mt-toolkit-post-navigation__meta">
							<?php
							if ( $category ) {
								echo wp_kses_post( $category );
							}
							if ( $category && $date ) {
								echo ' <span class="mt-toolkit-post-navigation__meta-separator">&middot;</span> ';
							}
							if ( $date ) {
								echo wp_kses_post( $date );
							}
							?>
						</div>
					<?php endif; ?>
				</div>
			</a>
		</div>
		<?php
	}
}
?>
<nav class="<?php echo esc_attr( $wrapper_class ); ?>" style="<?php echo esc_attr( $style_attr ); ?>" aria-label="<?php echo esc_attr__( 'Post Navigation', 'mysterythemes-toolkit' ); ?>">
	<div class="mt-toolkit-post-navigation__inner">
		<?php
		$opts = array(
			'show_title'    => $show_title,
			'show_image'    => $show_image,
			'show_date'     => $show_date,
			'show_category' => $show_category,
		);
		mysterythemes_toolkit_render_nav_item( $prev_post, 'prev', $is_preview, $opts );
		mysterythemes_toolkit_render_nav_item( $next_post, 'next', $is_preview, $opts );
		?>
	</div>
</nav>
<?php
