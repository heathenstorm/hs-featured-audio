<?php
/**
 * Standalone tests for the Spotify provider.
 *
 * Run with: php tests/run-spotify-provider.php
 */

define( 'ABSPATH', __DIR__ . '/' );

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

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function wp_safe_remote_get( $url, $args ) {
	$GLOBALS['spotify_requests'][] = array(
		'url'  => $url,
		'args' => $args,
	);

	if ( empty( $GLOBALS['spotify_responses'] ) ) {
		throw new RuntimeException( 'Unexpected HTTP request.' );
	}

	return array_shift( $GLOBALS['spotify_responses'] );
}

function wp_remote_retrieve_response_code( $response ) {
	return $response['code'];
}

function wp_remote_retrieve_header( $response, $header ) {
	$headers = array_change_key_case( $response['headers'], CASE_LOWER );
	return isset( $headers[ strtolower( $header ) ] ) ? $headers[ strtolower( $header ) ] : '';
}

require_once __DIR__ . '/../includes/providers/class-hs-featured-audio-provider.php';
require_once __DIR__ . '/../includes/providers/spotify/class-hs-featured-audio-provider-spotify.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $message . ' Expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . '.' );
	}
}

$provider = new HS_Featured_Audio_Provider_Spotify();
$id       = '1lvQfePORS3b0ViVnvslyC';

foreach ( array( 'track', 'album', 'playlist', 'artist', 'show', 'episode' ) as $type ) {
	$canonical_url = sprintf( 'https://open.spotify.com/%s/%s', $type, $id );

	foreach (
		array(
			$canonical_url,
			sprintf( 'https://open.spotify.com/embed/%s/%s?utm_source=test', $type, $id ),
			sprintf( 'https://open.spotify.com/intl-en/%s/%s?si=test', $type, $id ),
		) as $url
	) {
		$result = $provider->resolve( $url );
		assert_same( false, is_wp_error( $result ), 'A supported Spotify URL should resolve.' );
		assert_same( $type, $result['type'], 'The Spotify item type should be retained.' );
		assert_same( $id, $result['id'], 'The Spotify item ID should be retained.' );
		assert_same( $canonical_url, $result['original'], 'The Spotify URL should normalize to the canonical URL.' );
		assert_same(
			sprintf( 'https://open.spotify.com/embed/%s/%s?theme=0', $type, $id ),
			$provider->build_embed_src( $result ),
			'The Spotify player URL should retain the embed path.'
		);
	}
}

$GLOBALS['spotify_responses'] = array(
	array(
		'code'    => 302,
		'headers' => array( 'Location' => 'https://open.spotify.com/embed/track/' . $id . '?si=test' ),
	),
);
$GLOBALS['spotify_requests'] = array();
$short_result                 = $provider->resolve( 'https://spotify.link/example' );
assert_same( false, is_wp_error( $short_result ), 'A Spotify short link should resolve.' );
assert_same( 'https://open.spotify.com/track/' . $id, $short_result['original'], 'A Spotify short link should normalize to the canonical URL.' );
assert_same( 1, count( $GLOBALS['spotify_requests'] ), 'The Spotify short link should be followed once.' );

echo "Spotify provider tests passed.\n";
