( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'hs/audio-player', {
		edit: function () {
			const blockProps = useBlockProps( {
				className: 'hs-audio-player hs-audio-player--editor',
			} );

			return el(
				'div',
				blockProps,
				el(
					'div',
					{
						style: {
							padding: '16px',
							border: '1px dashed #ccc',
							borderRadius: '4px',
							textAlign: 'center',
							color: '#555',
							background: '#fafafa',
						},
					},
					el( 'span', { className: 'dashicons dashicons-format-audio', style: { fontSize: '24px', width: '24px', height: '24px', display: 'block', margin: '0 auto 8px' } } ),
					el( 'strong', null, __( 'Featured Audio Player', 'hs-featured-audio' ) ),
					el(
						'p',
						{ style: { margin: '8px 0 0', fontSize: '13px' } },
						__(
							'Renders the Spotify, Deezer, Tidal, or Bandcamp embed for this post’s Featured Audio. Nothing is shown if none is set.',
							'hs-featured-audio'
						)
					)
				)
			);
		},
		// Server-side render only.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
