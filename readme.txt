=== HS Featured Audio ===
Contributors: HeathenStorm
Tags: audio, spotify, deezer, tidal, bandcamp, featured, embed, player
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a Featured Audio field (Spotify / Deezer / Tidal / Bandcamp) to any post type that supports Featured Images, plus a block that renders the official embed player.

== Description ==

HS Featured Audio lets you attach a Spotify, Deezer, Tidal, or Bandcamp track, album, playlist, episode, etc. to a post in the same way you attach a Featured Image.

* Paste a public Spotify, Deezer, Tidal, or Bandcamp URL in the “Featured Audio” panel in the block editor sidebar.
* On set / save the plugin resolves the URL through its provider resolver (for Bandcamp it fetches the page and extracts the numeric IDs needed for the embed).
* The Featured Audio meta keys are excluded from the classic Custom Fields metabox so stale values cannot overwrite a change on post save.
* Only a public service URL is required; resolved IDs and embed source are cached in a second meta field for performance.
* Spotify short links are resolved to a clean `open.spotify.com` URL in the field and post metadata.
* Deezer short links are resolved to a clean `www.deezer.com` URL in the field and post metadata.
* Tidal track URLs are normalized to a clean `tidal.com/track` URL in the field and post metadata.
* The **Featured Audio Player** block (`hs-featured-audio/audio-player`) can be placed in post templates or single posts. It always uses the current post’s Featured Audio and outputs the smallest official iframe. If none is set, the block renders nothing.

Supported sources (first iteration):

* Spotify – tracks, albums, playlists, artists, shows, episodes, and `spotify.link` short URLs to supported content
* Deezer – tracks, albums, playlists, and `link.deezer.com` short URLs
* Tidal – tracks and albums, including album track links
* Bandcamp – tracks and albums on Bandcamp domains

== Installation ==

1. Upload the `hs-featured-audio` folder to `/wp-content/plugins/`.
2. Activate the plugin through the ‘Plugins’ menu.
3. Edit any post (or other post type that supports Featured Images).
4. Open the sidebar panel **Featured Audio**, paste a Spotify, Deezer, Tidal, or Bandcamp URL, and click **Set Featured Audio**.
5. In the Site Editor or a single post, insert the **Featured Audio Player** block where you want the player to appear.

== Frequently Asked Questions ==

= Does it store title, artist, or artwork? =

No. The service URL is stored; Spotify and Deezer short links and Tidal track URLs are normalized to their canonical URLs. Resolved embed data (source, type, IDs, embed src) is cached for performance but can be regenerated at any time.

= What happens if the remote track is deleted? =

The player will simply fail to load (or show the service’s error state). The plugin does not currently poll for availability.

= Classic editor support? =

This version targets the block editor only.

== Changelog ==

= 0.2.0 =
* Ready release for Live deployment.
* Adjusted height of Deezer and Tidal players.

= 0.1.5 =
* Add Tidal track and album embeds.

= 0.1.4 =
* Add Deezer provider and widget embeds.

= 0.1.3 =
* Validate Bandcamp redirects and reject off-site destinations.

= 0.1.2 =
* Resolve Spotify short links to their canonical `open.spotify.com` URL.

= 0.1.1 =
* Prevent stale classic Custom Fields values from overwriting Featured Audio.
* Render cached data only when it matches the current URL.

= 0.1.0 =
* Initial release.
* Featured Audio meta + sidebar panel.
* Spotify & Bandcamp URL resolution.
* `hs-featured-audio/audio-player` dynamic block (smallest embeds).
