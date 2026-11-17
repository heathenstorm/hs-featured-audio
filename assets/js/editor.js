( function ( wp ) {
	'use strict';

	const { registerPlugin } = wp.plugins;
	const { PluginDocumentSettingPanel } = wp.editPost;
	const { useSelect } = wp.data;
	const { TextControl, Button, Spinner, Notice } = wp.components;
	const { createElement: el, useState, useEffect, Fragment, useCallback } = wp.element;
	const { __ } = wp.i18n;
	const apiFetch = wp.apiFetch;
	const { useEntityProp } = wp.coreData;

	const META_KEY = 'hs_featured_audio';
	const DATA_KEY = 'hs_featured_audio_data';

	function FeaturedAudioPanel() {
		const postType = useSelect( ( select ) => {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );

		const supported = ( window.hsFeaturedAudio && window.hsFeaturedAudio.postTypes ) || [];
		if ( ! postType || ( supported.length && -1 === supported.indexOf( postType ) ) ) {
			return null;
		}

		return el( FeaturedAudioPanelFields, { postType: postType } );
	}

	function FeaturedAudioPanelFields( { postType } ) {
		// Same pattern as core post meta / featured image: edit via entity prop,
		// persist on the normal post Update/save request.
		const [ meta, setMeta ] = useEntityProp( 'postType', postType, 'meta' );
		const metaObj = meta || {};

		const url = typeof metaObj[ META_KEY ] === 'string' ? metaObj[ META_KEY ] : '';
		const cached =
			metaObj[ DATA_KEY ] && typeof metaObj[ DATA_KEY ] === 'object'
				? metaObj[ DATA_KEY ]
				: null;

		const [ input, setInput ] = useState( url );
		const [ status, setStatus ] = useState( 'idle' ); // idle | loading | ok | error
		const [ errorMsg, setErrorMsg ] = useState( '' );
		const [ preview, setPreview ] = useState(
			cached && cached.source && cached.type && cached.id ? cached : null
		);

		// Sync local field when meta changes (load, undo, remote update).
		useEffect( () => {
			setInput( url );
			if ( url && cached && cached.source && cached.type && cached.id ) {
				setPreview( cached );
				setStatus( 'ok' );
			} else if ( ! url ) {
				setPreview( null );
				setStatus( 'idle' );
			}
		}, [ url, cached ] );

		const writeMeta = useCallback(
			function ( newUrl, newData ) {
				const next = Object.assign( {}, metaObj, {
					// Empty string = cleared (server deletes the meta keys on save).
					[ META_KEY ]: typeof newUrl === 'string' ? newUrl : '',
					[ DATA_KEY ]:
						newData && typeof newData === 'object' && Object.keys( newData ).length
							? newData
							: {},
				} );
				setMeta( next );
			},
			[ metaObj, setMeta ]
		);

		function onResolve() {
			const trimmed = ( input || '' ).trim();
			if ( ! trimmed ) {
				onRemove();
				return;
			}

			setStatus( 'loading' );
			setErrorMsg( '' );

			apiFetch( {
				path: 'hs-featured-audio/v1/resolve',
				method: 'POST',
				data: { url: trimmed },
			} )
				.then( function ( data ) {
					const resolvedUrl = data.original || trimmed;
					setInput( resolvedUrl );
					writeMeta( resolvedUrl, data );
					setPreview( data );
					setStatus( 'ok' );
				} )
				.catch( function ( err ) {
					setStatus( 'error' );
					setErrorMsg(
						( err && err.message ) ||
							__( 'Could not resolve this URL.', 'hs-featured-audio' )
					);
					// Keep typed URL; resolution retries on save.
					writeMeta( trimmed, {} );
					setPreview( null );
				} );
		}

		function onRemove() {
			// Match Featured Image: only update editor state. Deletion is applied
			// when the post is saved (server treats empty URL as "delete meta").
			setInput( '' );
			setStatus( 'idle' );
			setPreview( null );
			setErrorMsg( '' );
			writeMeta( '', {} );
		}

		const hasSomething = !!( url || ( input || '' ).trim() );

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'hs-featured-audio',
				title: __( 'Featured Audio', 'hs-featured-audio' ),
				className: 'hs-featured-audio-panel',
				icon: 'format-audio',
			},
			el(
				Fragment,
				null,
				el( TextControl, {
					label: __( 'Track / Album / Playlist URL', 'hs-featured-audio' ),
					help: __(
						'Paste a Spotify, Deezer, or Bandcamp URL. Supported: tracks, albums, playlists, episodes, etc.',
						'hs-featured-audio'
					),
					value: input,
					onChange: setInput,
					placeholder:
						'https://open.spotify.com/track/…, https://www.deezer.com/track/…, or https://….bandcamp.com/track/…',
					type: 'url',
				} ),
				el(
					'div',
					{ className: 'hs-featured-audio-actions' },
					el(
						Button,
						{
							variant: 'primary',
							onClick: onResolve,
							disabled: status === 'loading' || ! ( input || '' ).trim(),
						},
						status === 'loading'
							? el( Spinner )
							: __( 'Set Featured Audio', 'hs-featured-audio' )
					),
					hasSomething
						? el(
								Button,
								{
									variant: 'secondary',
									isDestructive: true,
									onClick: onRemove,
									style: { marginLeft: '8px' },
								},
								__( 'Remove', 'hs-featured-audio' )
						  )
						: null
				),
				status === 'error' && errorMsg
					? el(
							Notice,
							{ status: 'error', isDismissible: false },
							errorMsg
					  )
					: null,
				status === 'ok' && preview
					? el(
							'div',
							{ className: 'hs-featured-audio-preview' },
							el(
								'p',
								{ className: 'description' },
								__( 'Resolved as', 'hs-featured-audio' ) +
									': ' +
									( preview.source || '' ) +
									' / ' +
									( preview.type || '' ) +
									( preview.id ? ' #' + preview.id : '' )
							)
					  )
					: null
			)
		);
	}

	registerPlugin( 'hs-featured-audio', {
		render: FeaturedAudioPanel,
		icon: 'format-audio',
	} );
} )( window.wp );
