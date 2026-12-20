<?php
/**
 * hs-featured-audio/audio-player Gutenberg block.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Audio_Player_Block
 */
class HS_Audio_Player_Block {

	/**
	 * Singleton.
	 *
	 * @var HS_Audio_Player_Block|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return HS_Audio_Player_Block
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the block.
	 */
	public function register_block() {
		register_block_type(
			HS_FEATURED_AUDIO_PATH . 'blocks/hs-audio-player',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Server-side render.
	 *
	 * Always uses the current post in context.
	 * Outputs nothing when there is no Featured Audio.
	 *
	 * @param array    $attributes Block attributes.
	 * @param string   $content    Block content.
	 * @param WP_Block $block      Block instance.
	 * @return string
	 */
	public function render( $attributes, $content, $block ) {
		$post_id = 0;

		if ( ! empty( $block->context['postId'] ) ) {
			$post_id = (int) $block->context['postId'];
		} elseif ( in_the_loop() || is_singular() ) {
			$post_id = get_the_ID();
		}

		if ( ! $post_id ) {
			return '';
		}

		$url = get_post_meta( $post_id, 'hs_featured_audio', true );
		$url = is_string( $url ) ? trim( $url ) : '';
		if ( '' === $url ) {
			return '';
		}

		$data = get_post_meta( $post_id, 'hs_featured_audio_data', true );

		// Re-resolve when cached data belongs to a different URL.
		$has_resolved = is_array( $data )
			&& ! empty( $data['source'] )
			&& ! empty( $data['type'] )
			&& ! empty( $data['id'] )
			&& ! empty( $data['original'] )
			&& $data['original'] === $url;

		if ( ! $has_resolved ) {
			$resolved = HS_Featured_Audio_Resolver::resolve( $url );
			if ( is_wp_error( $resolved ) ) {
				return '';
			}
			$data = $resolved;
			// Opportunistically cache the resolved metadata without the embed src.
			unset( $data['embed_src'] );
			update_post_meta( $post_id, 'hs_featured_audio_data', $data );
		}

		unset( $data['embed_src'] );
		$iframe = HS_Featured_Audio_Resolver::build_iframe( $data );

		if ( empty( $iframe ) ) {
			return '';
		}

		$wrapper = get_block_wrapper_attributes(
			array(
				'class' => 'hs-audio-player hs-audio-player--' . sanitize_html_class( $data['source'] ),
			)
		);

		return sprintf( '<div %s>%s</div>', $wrapper, $iframe );
	}
}
