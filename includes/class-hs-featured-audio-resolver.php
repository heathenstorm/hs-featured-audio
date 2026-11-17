<?php
/**
 * Resolves remote audio URLs into embeddable player data.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Resolver
 */
class HS_Featured_Audio_Resolver {

	/**
	 * Get provider list.
	 *
	 * @return HS_Featured_Audio_Provider[]
	 */
	private static function get_providers() {
		static $providers = null;

		if ( null === $providers ) {
			$providers = array(
				new HS_Featured_Audio_Provider_Spotify(),
				new HS_Featured_Audio_Provider_Bandcamp(),
				new HS_Featured_Audio_Provider_Deezer(),
				new HS_Featured_Audio_Provider_Tidal(),
			);
		}

		return $providers;
	}

	/**
	 * Resolve a public URL into structured embed data.
	 *
	 * @param string $url Public track/album/playlist URL.
	 * @return array|WP_Error {
	 *     @type string $source    'spotify'|'bandcamp'|'deezer'|'tidal'
	 *     @type string $type      track|album|playlist|artist|show|episode|...
	 *     @type string $id        Primary ID
	 *     @type string $album_id  (Bandcamp only, when available)
	 *     @type string $original  Original URL that was resolved
	 * }
	 */
	public static function resolve( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );

		if ( empty( $url ) ) {
			return new WP_Error( 'empty_url', __( 'No URL provided.', 'hs-featured-audio' ) );
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host ) {
			return new WP_Error( 'invalid_url', __( 'Invalid URL.', 'hs-featured-audio' ) );
		}

		$host = strtolower( $host );

		foreach ( self::get_providers() as $provider ) {
			if ( $provider->supports_url( $url, $host ) ) {
				return $provider->resolve( $url );
			}
		}

		return new WP_Error(
			'unsupported_source',
			__( 'Only Spotify, Deezer, Tidal, and Bandcamp URLs are supported.', 'hs-featured-audio' )
		);
	}

	/**
	 * Build the final iframe HTML from resolved data.
	 *
	 * @param array $data Resolved data from resolve().
	 * @return string Empty string on failure.
	 */
	public static function build_iframe( array $data ) {
		foreach ( self::get_providers() as $provider ) {
			if ( $provider->supports_data( $data ) ) {
				if ( empty( $data['embed_src'] ) ) {
					$data['embed_src'] = $provider->build_embed_src( $data );
				}
				return $provider->build_iframe( $data );
			}
		}

		return '';
	}
}
