<?php
/**
 * Standalone tests for the Deezer provider.
 *
 * Run with: php tests/run-deezer-provider.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'HS_FEATURED_AUDIO_VERSION', '0.1.5' );

class WP_Error {
	private $code;

	public function __construct( $code, $message = '' ) {
		$this->code = $code;
	}

	public function get_error_code() {
		return $this->code;
	}
}

class WP_Http {
	public static function make_absolute_url( $url, $base ) {
		if ( false !== strpos( $url, '://' ) ) {
			return $url;
		}

		$base_parts = parse_url( $base );
		$origin     = $base_parts['scheme'] . '://' . $base_parts['host'];

		return ( 0 === strpos( $url, '/' ) )
			? $origin . $url
			: $origin . dirname( $base_parts['path'] ) . '/' . $url;
	}
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function __( $message ) {
	return $message;
}

function home_url() {
	return 'https://example.test';
}

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function wp_safe_remote_get( $url, $args ) {
	$GLOBALS['deezer_requests'][] = array(
		'url'  => $url,
		'args' => $args,
	);

	if ( empty( $GLOBALS['deezer_responses'] ) ) {
		throw new RuntimeException( 'Unexpected HTTP request.' );
	}

	return array_shift( $GLOBALS['deezer_responses'] );
}

function wp_remote_retrieve_response_code( $response ) {
	return $response['code'];
}

function wp_remote_retrieve_header( $response, $header ) {
	$headers = array_change_key_case( $response['headers'], CASE_LOWER );
	return isset( $headers[ strtolower( $header ) ] ) ? $headers[ strtolower( $header ) ] : '';
}

function wp_remote_retrieve_body( $response ) {
	return isset( $response['body'] ) ? $response['body'] : '';
}

function esc_attr__( $text ) {
	return $text;
}

function esc_url( $url ) {
	return $url;
}

require_once __DIR__ . '/../includes/providers/class-hs-featured-audio-provider.php';
require_once __DIR__ . '/../includes/providers/deezer/class-hs-featured-audio-provider-deezer.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $message );
	}
}

function set_http_responses( $responses ) {
	$GLOBALS['deezer_responses'] = $responses;
	$GLOBALS['deezer_requests']  = array();
}

$provider       = new HS_Featured_Audio_Provider_Deezer();
$canonical_url  = 'https://www.deezer.com/track/3571246431';
$direct_url     = 'https://www.deezer.com/en/track/3571246431';
$short_url      = 'https://link.deezer.com/s/34YSLs0wKL80hZGAWphbT';
set_http_responses( array() );
$direct_result  = $provider->resolve( $direct_url );

assert_same( false, is_wp_error( $direct_result ), 'The direct Deezer track URL should resolve.' );
assert_same( 'deezer', $direct_result['source'], 'The source should be Deezer.' );
assert_same( 'track', $direct_result['type'], 'The resolved item should be a track.' );
assert_same( '3571246431', $direct_result['id'], 'The track ID should be parsed.' );
assert_same( $canonical_url, $direct_result['original'], 'The direct URL should normalize to the canonical URL.' );
assert_same( 0, count( $GLOBALS['deezer_requests'] ), 'Direct URLs should not require a remote lookup.' );
assert_same(
	'https://widget.deezer.com/widget/dark/track/3571246431',
	$provider->build_embed_src( $direct_result ),
	'The track should produce the Deezer widget URL.'
);
assert_same(
	'<iframe title="Deezer player" src="https://widget.deezer.com/widget/dark/track/3571246431" width="100%" height="300" frameBorder="0" allowtransparency="true" allow="encrypted-media; clipboard-write" loading="lazy"></iframe>',
	$provider->build_iframe( $direct_result ),
	'The track should render as a Deezer widget iframe.'
);

set_http_responses(
	array(
		array(
			'code'    => 301,
			'headers' => array( 'Location' => 'https://link.deezer.com/?dest=https%3A%2F%2Fwww.deezer.com%2Ftrack%2F3571246431' ),
		),
		array(
			'code'    => 301,
			'headers' => array( 'Location' => 'https://www.deezer.com/track/3571246431?host=0' ),
		),
		array(
			'code'    => 301,
			'headers' => array( 'Location' => 'https://www.deezer.com/en/track/3571246431?host=0' ),
		),
		array(
			'code'    => 200,
			'headers' => array(),
			'body'    => '',
		),
	)
);
$short_result = $provider->resolve( $short_url );
assert_same( false, is_wp_error( $short_result ), 'The Deezer short URL should resolve.' );
assert_same( $canonical_url, $short_result['original'], 'The short URL should normalize to the canonical URL.' );
assert_same( 4, count( $GLOBALS['deezer_requests'] ), 'All Deezer redirects should be followed.' );
foreach ( $GLOBALS['deezer_requests'] as $request ) {
	assert_same( 0, $request['args']['redirection'], 'Automatic redirects must be disabled.' );
}

set_http_responses(
	array(
		array(
			'code'    => 301,
			'headers' => array( 'Location' => 'https://example.com/redirected-page' ),
		),
	)
);
$result = $provider->resolve( $short_url );
assert_same( true, is_wp_error( $result ), 'An off-site short-link redirect must be rejected.' );
assert_same( 'deezer_redirect_destination', $result->get_error_code(), 'The unsafe redirect should return the destination error.' );
assert_same( 1, count( $GLOBALS['deezer_requests'] ), 'The off-site destination must not be requested.' );

echo "Deezer provider tests passed.\n";
