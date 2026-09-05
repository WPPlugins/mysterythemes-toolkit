<?php
/**
 * Server-side rendering for news-portal/block-posts block.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rendered = news_portal_render_block_posts_block( $attributes );
if ( ! empty( $rendered ) ) {
	echo $rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
