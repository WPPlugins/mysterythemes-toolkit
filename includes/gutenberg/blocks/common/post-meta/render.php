<?php
/**
 * Post Meta block render template.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id    = ! empty( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
$is_preview = is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );

if ( ! $post_id && ! $is_preview ) {
	return;
}

$show_author        = ! isset( $attributes['showAuthor'] ) || ! empty( $attributes['showAuthor'] );
$show_date          = ! isset( $attributes['showDate'] ) || ! empty( $attributes['showDate'] );
$show_modified_date = ! empty( $attributes['showModifiedDate'] );
$show_categories    = ! empty( $attributes['showCategories'] );
$show_comments      = ! empty( $attributes['showComments'] );
$show_icons         = ! empty( $attributes['showIcons'] );
$separator_style    = ! empty( $attributes['separatorStyle'] ) ? sanitize_text_field( $attributes['separatorStyle'] ) : 'dot';
$date_format        = ! empty( $attributes['dateFormat'] ) ? sanitize_text_field( $attributes['dateFormat'] ) : get_option( 'date_format' );
$item_order         = ! empty( $attributes['itemOrder'] ) ? explode( ',', $attributes['itemOrder'] ) : array( 'author', 'date', 'comments' );

$icon_size    = isset( $attributes['iconSize'] ) ? absint( $attributes['iconSize'] ) : 14;
$item_spacing = isset( $attributes['itemSpacing'] ) ? absint( $attributes['itemSpacing'] ) : 8;

$separators = array(
	'dot'   => '·',
	'slash' => '/',
	'dash'  => '-',
	'pipe'  => '|',
);
$separator  = isset( $separators[ $separator_style ] ) ? $separators[ $separator_style ] : ( isset( $attributes['separator'] ) ? sanitize_text_field( $attributes['separator'] ) : '·' );

$extra_styles = array(
	'--mt-icon-size'    => $icon_size . 'px',
	'--mt-item-spacing' => $item_spacing . 'px',
);

$style_attr = mysterythemes_toolkit_build_block_style_attribute( $attributes, $extra_styles );
$items      = array();

foreach ( $item_order as $type ) {
	$type = trim( $type );

	if ( 'author' === $type && $show_author ) {
		$icon        = $show_icons ? '<span class="dashicons dashicons-admin-users mt-toolkit-post-meta__icon" aria-hidden="true"></span> ' : '';
		$author_name = $post_id ? get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) : __( 'Author', 'mysterythemes-toolkit' );
		$author_url  = $post_id ? get_author_posts_url( (int) get_post_field( 'post_author', $post_id ) ) : '#';
		$items[]     = $icon . '<a class="mt-toolkit-post-meta__link" href="' . esc_url( $author_url ) . '">' . esc_html( $author_name ) . '</a>';
	} elseif ( 'date' === $type && $show_date ) {
		$icon      = $show_icons ? '<span class="dashicons dashicons-calendar-alt mt-toolkit-post-meta__icon" aria-hidden="true"></span> ' : '';
		$formatted = $post_id ? get_the_date( $date_format, $post_id ) : date_i18n( $date_format );
		$datetime  = $post_id ? get_the_date( DATE_W3C, $post_id ) : wp_date( DATE_W3C );
		$items[]   = $icon . '<time datetime="' . esc_attr( $datetime ) . '">' . esc_html( $formatted ) . '</time>';
	} elseif ( 'modifiedDate' === $type && $show_modified_date ) {
		$icon      = $show_icons ? '<span class="dashicons dashicons-update mt-toolkit-post-meta__icon" aria-hidden="true"></span> ' : '';
		$formatted = $post_id ? get_the_modified_date( $date_format, $post_id ) : date_i18n( $date_format );
		$datetime  = $post_id ? get_the_modified_date( DATE_W3C, $post_id ) : wp_date( DATE_W3C );
		/* translators: %s: Formatted post modified date. */
		$items[]   = $icon . '<time datetime="' . esc_attr( $datetime ) . '">' . esc_html( sprintf( __( 'Updated on %s', 'mysterythemes-toolkit' ), $formatted ) ) . '</time>';
	} elseif ( 'categories' === $type && $show_categories ) {
		$icon       = $show_icons ? '<span class="dashicons dashicons-category mt-toolkit-post-meta__icon" aria-hidden="true"></span> ' : '';
		$categories = $post_id ? get_the_category( $post_id ) : array();
		if ( ! empty( $categories ) ) {
			$category = $categories[0];
			$items[]  = $icon . '<a class="mt-toolkit-post-meta__link" href="' . esc_url( get_category_link( $category->term_id ) ) . '">' . esc_html( $category->name ) . '</a>';
		} elseif ( $is_preview ) {
			$items[] = $icon . '<a class="mt-toolkit-post-meta__link" href="#">' . esc_html__( 'Category', 'mysterythemes-toolkit' ) . '</a>';
		}
	} elseif ( 'comments' === $type && $show_comments ) {
		$icon           = $show_icons ? '<span class="dashicons dashicons-admin-comments mt-toolkit-post-meta__icon" aria-hidden="true"></span> ' : '';
		$comments_count = $post_id ? get_comments_number( $post_id ) : 0;
		$comments_url   = $post_id ? get_comments_link( $post_id ) : '#';
		/* translators: %d: Number of comments on the post. */
		$items[]        = $icon . '<a class="mt-toolkit-post-meta__link" href="' . esc_url( $comments_url ) . '">' . esc_html( sprintf( _n( '%d Comment', '%d Comments', $comments_count, 'mysterythemes-toolkit' ), $comments_count ) ) . '</a>';
	}
}

if ( empty( $items ) ) {
	return;
}
?>
<div class="mt-toolkit-post-meta" style="<?php echo esc_attr( $style_attr ); ?>">
	<div class="mt-toolkit-post-meta__list">
		<?php foreach ( $items as $index => $item ) : ?>
			<?php if ( $index > 0 ) : ?>
				<span class="mt-toolkit-post-meta__separator" aria-hidden="true"><?php echo esc_html( $separator ); ?></span>
			<?php endif; ?>
			<span class="mt-toolkit-post-meta__item"><?php echo wp_kses_post( $item ); ?></span>
		<?php endforeach; ?>
	</div>
</div>
<?php
