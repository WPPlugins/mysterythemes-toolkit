<?php
/**
 * Common functions for MysteryThemes Toolkit.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the estimated reading time for a post.
 *
 * @since 1.0.0
 *
 * @param int    $post_id Post ID.
 * @param int    $wpm     Words per minute.
 * @return int
 */
function mysterythemes_toolkit_get_reading_time( $post_id = 0, $wpm = 200 ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	$wpm     = max( 1, absint( $wpm ) );

	$words = mysterythemes_toolkit_get_word_count( $post_id );

	return max( 1, (int) ceil( $words / $wpm ) );
}

/**
 * Get total word count for a post.
 *
 * @since 1.0.0
 *
 * @param int $post_id Post ID.
 * @return int
 */
function mysterythemes_toolkit_get_word_count( $post_id = 0 ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	$content = get_post_field( 'post_content', $post_id );
	$content = wp_strip_all_tags( strip_shortcodes( (string) $content ) );

	return (int) preg_match_all( '/[\p{L}\p{N}]+/u', $content, $matches );
}

/**
 * Build inline CSS style string from design attributes.
 *
 * @since 1.0.0
 *
 * @param array $attributes   Block attributes.
 * @param array $extra_styles Extra CSS variable mappings.
 * @return string
 */
function mysterythemes_toolkit_build_block_style_attribute( $attributes = array(), $extra_styles = array() ) {
	$font_size     = ! empty( $attributes['fontSize'] ) ? max( 14, absint( $attributes['fontSize'] ) ) : 14;
	$accent_color  = ! empty( $attributes['accentColor'] ) ? sanitize_text_field( $attributes['accentColor'] ) : '#3a83f7';
	$text_color    = ! empty( $attributes['textColor'] ) ? sanitize_text_field( $attributes['textColor'] ) : '';
	$bg_color      = ! empty( $attributes['backgroundColor'] ) ? sanitize_text_field( $attributes['backgroundColor'] ) : '';
	$border_color  = ! empty( $attributes['borderColor'] ) ? sanitize_text_field( $attributes['borderColor'] ) : '';
	$border_width  = isset( $attributes['borderWidth'] ) && '' !== (string) $attributes['borderWidth'] ? absint( $attributes['borderWidth'] ) : '';
	$border_radius = isset( $attributes['borderRadius'] ) && '' !== (string) $attributes['borderRadius'] ? absint( $attributes['borderRadius'] ) : '';
	$padding       = ! empty( $attributes['padding'] ) ? sanitize_text_field( $attributes['padding'] ) : '';
	$margin        = ! empty( $attributes['margin'] ) ? sanitize_text_field( $attributes['margin'] ) : '';
	$alignment     = ! empty( $attributes['alignment'] ) ? sanitize_text_field( $attributes['alignment'] ) : 'left';

	$styles = array(
		'--mt-font-size'    => $font_size . 'px',
		'--mt-accent-color' => $accent_color,
		'--mt-alignment'    => $alignment,
	);

	if ( $text_color ) {
		$styles['--mt-text-color'] = $text_color;
	}
	if ( $bg_color ) {
		$styles['--mt-bg-color'] = $bg_color;
	}
	if ( $border_color ) {
		$styles['--mt-border-color'] = $border_color;
	}
	if ( '' !== (string) $border_width ) {
		$styles['--mt-border-width'] = $border_width . 'px';
	}
	if ( '' !== (string) $border_radius ) {
		$styles['--mt-border-radius'] = $border_radius . 'px';
	}
	if ( $padding ) {
		$styles['--mt-padding'] = $padding;
	}
	if ( $margin ) {
		$styles['--mt-margin'] = $margin;
	}

	foreach ( $extra_styles as $key => $val ) {
		if ( '' !== (string) $val && null !== $val ) {
			$styles[ $key ] = $val;
		}
	}

	$css_pairs = array();
	foreach ( $styles as $key => $val ) {
		$css_pairs[] = esc_attr( $key ) . ': ' . esc_attr( $val );
	}

	return implode( '; ', $css_pairs );
}
