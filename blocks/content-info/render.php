<?php
/**
 * Content Info block render template.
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

$show_reading_time  = ! isset( $attributes['showReadingTime'] ) || ! empty( $attributes['showReadingTime'] );
$show_word_count    = ! isset( $attributes['showWordCount'] ) || ! empty( $attributes['showWordCount'] );
$show_date          = ! empty( $attributes['showDate'] );
$show_modified_date = ! empty( $attributes['showModifiedDate'] );
$show_author        = ! empty( $attributes['showAuthor'] );
$words_per_minute   = isset( $attributes['wordsPerMinute'] ) ? absint( $attributes['wordsPerMinute'] ) : 200;
$layout             = isset( $attributes['layout'] ) && in_array( $attributes['layout'], array( 'inline', 'wrap', 'compact' ), true ) ? $attributes['layout'] : 'inline';
$item_order         = ! empty( $attributes['itemOrder'] ) ? explode( ',', $attributes['itemOrder'] ) : array( 'readingTime', 'wordCount', 'date', 'modifiedDate', 'author' );

$icon_size    = isset( $attributes['iconSize'] ) ? absint( $attributes['iconSize'] ) : 14;
$item_spacing = isset( $attributes['itemSpacing'] ) ? absint( $attributes['itemSpacing'] ) : 12;

$extra_styles = array(
	'--mt-icon-size'    => $icon_size . 'px',
	'--mt-item-spacing' => $item_spacing . 'px',
);

$style_attr = mysterythemes_toolkit_build_block_style_attribute( $attributes, $extra_styles );
$items      = array();

foreach ( $item_order as $type ) {
	$type = trim( $type );

	if ( 'readingTime' === $type && $show_reading_time ) {
		$reading_time = $post_id ? mysterythemes_toolkit_get_reading_time( $post_id, $words_per_minute ) : 1;
		/* translators: %d: Estimated reading time in minutes. */
		$items[]      = '<span class="mt-toolkit-content-info__reading-time">' . esc_html( sprintf( _n( '%d min read', '%d mins read', $reading_time, 'mysterythemes-toolkit' ), $reading_time ) ) . '</span>';
	} elseif ( 'wordCount' === $type && $show_word_count ) {
		$word_count = $post_id ? mysterythemes_toolkit_get_word_count( $post_id ) : 250;
		/* translators: %d: Total word count of the post. */
		$items[]    = '<span class="mt-toolkit-content-info__word-count">' . esc_html( sprintf( _n( '%d word', '%d words', $word_count, 'mysterythemes-toolkit' ), $word_count ) ) . '</span>';
	} elseif ( 'date' === $type && $show_date ) {
		$formatted = $post_id ? get_the_date( '', $post_id ) : date_i18n( get_option( 'date_format' ) );
		$datetime  = $post_id ? get_the_date( DATE_W3C, $post_id ) : wp_date( DATE_W3C );
		$items[]   = '<time class="mt-toolkit-content-info__date" datetime="' . esc_attr( $datetime ) . '">' . esc_html( $formatted ) . '</time>';
	} elseif ( 'modifiedDate' === $type && $show_modified_date ) {
		$formatted = $post_id ? get_the_modified_date( '', $post_id ) : date_i18n( get_option( 'date_format' ) );
		$datetime  = $post_id ? get_the_modified_date( DATE_W3C, $post_id ) : wp_date( DATE_W3C );
		/* translators: %s: Formatted post modified date. */
		$items[]   = '<time class="mt-toolkit-content-info__modified-date" datetime="' . esc_attr( $datetime ) . '">' . esc_html( sprintf( __( 'Updated on %s', 'mysterythemes-toolkit' ), $formatted ) ) . '</time>';
	} elseif ( 'author' === $type && $show_author ) {
		$author_name = $post_id ? get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) : __( 'Author', 'mysterythemes-toolkit' );
		$author_url  = $post_id ? get_author_posts_url( (int) get_post_field( 'post_author', $post_id ) ) : '#';
		$items[]     = '<a class="mt-toolkit-content-info__author" href="' . esc_url( $author_url ) . '">' . esc_html( $author_name ) . '</a>';
	}
}

if ( empty( $items ) ) {
	return;
}

$wrapper_class = 'mt-toolkit-content-info mt-toolkit-content-info--' . esc_attr( $layout );
?>
<div class="<?php echo esc_attr( $wrapper_class ); ?>" style="<?php echo esc_attr( $style_attr ); ?>">
	<div class="mt-toolkit-content-info__list">
		<?php foreach ( $items as $index => $item ) : ?>
			<?php if ( $index > 0 && 'compact' !== $layout ) : ?>
				<span class="mt-toolkit-content-info__separator" aria-hidden="true">&middot;</span>
			<?php endif; ?>
			<span class="mt-toolkit-content-info__item"><?php echo wp_kses_post( $item ); ?></span>
		<?php endforeach; ?>
	</div>
</div>
<?php
