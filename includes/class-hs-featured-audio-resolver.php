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
	 * Supported sources.
	 *
	 * @var string[]
	 */
	const SOURCES = array( 'spotify', 'bandcamp' );

	/**
	 * Resolve a public URL into structured embed data.
	 *
	 * @param string $url Public track/album/playlist URL.
	 * @return array|WP_Error {
	 *     @type string $source    'spotify'|'bandcamp'
	 *     @type string $type      track|album|playlist|artist|show|episode|...
	 *     @type string $id        Primary ID
	 *     @type string $album_id  (Bandcamp only, when available)
	 *     @type string $embed_src Full iframe src
	 *     @type string $original  Original URL that was resolved
	 * }
	 */
	public static function resolve( $url ) {
		$url = esc_url_raw( trim( $url ) );

		if ( empty( $url ) ) {
			return new WP_Error( 'empty_url', __( 'No URL provided.', 'hs-featured-audio' ) );
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! $host ) {
			return new WP_Error( 'invalid_url', __( 'Invalid URL.', 'hs-featured-audio' ) );
		}

		$host = strtolower( $host );

		if ( false !== strpos( $host, 'spotify.com' ) || false !== strpos( $host, 'spotify.link' ) ) {
			return self::resolve_spotify( $url );
		}

		if ( self::is_allowed_bandcamp_host( $host ) ) {
			return self::resolve_bandcamp( $url );
		}

		return new WP_Error(
			'unsupported_source',
			__( 'Only Spotify and Bandcamp URLs are supported.', 'hs-featured-audio' )
		);
	}

	/**
	 * Bandcamp custom domains are intentionally not supported here.
	 *
	 * Fetching arbitrary user-provided hosts to inspect their HTML introduces a
	 * server-side request forgery risk. We therefore only allow known Bandcamp
	 * hosts before attempting the remote fetch required for embed resolution.
	 *
	 * @param string $host Hostname.
	 * @return bool
	 */
	private static function is_allowed_bandcamp_host( $host ) {
		if ( 'bandcamp.com' === $host ) {
			return true;
		}

		return (bool) preg_match( '/(^|\.)bandcamp\.com$/i', $host );
	}

	/**
	 * Spotify: extract type + id from the path.
	 *
	 * Supported: track, album, playlist, artist, show, episode.
	 *
	 * @param string $url Spotify URL.
	 * @return array|WP_Error
	 */
	private static function resolve_spotify( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! $path ) {
			return new WP_Error( 'spotify_parse', __( 'Could not parse Spotify URL.', 'hs-featured-audio' ) );
		}

		// Path examples:
		// /track/7a6D9wPtTDFZs8gvVY7b6t
		// /album/...
		// /playlist/...
		// /episode/...
		// /show/...
		// /artist/...
		if ( ! preg_match( '#/(track|album|playlist|artist|show|episode)/([a-zA-Z0-9]+)(?:/|\?|$)#', $path, $m ) ) {
			return new WP_Error( 'spotify_unsupported', __( 'Unsupported Spotify URL type.', 'hs-featured-audio' ) );
		}

		$type = $m[1];
		$id   = $m[2];

		$embed_src = sprintf(
			'https://open.spotify.com/embed/%s/%s',
			rawurlencode( $type ),
			rawurlencode( $id )
		);

		return array(
			'source'    => 'spotify',
			'type'      => $type,
			'id'        => $id,
			'album_id'  => '',
			'embed_src' => $embed_src,
			'original'  => $url,
		);
	}

	/**
	 * Bandcamp: fetch the page and read bc-page-properties meta.
	 *
	 * @param string $url Bandcamp (or custom domain) URL.
	 * @return array|WP_Error
	 */
	private static function resolve_bandcamp( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( ! self::is_allowed_bandcamp_host( $host ) ) {
			return new WP_Error(
				'bandcamp_unsupported_host',
				__( 'Only Bandcamp URLs are supported for embed resolution.', 'hs-featured-audio' )
			);
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 12,
				'user-agent' => 'HS-Featured-Audio/' . HS_FEATURED_AUDIO_VERSION . '; ' . home_url(),
				'headers'    => array(
					'Accept' => 'text/html',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error(
				'bandcamp_http',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Bandcamp returned HTTP %d.', 'hs-featured-audio' ),
					$code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );

		if ( empty( $body ) ) {
			return new WP_Error( 'bandcamp_empty', __( 'Empty response from Bandcamp.', 'hs-featured-audio' ) );
		}

		// Primary source: <meta name="bc-page-properties" content="{...}">
		$item_type = null;
		$item_id   = null;

		if ( preg_match(
			'/<meta\s+name=["\']bc-page-properties["\']\s+content=["\'](\{.*?\})["\']/is',
			$body,
			$meta_match
		) ) {
			$json = html_entity_decode( $meta_match[1], ENT_QUOTES | ENT_HTML5 );
			$data = json_decode( $json, true );

			if ( is_array( $data ) ) {
				$item_type = isset( $data['item_type'] ) ? $data['item_type'] : null;
				$item_id   = isset( $data['item_id'] ) ? (string) $data['item_id'] : null;
			}
		}

		// Fallback: look for data-tralbum / similar attributes if meta is missing.
		if ( ! $item_id && preg_match( '/data-tralbumid=["\'](\d+)["\']/', $body, $m ) ) {
			$item_id = $m[1];
		}

		if ( ! $item_id ) {
			return new WP_Error(
				'bandcamp_ids',
				__( 'Could not extract Bandcamp item ID from the page.', 'hs-featured-audio' )
			);
		}

		// item_type: 'a' = album, 't' = track (Bandcamp convention).
		$type = ( 'a' === $item_type ) ? 'album' : 'track';

		// For tracks that belong to an album we also try to grab the album id
		// so the small player can reference both (better UX).
		$album_id = '';
		if ( 'track' === $type ) {
			if ( preg_match( '/"album_id"\s*:\s*(\d+)/', $body, $am ) ) {
				$album_id = $am[1];
			} elseif ( preg_match( '/album=(\d+)/', $body, $am ) ) {
				$album_id = $am[1];
			}
		}

		// Build smallest embed.
		// size=small → ~42 px height.
		$parts = array();
		if ( $album_id ) {
			$parts[] = 'album=' . $album_id;
			$parts[] = 'track=' . $item_id;
		} else {
			$parts[] = $type . '=' . $item_id;
		}
		$parts[] = 'size=small';
		$parts[] = 'bgcol=333333';
		$parts[] = 'linkcol=e6945a';
		$parts[] = 'transparent=true';

		$embed_src = 'https://bandcamp.com/EmbeddedPlayer/' . implode( '/', $parts ) . '/';

		return array(
			'source'    => 'bandcamp',
			'type'      => $type,
			'id'        => $item_id,
			'album_id'  => $album_id,
			'embed_src' => $embed_src,
			'original'  => $url,
		);
	}

	/**
	 * Build the final iframe HTML from resolved data.
	 *
	 * @param array $data Resolved data from resolve().
	 * @return string Empty string on failure.
	 */
	public static function build_iframe( array $data ) {
		if ( empty( $data['embed_src'] ) || empty( $data['source'] ) ) {
			return '';
		}

		$src = esc_url( $data['embed_src'] );

		if ( 'spotify' === $data['source'] ) {
			// Compact player height.
			$height = 152;
			return sprintf(
				'<iframe style="border-radius:12px" src="%s" width="100%%" height="%d" frameBorder="0" allowfullscreen="" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="lazy" title="%s"></iframe>',
				$src,
				$height,
				esc_attr__( 'Spotify player', 'hs-featured-audio' )
			);
		}

		if ( 'bandcamp' === $data['source'] ) {
			// size=small is ~42 px.
			$height = 42;
			return sprintf(
				'<iframe style="border: 0; width: 100%%; height: %dpx;" src="%s" seamless loading="lazy" title="%s"></iframe>',
				$height,
				$src,
				esc_attr__( 'Bandcamp player', 'hs-featured-audio' )
			);
		}

		return '';
	}
}
