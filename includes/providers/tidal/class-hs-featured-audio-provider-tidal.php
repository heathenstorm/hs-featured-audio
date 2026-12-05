<?php
/**
 * Tidal provider.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Provider_Tidal
 */
class HS_Featured_Audio_Provider_Tidal extends HS_Featured_Audio_Provider {

	protected $source = 'tidal';

	/**
	 * {@inheritdoc}
	 */
	public function supports_host( $host ) {
		return self::is_allowed_host( $host, 'tidal.com' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function resolve( $url ) {
		if ( ! self::is_valid_tidal_url( $url ) ) {
			return new WP_Error(
				'tidal_invalid_url',
				__( 'Tidal URLs must use HTTPS and a Tidal host.', 'hs-featured-audio' )
			);
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );
		if ( ! $path ) {
			return new WP_Error( 'tidal_unsupported_url', __( 'Unsupported Tidal URL type.', 'hs-featured-audio' ) );
		}

		$album_id = '';
		if ( preg_match( '#^/album/([0-9]+)/track/([0-9]+)(?:/|$)#', $path, $matches ) ) {
			$type     = 'track';
			$album_id = $matches[1];
			$id       = $matches[2];
		} elseif ( preg_match( '#^/(track|album)/([0-9]+)(?:/|$)#', $path, $matches ) ) {
			$type = $matches[1];
			$id   = $matches[2];
		} else {
			return new WP_Error( 'tidal_unsupported_url', __( 'Unsupported Tidal URL type.', 'hs-featured-audio' ) );
		}

		return array(
			'source'   => 'tidal',
			'type'     => $type,
			'id'       => $id,
			'album_id' => $album_id,
			'original' => sprintf( 'https://tidal.com/%s/%s', $type, $id ),
		);
	}

	/**
	 * Whether a URL is a secure Tidal URL without explicit ports or credentials.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	private static function is_valid_tidal_url( $url ) {
		$host = self::get_secure_url_host( $url );
		return false !== $host && self::is_allowed_host( $host, 'tidal.com' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function build_embed_src( array $data ) {
		$type = isset( $data['type'] ) ? $data['type'] : '';
		$id   = isset( $data['id'] ) ? (string) $data['id'] : '';

		if (
			empty( $data['source'] )
			|| $this->source !== $data['source']
			|| ! in_array( $type, array( 'track', 'album' ), true )
			|| ! preg_match( '/^[0-9]+$/', $id )
		) {
			return '';
		}

		return sprintf(
			'https://embed.tidal.com/%s/%s',
			'track' === $type ? 'tracks' : 'albums',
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

		$height = 'track' === $data['type'] ? 120 : 352;

		return sprintf(
			'<iframe title="%s" src="%s" style="color-scheme: dark" width="100%%" height="%d" frameBorder="0" allow="autoplay; encrypted-media; fullscreen; clipboard-write" loading="lazy"></iframe>',
			esc_attr__( 'Tidal player', 'hs-featured-audio' ),
			esc_url( $src ),
			$height
		);
	}
}
