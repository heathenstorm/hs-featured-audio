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
		return false !== strpos( $host, 'spotify.com' ) || false !== strpos( $host, 'spotify.link' );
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
		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! $path ) {
			return new WP_Error( 'spotify_parse', __( 'Could not parse Spotify URL.', 'hs-featured-audio' ) );
		}

		if ( ! preg_match( '#/(track|album|playlist|artist|show|episode)/([a-zA-Z0-9]+)(?:/|\?|$)#', $path, $m ) ) {
			return new WP_Error( 'spotify_unsupported', __( 'Unsupported Spotify URL type.', 'hs-featured-audio' ) );
		}

		$type = $m[1];
		$id   = $m[2];

		return array(
			'source'   => 'spotify',
			'type'     => $type,
			'id'       => $id,
			'album_id' => '',
			'original' => $url,
		);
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
}
