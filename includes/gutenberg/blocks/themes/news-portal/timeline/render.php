<?php
/**
 * Server-side rendering for news-portal/timeline block.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.2
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'news_portal_render_timeline_block' ) ) {
	$rendered = news_portal_render_timeline_block( $attributes );
} elseif ( class_exists( 'MysteryThemes_Toolkit_News_Portal_Blocks' ) ) {
	$rendered = MysteryThemes_Toolkit_News_Portal_Blocks::render_timeline_block( $attributes );
} else {
	$rendered = '';
}

if ( ! empty( $rendered ) ) {
	echo $rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
