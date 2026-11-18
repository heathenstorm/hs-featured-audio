<?php
/**
 * Standalone tests for the Bandcamp provider.
 *
 * Run with: php tests/run-bandcamp-provider.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'HS_FEATURED_AUDIO_VERSION', '0.1.5' );
define( 'MB_IN_BYTES', 1024 * 1024 );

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
	$GLOBALS['bandcamp_requests'][] = array(
		'url'  => $url,
		'args' => $args,
	);

	if ( empty( $GLOBALS['bandcamp_responses'] ) ) {
		throw new RuntimeException( 'Unexpected HTTP request.' );
	}

	return array_shift( $GLOBALS['bandcamp_responses'] );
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

require_once __DIR__ . '/../includes/providers/class-hs-featured-audio-provider.php';
require_once __DIR__ . '/../includes/providers/bandcamp/class-hs-featured-audio-provider-bandcamp.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $message );
	}
}

function set_http_responses( $responses ) {
	$GLOBALS['bandcamp_responses'] = $responses;
	$GLOBALS['bandcamp_requests']  = array();
}

$provider    = new HS_Featured_Audio_Provider_Bandcamp();
$original_url = 'https://bandcamp.com/track/example-track';
$page         = '<meta name="bc-page-properties" content=\'{"item_type":"t","item_id":12345}\'>';

set_http_responses(
	array(
		array(
			'code'    => 302,
			'headers' => array( 'Location' => 'https://artist.bandcamp.com/track/example-track' ),
		),
		array(
			'code'    => 200,
			'headers' => array(),
			'body'    => $page,
		),
	)
);
$result = $provider->resolve( $original_url );
assert_same( false, is_wp_error( $result ), 'A valid Bandcamp redirect should resolve.' );
assert_same( 'track', $result['type'], 'The resolved item should be a track.' );
assert_same( '12345', $result['id'], 'The track ID should be parsed from the Bandcamp page.' );
assert_same( $original_url, $result['original'], 'The original URL should be retained.' );
assert_same( 2, count( $GLOBALS['bandcamp_requests'] ), 'The valid redirect should be followed once.' );
assert_same( 0, $GLOBALS['bandcamp_requests'][0]['args']['redirection'], 'Automatic redirects must be disabled.' );

foreach (
	array(
		'https://example.com/redirected-page',
		'http://artist.bandcamp.com/track/example-track',
		'https://artist.bandcamp.com:8443/track/example-track',
	) as $unsafe_location
) {
	set_http_responses(
		array(
			array(
				'code'    => 302,
				'headers' => array( 'Location' => $unsafe_location ),
			),
		)
	);
	$result = $provider->resolve( $original_url );
	assert_same( true, is_wp_error( $result ), 'An unsafe redirect must be rejected.' );
	assert_same( 'bandcamp_redirect_destination', $result->get_error_code(), 'An unsafe redirect should return the destination error.' );
	assert_same( 1, count( $GLOBALS['bandcamp_requests'] ), 'An unsafe destination must not be requested.' );
}

set_http_responses(
	array_fill(
		0,
		6,
		array(
			'code'    => 302,
			'headers' => array( 'Location' => 'https://bandcamp.com/another-page' ),
		)
	)
);
$result = $provider->resolve( $original_url );
assert_same( true, is_wp_error( $result ), 'Excessive redirects must be rejected.' );
assert_same( 'bandcamp_redirect_limit', $result->get_error_code(), 'The redirect limit should return its specific error.' );
assert_same( 6, count( $GLOBALS['bandcamp_requests'] ), 'The request count should be bounded.' );

echo "Bandcamp provider tests passed.\n";
