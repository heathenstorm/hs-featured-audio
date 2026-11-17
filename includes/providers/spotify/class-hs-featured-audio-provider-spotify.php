<?php
/**
 * Spotify provider.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Provider_Spotify
 */
class HS_Featured_Audio_Provider_Spotify extends HS_Featured_Audio_Provider {

	/**
	 * {@inheritdoc}
	 */
	public function supports_url( $url, $host = '' ) {
		$host = strtolower( (string) $host );
		return self::is_allowed_host( $host, 'spotify.com' )
			|| self::is_allowed_host( $host, 'spotify.link' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function supports_data( array $data ) {
		return ! empty( $data['source'] ) && 'spotify' === $data['source'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function resolve( $url ) {
		$original_url = $url;
		$host         = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$is_short_link = self::is_allowed_host( $host, 'spotify.link' );

		if ( $is_short_link ) {
			$url = $this->resolve_short_url( $url );
			if ( is_wp_error( $url ) ) {
				return $url;
			}
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! $path ) {
			return new WP_Error( 'spotify_parse', __( 'Could not parse Spotify URL.', 'hs-featured-audio' ) );
		}

		if ( ! preg_match( '#/(track|album|playlist|artist|show|episode)/([a-zA-Z0-9]+)(?:/|\?|$)#', $path, $m ) ) {
			return new WP_Error( 'spotify_unsupported', __( 'Unsupported Spotify URL type.', 'hs-featured-audio' ) );
		}

		$type = $m[1];
		$id   = $m[2];

		$resolved_url = $is_short_link
			? sprintf( 'https://open.spotify.com/%s/%s', $type, $id )
			: $original_url;

		return array(
			'source'   => 'spotify',
			'type'     => $type,
			'id'       => $id,
			'album_id' => '',
			'original' => $resolved_url,
		);
	}

	/**
	 * Follow a Spotify short link through a limited, validated redirect chain.
	 *
	 * @param string $url Spotify short URL.
	 * @return string|WP_Error Final Spotify URL or an error.
	 */
	private function resolve_short_url( $url ) {
		for ( $redirects = 0; $redirects < 5; $redirects++ ) {
			if ( ! self::is_valid_short_link_url( $url ) ) {
				return new WP_Error(
					'spotify_short_link_destination',
					__( 'Spotify short links must redirect to a secure Spotify URL.', 'hs-featured-audio' )
				);
			}

			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 8,
					'redirection'         => 0,
					'limit_response_size' => 32768,
					'headers'             => array( 'Accept' => 'text/html' ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );
			if ( $code >= 200 && $code < 300 ) {
				$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				if ( self::is_allowed_host( $host, 'spotify.app.link' ) ) {
					$destination = self::get_spotify_destination_from_html( wp_remote_retrieve_body( $response ) );
					if ( is_wp_error( $destination ) ) {
						return $destination;
					}
					return $destination;
				}

				return new WP_Error(
					'spotify_short_link_redirect',
					__( 'Spotify short link did not redirect to a supported URL.', 'hs-featured-audio' )
				);
			}

			if ( $code < 300 || $code >= 400 ) {
				return new WP_Error(
					'spotify_short_link_redirect',
					__( 'Spotify short link did not redirect to a supported URL.', 'hs-featured-audio' )
				);
			}

			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( ! is_string( $location ) || '' === trim( $location ) ) {
				return new WP_Error(
					'spotify_short_link_location',
					__( 'Spotify short link returned no redirect destination.', 'hs-featured-audio' )
				);
			}

			$next_url = WP_Http::make_absolute_url( trim( $location ), $url );
			if ( ! self::is_valid_short_link_url( $next_url ) ) {
				return new WP_Error(
					'spotify_short_link_destination',
					__( 'Spotify short links must redirect to a secure Spotify URL.', 'hs-featured-audio' )
				);
			}

			$next_host = strtolower( (string) wp_parse_url( $next_url, PHP_URL_HOST ) );
			if ( self::is_allowed_host( $next_host, 'spotify.com' ) ) {
				return $next_url;
			}

			$url = $next_url;
		}

		return new WP_Error(
			'spotify_short_link_redirect_limit',
			__( 'Spotify short link exceeded the redirect limit.', 'hs-featured-audio' )
		);
	}

	/**
	 * Extract the Spotify web URL from Spotify's app-link landing page.
	 *
	 * @param string $html App-link response body.
	 * @return string|WP_Error Spotify destination or an error.
	 */
	private static function get_spotify_destination_from_html( $html ) {
		$processor = new WP_HTML_Tag_Processor( $html );

		while ( $processor->next_tag( 'A' ) ) {
			$href = $processor->get_attribute( 'href' );
			if ( ! is_string( $href ) || ! self::is_valid_short_link_url( $href ) ) {
				continue;
			}

			$host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
			if ( self::is_allowed_host( $host, 'spotify.com' ) ) {
				return $href;
			}
		}

		return new WP_Error(
			'spotify_short_link_destination',
			__( 'Could not find a Spotify URL in the short-link response.', 'hs-featured-audio' )
		);
	}

	/**
	 * Check that a short-link request or redirect targets an allowed HTTPS host.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	private static function is_valid_short_link_url( $url ) {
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

		$host = strtolower( $parts['host'] );
		return self::is_allowed_host( $host, 'spotify.link' )
			|| self::is_allowed_host( $host, 'spotify.app.link' )
			|| self::is_allowed_host( $host, 'spotify.com' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function build_embed_src( array $data ) {
		if ( empty( $data['source'] ) || 'spotify' !== $data['source'] ) {
			return '';
		}

		if ( empty( $data['type'] ) || empty( $data['id'] ) ) {
			return '';
		}

		return sprintf(
			'https://open.spotify.com/embed/%s/%s',
			rawurlencode( $data['type'] ),
			rawurlencode( $data['id'] )
		);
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
		$height = 152;

		return sprintf(
			'<iframe style="border-radius:12px" src="%s" width="100%%" height="%d" frameBorder="0" allowfullscreen="" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="lazy" title="%s"></iframe>',
			$src,
			$height,
			esc_attr__( 'Spotify player', 'hs-featured-audio' )
		);
	}

	/**
	 * Check whether a hostname is a domain or subdomain of a Spotify host.
	 *
	 * @param string $host   Hostname.
	 * @param string $domain Spotify domain.
	 * @return bool
	 */
	private static function is_allowed_host( $host, $domain ) {
		return $domain === $host || (bool) preg_match( '/\.' . preg_quote( $domain, '/' ) . '$/i', $host );
	}
}
