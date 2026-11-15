<?php
/**
 * Main plugin class.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio
 */
final class HS_Featured_Audio {

	/**
	 * Singleton instance.
	 *
	 * @var HS_Featured_Audio|null
	 */
	private static $instance = null;

	/**
	 * Get singleton.
	 *
	 * @return HS_Featured_Audio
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
		$this->init_hooks();
	}

	/**
	 * Hook into WordPress.
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'register_meta' ) );

		// Meta box / sidebar UI (block editor).
		HS_Featured_Audio_Meta::instance();

		// Gutenberg block.
		HS_Audio_Player_Block::instance();
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'hs-featured-audio',
			false,
			dirname( plugin_basename( HS_FEATURED_AUDIO_FILE ) ) . '/languages'
		);
	}

	/**
	 * Register post meta for all post types that support thumbnails.
	 */
	public function register_meta() {
		$post_types = get_post_types_by_support( 'thumbnail' );

		foreach ( $post_types as $post_type ) {
			register_post_meta(
				$post_type,
				'hs_featured_audio',
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
					// Allow empty string so the editor can clear the field.
					'sanitize_callback' => function ( $value ) {
						$value = is_string( $value ) ? trim( $value ) : '';
						return '' === $value ? '' : esc_url_raw( $value );
					},
				)
			);

			// Cached resolution data (source, type, ids, embed_src, etc.).
			register_post_meta(
				$post_type,
				'hs_featured_audio_data',
				array(
					'type'              => 'object',
					'single'            => true,
					'default'           => array(),
					'show_in_rest'      => array(
						'schema' => array(
							'type'                 => 'object',
							'properties'           => array(
								'source'    => array( 'type' => 'string' ),
								'type'      => array( 'type' => 'string' ),
								'id'        => array( 'type' => 'string' ),
								'album_id'  => array( 'type' => 'string' ),
								'embed_src' => array( 'type' => 'string' ),
								'original'  => array( 'type' => 'string' ),
							),
							'additionalProperties' => true,
						),
					),
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}
}
