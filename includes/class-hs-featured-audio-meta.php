<?php
/**
 * Block-editor sidebar panel + save-time resolution.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Meta
 */
class HS_Featured_Audio_Meta {

	/**
	 * Singleton.
	 *
	 * @var HS_Featured_Audio_Meta|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return HS_Featured_Audio_Meta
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
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'save_post', array( $this, 'on_save_post' ), 20, 2 );
		add_filter( 'is_protected_meta', array( $this, 'protect_featured_audio_meta' ), 10, 3 );

		// Never persist empty Featured Audio meta — delete the keys instead.
		add_filter( 'update_post_metadata', array( $this, 'maybe_delete_empty_meta' ), 10, 4 );
		add_filter( 'add_post_metadata', array( $this, 'maybe_delete_empty_meta' ), 10, 4 );
	}

	/**
	 * Keep Featured Audio keys out of the classic Custom Fields metabox.
	 *
	 * @param bool   $protected Whether the key is protected.
	 * @param string $meta_key  Metadata key.
	 * @param string $meta_type Metadata type.
	 * @return bool
	 */
	public function protect_featured_audio_meta( $protected, $meta_key, $meta_type ) {
		if (
			'post' === $meta_type
			&& in_array( $meta_key, array( 'hs_featured_audio', 'hs_featured_audio_data' ), true )
		) {
			return true;
		}

		return $protected;
	}

	/**
	 * Delete both Featured Audio meta keys for a post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function delete_meta( $post_id ) {
		delete_post_meta( $post_id, 'hs_featured_audio' );
		delete_post_meta( $post_id, 'hs_featured_audio_data' );
	}

	/**
	 * Intercept empty writes to Featured Audio meta and delete the keys instead.
	 *
	 * @param null|bool $check      Whether to allow updating metadata.
	 * @param int       $object_id  Post ID.
	 * @param string    $meta_key   Meta key.
	 * @param mixed     $meta_value Meta value.
	 * @return null|bool
	 */
	public function maybe_delete_empty_meta( $check, $object_id, $meta_key, $meta_value ) {
		if ( 'hs_featured_audio' === $meta_key ) {
			$val = is_string( $meta_value ) ? trim( $meta_value ) : '';
			if ( '' === $val ) {
				self::delete_meta( $object_id );
				return true; // Short-circuit: do not store an empty string.
			}
			return $check;
		}

		if ( 'hs_featured_audio_data' === $meta_key ) {
			$empty_object = empty( $meta_value )
				|| ( is_array( $meta_value ) && empty( $meta_value['source'] ) && empty( $meta_value['type'] ) && empty( $meta_value['id'] ) );
			if ( $empty_object ) {
				delete_post_meta( $object_id, 'hs_featured_audio_data' );
				return true; // Short-circuit: do not store an empty object.
			}
		}

		return $check;
	}

	/**
	 * Enqueue the sidebar panel script.
	 */
	public function enqueue_editor_assets() {
		$asset_file = HS_FEATURED_AUDIO_PATH . 'assets/js/editor.asset.php';
		$asset      = file_exists( $asset_file )
			? include $asset_file
			: array(
				'dependencies' => array(
					'wp-plugins',
					'wp-edit-post',
					'wp-element',
					'wp-components',
					'wp-data',
					'wp-core-data',
					'wp-i18n',
					'wp-api-fetch',
					'wp-block-editor',
				),
				'version'      => HS_FEATURED_AUDIO_VERSION,
			);

		wp_enqueue_script(
			'hs-featured-audio-editor',
			HS_FEATURED_AUDIO_URL . 'assets/js/editor.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( 'hs-featured-audio-editor', 'hs-featured-audio' );

		wp_localize_script(
			'hs-featured-audio-editor',
			'hsFeaturedAudio',
			array(
				'restUrl'   => esc_url_raw( rest_url( 'hs-featured-audio/v1/' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'postTypes' => get_post_types_by_support( 'thumbnail' ),
			)
		);

		wp_enqueue_style(
			'hs-featured-audio-editor',
			HS_FEATURED_AUDIO_URL . 'assets/css/editor.css',
			array( 'wp-components' ),
			HS_FEATURED_AUDIO_VERSION
		);
	}

	/**
	 * REST endpoint: resolve a URL for the editor (preview before save).
	 * Removal uses the normal post meta save path (like Featured Image).
	 */
	public function register_rest_routes() {
		register_rest_route(
			'hs-featured-audio/v1',
			'/resolve',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_resolve' ),
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'url' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);
	}

	/**
	 * REST callback: resolve a URL and return the structured data.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_resolve( WP_REST_Request $request ) {
		$url  = $request->get_param( 'url' );
		$data = HS_Featured_Audio_Resolver::resolve( $url );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		return rest_ensure_response( $data );
	}

	/**
	 * On save: if hs_featured_audio URL is present, resolve and cache data.
	 * If the URL is empty, delete both meta keys so removal actually sticks.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function on_save_post( $post_id, $post ) {
		// Autosave / revision guards.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! post_type_supports( $post->post_type, 'thumbnail' ) ) {
			return;
		}

		$url = get_post_meta( $post_id, 'hs_featured_audio', true );
		$url = is_string( $url ) ? trim( $url ) : '';

		// Removal path: empty (or whitespace-only) URL → delete both keys entirely.
		if ( '' === $url ) {
			self::delete_meta( $post_id );
			return;
		}

		// Avoid re-resolving if the URL has not changed and we already have data.
		$existing = get_post_meta( $post_id, 'hs_featured_audio_data', true );
		if (
			is_array( $existing )
			&& ! empty( $existing['original'] )
			&& $existing['original'] === $url
			&& ! empty( $existing['source'] )
			&& ! empty( $existing['type'] )
			&& ! empty( $existing['id'] )
		) {
			return;
		}

		$resolved = HS_Featured_Audio_Resolver::resolve( $url );

		if ( is_wp_error( $resolved ) ) {
			// Keep the URL but clear cached data so the front-end can fail gracefully.
			delete_post_meta( $post_id, 'hs_featured_audio_data' );
			return;
		}

		unset( $resolved['embed_src'] );
		update_post_meta( $post_id, 'hs_featured_audio_data', $resolved );
	}
}
