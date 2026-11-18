( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'hs-featured-audio/audio-player', {
		edit: function () {
			const blockProps = useBlockProps( {
				className: 'hs-featured-audio__audio-player hs-featured-audio-player--editor',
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
							borderRadius: '0px',
							textAlign: 'center',
							color: '#555',
							background: '#fafafa',
						},
					},
					el( 'span', { className: 'dashicons dashicons-format-audio', style: { fontSize: '24px', width: '24px', height: '24px', display: 'block', margin: '0 auto 8px' } } ),
					el( 'strong', null, __( 'Featured Audio Player', 'hs-featured-audio' ) )
				)
			);
		},
		// Server-side render only.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
