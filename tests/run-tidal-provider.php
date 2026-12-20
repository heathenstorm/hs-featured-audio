<?php
/**
 * Standalone tests for the Tidal provider.
 *
 * Run with: php tests/run-tidal-provider.php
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

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function __( $message ) {
	return $message;
}

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function esc_attr__( $text ) {
	return $text;
}

function esc_url( $url ) {
	return $url;
}

require_once __DIR__ . '/../includes/providers/class-hs-featured-audio-provider.php';
require_once __DIR__ . '/../includes/providers/tidal/class-hs-featured-audio-provider-tidal.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $message . ' Expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . '.' );
	}
}

$provider       = new HS_Featured_Audio_Provider_Tidal();
$album_track_url = 'https://tidal.com/album/462742934/track/462742947';
$short_url       = 'https://tidal.com/track/462742947/u';
$canonical_url   = 'https://tidal.com/track/462742947';

$album_track = $provider->resolve( $album_track_url );
assert_same( false, is_wp_error( $album_track ), 'The album track URL should resolve.' );
assert_same( 'tidal', $album_track['source'], 'The source should be Tidal.' );
assert_same( 'track', $album_track['type'], 'The nested album URL should resolve to a track.' );
assert_same( '462742947', $album_track['id'], 'The track ID should be parsed.' );
assert_same( '462742934', $album_track['album_id'], 'The album ID should be retained.' );
assert_same( $canonical_url, $album_track['original'], 'The album track URL should normalize to the track URL.' );

$short_track = $provider->resolve( $short_url );
assert_same( false, is_wp_error( $short_track ), 'The Tidal /u URL should resolve.' );
assert_same( $canonical_url, $short_track['original'], 'The /u URL should normalize to the canonical track URL.' );

$album = $provider->resolve( 'https://tidal.com/album/462742934' );
assert_same( false, is_wp_error( $album ), 'The Tidal album URL should resolve.' );
assert_same( 'album', $album['type'], 'The standalone URL should resolve to an album.' );
assert_same(
	'https://embed.tidal.com/albums/462742934',
	$provider->build_embed_src( $album ),
	'The album should produce the Tidal embed URL.'
);

assert_same(
	'https://embed.tidal.com/tracks/462742947',
	$provider->build_embed_src( $short_track ),
	'The track should produce the Tidal embed URL.'
);
assert_same(
	'<iframe title="Tidal player" src="https://embed.tidal.com/tracks/462742947" style="color-scheme: dark" width="100%" height="128" frameBorder="0" allow="autoplay; encrypted-media; fullscreen; clipboard-write" loading="lazy"></iframe>',
	$provider->build_iframe( $short_track ),
	'The track should render as a horizontal Tidal iframe.'
);
assert_same(
	'<iframe title="Tidal player" src="https://embed.tidal.com/albums/462742934" style="color-scheme: dark" width="100%" height="352" frameBorder="0" allow="autoplay; encrypted-media; fullscreen; clipboard-write" loading="lazy"></iframe>',
	$provider->build_iframe( $album ),
	'The album should retain the taller Tidal iframe for its track list.'
);

assert_same(
	true,
	is_wp_error( $provider->resolve( 'http://tidal.com/track/462742947' ) ),
	'Insecure Tidal URLs must be rejected.'
);
assert_same(
	true,
	is_wp_error( $provider->resolve( 'https://example.com/track/462742947' ) ),
	'URLs on other hosts must be rejected.'
);
assert_same(
	'',
	$provider->build_embed_src(
		array(
			'source' => 'tidal',
			'type'   => 'track',
			'id'     => '462742947?next=example.com',
		)
	),
	'Invalid IDs must not be used to build embed URLs.'
);

echo "Tidal provider tests passed.\n";
