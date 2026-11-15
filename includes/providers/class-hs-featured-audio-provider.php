<?php
/**
 * Base provider contract for audio services.
 *
 * @package HS_Featured_Audio
 */

defined( 'ABSPATH' ) || exit;

/**
 * HS_Featured_Audio_Provider
 */
abstract class HS_Featured_Audio_Provider {

	/**
	 * Whether the provider handles the supplied URL.
	 *
	 * @param string $url  URL being resolved.
	 * @param string $host Hostname extracted from the URL.
	 * @return bool
	 */
	public abstract function supports_url( $url, $host = '' );

	/**
	 * Whether the provider handles resolved payload data.
	 *
	 * @param array $data Resolved metadata.
	 * @return bool
	 */
	public abstract function supports_data( array $data );

	/**
	 * Resolve a URL into embed metadata.
	 *
	 * @param string $url URL to resolve.
	 * @return array|WP_Error
	 */
	public abstract function resolve( $url );

	/**
	 * Build the embed-src URL for a resolved payload.
	 *
	 * @param array $data Resolved data.
	 * @return string
	 */
	public abstract function build_embed_src( array $data );

	/**
	 * Build final iframe HTML for a resolved payload.
	 *
	 * @param array $data Resolved data.
	 * @return string
	 */
	public abstract function build_iframe( array $data );
}
