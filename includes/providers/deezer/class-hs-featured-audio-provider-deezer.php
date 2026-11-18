<?php
/**
 * Deezer provider.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Provider_Deezer
 */
class HS_Featured_Audio_Provider_Deezer extends HS_Featured_Audio_Provider {

	/**
	 * {@inheritdoc}
	 */
	public function supports_url( $url, $host = '' ) {
		return self::is_allowed_host( strtolower( (string) $host ), 'deezer.com' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function supports_data( array $data ) {
		return ! empty( $data['source'] ) && 'deezer' === $data['source'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function resolve( $url ) {
		$host          = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$is_short_link = self::is_allowed_host( $host, 'link.deezer.com' );

		if ( ! self::is_valid_deezer_url( $url ) ) {
			return new WP_Error(
				'deezer_invalid_url',
				__( 'Deezer URLs must use HTTPS and a Deezer host.', 'hs-featured-audio' )
			);
		}

		if ( $is_short_link ) {
			$url = $this->resolve_short_url( $url );
			if ( is_wp_error( $url ) ) {
				return $url;
			}
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );
		if (
			! $path
			|| ! preg_match( '#/(track|album|playlist)/([0-9]+)(?:/|$)#', $path, $matches )
		) {
			return new WP_Error( 'deezer_unsupported_url', __( 'Unsupported Deezer URL type.', 'hs-featured-audio' ) );
		}

		$type = $matches[1];
		$id   = $matches[2];

		return array(
			'source'   => 'deezer',
			'type'     => $type,
			'id'       => $id,
			'album_id' => '',
			'original' => sprintf( 'https://www.deezer.com/%s/%s', $type, $id ),
		);
	}

	/**
	 * Follow a Deezer short link through validated Deezer-hosted redirects.
	 *
	 * @param string $url Deezer short URL.
	 * @return string|WP_Error Final Deezer URL or an error.
	 */
	private function resolve_short_url( $url ) {
		for ( $redirects = 0; $redirects <= 5; $redirects++ ) {
			if ( ! self::is_valid_deezer_url( $url ) ) {
				return new WP_Error(
					'deezer_redirect_destination',
					__( 'Deezer short links must redirect to a secure Deezer URL.', 'hs-featured-audio' )
				);
			}

			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 8,
					'redirection'         => 0,
					'limit_response_size' => 32768,
					'user-agent'          => 'HS-Featured-Audio/' . HS_FEATURED_AUDIO_VERSION . '; ' . home_url(),
					'headers'             => array( 'Accept' => 'text/html' ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );
			if ( $code >= 200 && $code < 300 ) {
				return $url;
			}

			if ( $code < 300 || $code >= 400 ) {
				return new WP_Error(
					'deezer_short_link_http',
					sprintf(
						/* translators: %d: HTTP status code */
						__( 'Deezer returned HTTP %d while resolving the short link.', 'hs-featured-audio' ),
						$code
					)
				);
			}

			if ( 5 === $redirects ) {
				return new WP_Error(
					'deezer_redirect_limit',
					__( 'Deezer short link exceeded the redirect limit.', 'hs-featured-audio' )
				);
			}

			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( ! is_string( $location ) || '' === trim( $location ) ) {
				return new WP_Error(
					'deezer_redirect_location',
					__( 'Deezer returned a redirect without a destination.', 'hs-featured-audio' )
				);
			}

			$url = WP_Http::make_absolute_url( trim( $location ), $url );
		}

		return new WP_Error(
			'deezer_redirect_limit',
			__( 'Deezer short link exceeded the redirect limit.', 'hs-featured-audio' )
		);
	}

	/**
	 * Whether a URL is a secure Deezer URL without explicit ports or credentials.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	private static function is_valid_deezer_url( $url ) {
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

		return self::is_allowed_host( strtolower( $parts['host'] ), 'deezer.com' );
	}

	/**
	 * Check whether a hostname is a domain or subdomain of Deezer.
	 *
	 * @param string $host   Hostname.
	 * @param string $domain Deezer domain.
	 * @return bool
	 */
	private static function is_allowed_host( $host, $domain ) {
		return $domain === $host || (bool) preg_match( '/\.' . preg_quote( $domain, '/' ) . '$/i', $host );
	}

	/**
	 * {@inheritdoc}
	 */
	public function build_embed_src( array $data ) {
		$type = isset( $data['type'] ) ? $data['type'] : '';
		$id   = isset( $data['id'] ) ? (string) $data['id'] : '';

		if (
			empty( $data['source'] )
			|| 'deezer' !== $data['source']
			|| ! in_array( $type, array( 'track', 'album', 'playlist' ), true )
			|| ! preg_match( '/^[0-9]+$/', $id )
		) {
			return '';
		}

		return sprintf(
			'https://widget.deezer.com/widget/dark/%s/%s',
			rawurlencode( $type ),
			rawurlencode( $id )
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function build_iframe( array $data ) {
		$src = $this->build_embed_src( $data );
		if ( '' === $src ) {
			return '';
		}
		$height = 300;

		return sprintf(
			'<iframe title="%s" src="%s" width="100%%" height="%d" frameBorder="0" allowtransparency="true" allow="encrypted-media; clipboard-write" loading="lazy"></iframe>',
			esc_attr__( 'Deezer player', 'hs-featured-audio' ),
			esc_url( $src ),
			$height
		);
	}
}
