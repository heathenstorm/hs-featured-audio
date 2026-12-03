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
	 * Provider source identifier.
	 *
	 * @var string
	 */
	protected $source = '';

	/**
	 * Whether the provider handles the supplied URL.
	 *
	 * @param string $host Hostname extracted from the URL.
	 * @return bool
	 */
	public abstract function supports_host( $host );

	/**
	 * Whether the provider handles resolved payload data.
	 *
	 * @param array $data Resolved metadata.
	 * @return bool
	 */
	public function supports_data( array $data ) {
		return ! empty( $data['source'] ) && $this->source === $data['source'];
	}

	/**
	 * Return the hostname of a valid HTTPS URL without a port or credentials.
	 *
	 * @param string $url URL to validate.
	 * @return string|false Lowercase hostname or false when invalid.
	 */
	protected static function get_secure_url_host( $url ) {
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

		return strtolower( $parts['host'] );
	}

	/**
	 * Check whether a hostname is a domain or subdomain of the supplied domain.
	 *
	 * @param string $host   Hostname.
	 * @param string $domain Allowed domain.
	 * @return bool
	 */
	protected static function is_allowed_host( $host, $domain ) {
		$host   = strtolower( (string) $host );
		$domain = strtolower( (string) $domain );

		return '' !== $host
			&& ( $domain === $host || (bool) preg_match( '/\.' . preg_quote( $domain, '/' ) . '$/', $host ) );
	}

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
