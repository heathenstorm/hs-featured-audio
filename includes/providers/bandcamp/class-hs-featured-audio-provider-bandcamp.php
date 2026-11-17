<?php
/**
 * Bandcamp provider.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Provider_Bandcamp
 */
class HS_Featured_Audio_Provider_Bandcamp extends HS_Featured_Audio_Provider {

	/**
	 * {@inheritdoc}
	 */
	public function supports_url( $url, $host = '' ) {
		$host = strtolower( (string) $host );
		return self::is_allowed_bandcamp_host( $host );
	}

	/**
	 * {@inheritdoc}
	 */
	public function supports_data( array $data ) {
		return ! empty( $data['source'] ) && 'bandcamp' === $data['source'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function resolve( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( ! self::is_allowed_bandcamp_host( $host ) ) {
			return new WP_Error(
				'bandcamp_unsupported_host',
				__( 'Only Bandcamp URLs are supported for embed resolution.', 'hs-featured-audio' )
			);
		}

		if ( ! self::is_valid_bandcamp_url( $url ) ) {
			return new WP_Error(
				'bandcamp_invalid_url',
				__( 'Bandcamp URLs must use HTTPS and cannot include a port or credentials.', 'hs-featured-audio' )
			);
		}

		$response = $this->fetch_bandcamp_page( $url );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = wp_remote_retrieve_body( $response );
		if ( empty( $body ) ) {
			return new WP_Error( 'bandcamp_empty', __( 'Empty response from Bandcamp.', 'hs-featured-audio' ) );
		}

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

		if ( ! $item_id && preg_match( '/data-tralbumid=["\'](\d+)["\']/', $body, $m ) ) {
			$item_id = $m[1];
		}

		if ( ! $item_id ) {
			return new WP_Error(
				'bandcamp_ids',
				__( 'Could not extract Bandcamp item ID from the page.', 'hs-featured-audio' )
			);
		}

		$type = ( 'a' === $item_type ) ? 'album' : 'track';

		$album_id = '';
		if ( 'track' === $type ) {
			if ( preg_match( '/"album_id"\s*:\s*(\d+)/', $body, $am ) ) {
				$album_id = $am[1];
			} elseif ( preg_match( '/album=(\d+)/', $body, $am ) ) {
				$album_id = $am[1];
			}
		}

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

		return array(
			'source'   => 'bandcamp',
			'type'     => $type,
			'id'       => $item_id,
			'album_id' => $album_id,
			'original' => $url,
		);
	}

	/**
	 * Fetch a Bandcamp page while validating each redirect destination.
	 *
	 * @param string $url Bandcamp page URL.
	 * @return array|WP_Error HTTP response or an error.
	 */
	private function fetch_bandcamp_page( $url ) {
		for ( $redirects = 0; $redirects <= 5; $redirects++ ) {
			if ( ! self::is_valid_bandcamp_url( $url ) ) {
				return new WP_Error(
					'bandcamp_redirect_destination',
					__( 'Bandcamp redirects must use HTTPS and remain on a Bandcamp host.', 'hs-featured-audio' )
				);
			}

			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 12,
					'redirection'         => 0,
					'limit_response_size' => 2 * MB_IN_BYTES,
					'user-agent'          => 'HS-Featured-Audio/' . HS_FEATURED_AUDIO_VERSION . '; ' . home_url(),
					'headers'             => array(
						'Accept' => 'text/html',
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );
			if ( $code >= 200 && $code < 300 ) {
				return $response;
			}

			if ( $code < 300 || $code >= 400 ) {
				return new WP_Error(
					'bandcamp_http',
					sprintf(
						/* translators: %d: HTTP status code */
						__( 'Bandcamp returned HTTP %d.', 'hs-featured-audio' ),
						$code
					)
				);
			}

			if ( 5 === $redirects ) {
				return new WP_Error(
					'bandcamp_redirect_limit',
					__( 'Bandcamp page exceeded the redirect limit.', 'hs-featured-audio' )
				);
			}

			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( ! is_string( $location ) || '' === trim( $location ) ) {
				return new WP_Error(
					'bandcamp_redirect_location',
					__( 'Bandcamp returned a redirect without a destination.', 'hs-featured-audio' )
				);
			}

			$url = WP_Http::make_absolute_url( trim( $location ), $url );
		}

		return new WP_Error(
			'bandcamp_redirect_limit',
			__( 'Bandcamp page exceeded the redirect limit.', 'hs-featured-audio' )
		);
	}

	/**
	 * Check that a URL uses HTTPS and a Bandcamp host without URL credentials or ports.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	private static function is_valid_bandcamp_url( $url ) {
		$parts = wp_parse_url( $url );
		if (
			! is_array( $parts )
			|| empty( $parts['scheme'] )
			|| 'https' !== strtolower( $parts['scheme'] )
			|| empty( $parts['host'] )
			|| isset( $parts['port'] )
			|| isset( $parts['user'] )
			|| isset( $parts['pass'] )
		) {
			return false;
		}

		return self::is_allowed_bandcamp_host( strtolower( $parts['host'] ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function build_embed_src( array $data ) {
		if ( empty( $data['source'] ) || 'bandcamp' !== $data['source'] ) {
			return '';
		}

		$id       = ! empty( $data['id'] ) ? (string) $data['id'] : '';
		$type     = ! empty( $data['type'] ) ? (string) $data['type'] : 'track';
		$album_id = ! empty( $data['album_id'] ) ? (string) $data['album_id'] : '';

		if ( '' === $id ) {
			return '';
		}

		$parts = array();
		if ( $album_id ) {
			$parts[] = 'album=' . $album_id;
			$parts[] = 'track=' . $id;
		} else {
			$parts[] = $type . '=' . $id;
		}
		$parts[] = 'size=small';
		$parts[] = 'bgcol=333333';
		$parts[] = 'linkcol=e6945a';
		$parts[] = 'transparent=true';

		return 'https://bandcamp.com/EmbeddedPlayer/' . implode( '/', $parts ) . '/';
	}

	/**
	 * {@inheritdoc}
	 */
	public function build_iframe( array $data ) {
		$src = $this->build_embed_src( $data );
		if ( empty( $src ) ) {
			return '';
		}

		$src    = esc_url( $src );
		$height = 42;

		return sprintf(
			'<iframe style="border: 0; width: 100%%; height: %dpx;" src="%s" seamless loading="lazy" title="%s"></iframe>',
			$height,
			$src,
			esc_attr__( 'Bandcamp player', 'hs-featured-audio' )
		);
	}

	/**
	 * Only allow Bandcamp hosts to be fetched.
	 *
	 * @param string $host Hostname.
	 * @return bool
	 */
	private static function is_allowed_bandcamp_host( $host ) {
		if ( '' === $host ) {
			return false;
		}

		if ( 'bandcamp.com' === $host ) {
			return true;
		}

		return (bool) preg_match( '/(^|\.)bandcamp\.com$/i', $host );
	}
}
