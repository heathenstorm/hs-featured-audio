<?php
/**
 * Plugin Name:       HS Featured Audio
 * Plugin URI:        https://heathenstorm.com/2026/12/20/de-spotifying-the-website/
 * Description:       Adds a Featured Audio field (Spotify / Deezer / Tidal / Bandcamp) to posts and an Audio Player block.
 * Version:           0.2.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Author:            HeathenStorm
 * License:           GPL-2.0-or-later
 * Text Domain:       hs-featured-audio
 */

defined( 'ABSPATH' ) || exit;

define( 'HS_FEATURED_AUDIO_VERSION', '0.2.0' );
define( 'HS_FEATURED_AUDIO_FILE', __FILE__ );
define( 'HS_FEATURED_AUDIO_PATH', plugin_dir_path( __FILE__ ) );
define( 'HS_FEATURED_AUDIO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Bootstrap.
 */
require_once HS_FEATURED_AUDIO_PATH . 'includes/providers/class-hs-featured-audio-provider.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/providers/spotify/class-hs-featured-audio-provider-spotify.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/providers/bandcamp/class-hs-featured-audio-provider-bandcamp.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/providers/deezer/class-hs-featured-audio-provider-deezer.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/providers/tidal/class-hs-featured-audio-provider-tidal.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/class-hs-featured-audio.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/class-hs-featured-audio-resolver.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/class-hs-featured-audio-meta.php';
require_once HS_FEATURED_AUDIO_PATH . 'includes/class-hs-audio-player-block.php';

/**
 * Main instance.
 *
 * @return HS_Featured_Audio
 */
function hs_featured_audio() {
	return HS_Featured_Audio::instance();
}

hs_featured_audio();
