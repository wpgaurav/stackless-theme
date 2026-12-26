/**
 * Stackless block editor script: Link Card.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename or drop attributes
 * here. The block saves only its attributes; PHP renders the markup.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		createBlock = wp.blocks.createBlock,
		el = wp.element.createElement,
		Fragment = wp.element.Fragment,
		useState = wp.element.useState,
		useEffect = wp.element.useEffect,
		be = wp.blockEditor,
		InspectorControls = be.InspectorControls,
		MediaUpload = be.MediaUpload,
		MediaUploadCheck = be.MediaUploadCheck,
		useBlockProps = be.useBlockProps,
		c = wp.components,
		__ = wp.i18n.__;

	function host( url ) {
		try {
			return new window.URL( url, window.location.href ).hostname.replace( /^www\./i, '' );
		} catch ( e ) {
			return '';
		}
	}

	registerBlockType( 'stackless/link-card', {
		apiVersion: 3,
		title: __( 'Link Card', 'stackless-theme' ),
		description: __( 'Preview any web page as a card. Fetch its title, description and image automatically.', 'stackless-theme' ),
		icon: 'admin-site-alt3',
		category: 'stackless',
		keywords: [ 'link', 'preview', 'bookmark', 'url', 'open graph' ],
		attributes: {
			url: { type: 'string', default: '' },
			title: { type: 'string', default: '' },
			description: { type: 'string', default: '' },
			image: { type: 'string', default: '' },
			imageId: { type: 'number' },
			siteName: { type: 'string', default: '' },
			cardStyle: { type: 'string', default: 'card' },
			newTab: { type: 'boolean', default: true },
			nofollow: { type: 'boolean', default: false },
			sponsored: { type: 'boolean', default: false }
		},
		transforms: {
			// An Embed keeps only its address; the card fetches the rest when it appears.
			from: [ {
				type: 'block',
				blocks: [ 'core/embed' ],
				isMatch: function ( attributes ) { return !! attributes.url; },
				transform: function ( attributes ) {
					return createBlock( 'stackless/link-card', { url: attributes.url } );
				}
			} ],
			to: [ {
				type: 'block',
				blocks: [ 'core/paragraph' ],
				isMatch: function ( attributes ) { return !! attributes.url; },
				transform: function ( attributes ) {
					var link = document.createElement( 'a' );
					link.setAttribute( 'href', attributes.url );
					link.textContent = attributes.title || attributes.url;
					return createBlock( 'core/paragraph', { content: link.outerHTML } );
				}
			} ]
		},
		edit: function ( props ) {
			var a = props.attributes,
				set = props.setAttributes,
				loadingState = useState( false ),
				isLoading = loadingState[ 0 ],
				setLoading = loadingState[ 1 ],
				errorState = useState( null ),
				error = errorState[ 0 ],
				setError = errorState[ 1 ],
				draftState = useState( a.url ),
				draft = draftState[ 0 ],
				setDraft = draftState[ 1 ];

			var fetchPreview = function ( url ) {
				url = String( url || '' ).trim();
				if ( ! url ) {
					setError( __( 'Enter a link first.', 'stackless-theme' ) );
					return;
				}
				// A bare domain is a link too.
				if ( ! /^[a-z][a-z0-9+.-]*:/i.test( url ) && url.charAt( 0 ) !== '/' ) {
					url = 'https://' + url;
				}
				set( { url: url } );
				setLoading( true );
				setError( null );
				window.StacklessBlocks.cardLookup( 'stackless_fetch_link_preview', url ).then( function ( data ) {
					setLoading( false );
					set( {
						title: data.title || '',
						description: data.description || '',
						image: data.image || '',
						imageId: undefined,
						siteName: data.siteName || ''
					} );
				}, function ( message ) {
					setLoading( false );
					setError( message || __( 'The page could not be read. Type the title and description by hand.', 'stackless-theme' ) );
				} );
			};

			// A card that has just been made from an Embed arrives with only its address, and fills
			// itself in. A saved card with no title is left alone: its author may want it that way,
			// and opening a post must not change it.
			useEffect( function () {
				var editor = wp.data.select( 'core/block-editor' );
				if ( a.url && ! a.title && /^https?:/i.test( a.url ) && editor.wasBlockJustInserted && editor.wasBlockJustInserted( props.clientId ) ) {
					fetchPreview( a.url );
				}
			}, [] );

			// Nothing to preview yet: the block shows a field for the link instead of a card.
			var isEmpty = ! a.url || ( ! a.title && isLoading );
			var showImage = a.image && a.cardStyle !== 'compact';
			var blockProps = useBlockProps( isEmpty ? {} : {
				className: 'stb-link-card stb-link-card-' + a.cardStyle + ( showImage ? ' has-image' : '' )
			} );

			var text = function ( key, label, multiline ) {
				return el( multiline ? c.TextareaControl : c.TextControl, {
					label: label,
					value: a[ key ],
					onChange: function ( v ) {
						var next = {};
						next[ key ] = v;
						set( next );
					}
				} );
			};
			var toggle = function ( key, label, help ) {
				return el( c.ToggleControl, {
					label: label,
					help: help,
					checked: !! a[ key ],
					onChange: function ( v ) {
						var next = {};
						next[ key ] = v;
						set( next );
					}
				} );
			};
			var fetchButton = function ( url, variant ) {
				return el( c.Button, {
					variant: variant || 'secondary',
					disabled: isLoading,
					onClick: function () { fetchPreview( url ); }
				}, isLoading ? el( c.Spinner ) : __( 'Fetch preview', 'stackless-theme' ) );
			};
			var notice = error && el( c.Notice, {
				status: 'error',
				isDismissible: true,
				onRemove: function () { setError( null ); }
			}, error );

			var inspector = el( InspectorControls, null,
				el( c.PanelBody, { title: __( 'Link', 'stackless-theme' ), initialOpen: true },
					el( c.TextControl, {
						label: __( 'Web address', 'stackless-theme' ),
						type: 'url',
						value: a.url,
						onChange: function ( v ) { set( { url: v } ); setDraft( v ); }
					} ),
					el( 'div', { style: { marginBottom: '12px' } }, fetchButton( a.url ) ),
					notice,
					toggle( 'newTab', __( 'Open in new tab', 'stackless-theme' ) ),
					toggle( 'nofollow', __( 'Add rel="nofollow"', 'stackless-theme' ) ),
					toggle( 'sponsored', __( 'Sponsored link', 'stackless-theme' ), __( 'Adds rel="sponsored nofollow". Links under /go/ get it without this.', 'stackless-theme' ) )
				),
				el( c.PanelBody, { title: __( 'Card details', 'stackless-theme' ), initialOpen: false },
					text( 'title', __( 'Title', 'stackless-theme' ) ),
					text( 'description', __( 'Description', 'stackless-theme' ), true ),
					text( 'siteName', __( 'Site name', 'stackless-theme' ) ),
					el( MediaUploadCheck, null,
						el( MediaUpload, {
							allowedTypes: [ 'image' ],
							value: a.imageId,
							onSelect: function ( media ) { set( { image: media.url, imageId: media.id } ); },
							render: function ( obj ) {
								return el( 'div', null,
									a.image && el( 'img', { src: a.image, alt: '', style: { display: 'block', maxWidth: '100%', marginBottom: '8px', borderRadius: '4px' } } ),
									el( c.Button, { variant: 'secondary', onClick: obj.open, style: { marginRight: '8px' } }, a.image ? __( 'Replace', 'stackless-theme' ) : __( 'Select Image', 'stackless-theme' ) ),
									a.image && el( c.Button, { isDestructive: true, variant: 'tertiary', onClick: function () { set( { image: '', imageId: undefined } ); } }, __( 'Remove', 'stackless-theme' ) )
								);
							}
						} )
					)
				),
				el( c.PanelBody, { title: __( 'Design', 'stackless-theme' ), initialOpen: false },
					el( c.SelectControl, {
						label: __( 'Style', 'stackless-theme' ),
						value: a.cardStyle,
						options: [
							{ label: __( 'Card', 'stackless-theme' ), value: 'card' },
							{ label: __( 'Large image', 'stackless-theme' ), value: 'large' },
							{ label: __( 'Compact', 'stackless-theme' ), value: 'compact' }
						],
						onChange: function ( v ) { set( { cardStyle: v } ); }
					} )
				)
			);

			if ( isEmpty ) {
				return el( Fragment, null,
					inspector,
					el( 'div', blockProps,
						el( c.Placeholder, {
							icon: 'admin-site-alt3',
							label: __( 'Link Card', 'stackless-theme' ),
							instructions: __( 'Paste a link to show it as a card with its title, description and image.', 'stackless-theme' )
						},
							el( 'form', {
								style: { display: 'flex', gap: '8px', width: '100%' },
								onSubmit: function ( event ) {
									event.preventDefault();
									fetchPreview( draft );
								}
							},
								el( 'input', {
									type: 'url',
									className: 'components-placeholder__input',
									style: { flex: '1 1 auto' },
									'aria-label': __( 'Web address', 'stackless-theme' ),
									placeholder: 'https://',
									value: draft || '',
									onChange: function ( event ) { setDraft( event.target.value ); }
								} ),
								el( c.Button, { variant: 'primary', type: 'submit', disabled: isLoading }, isLoading ? el( c.Spinner ) : __( 'Fetch preview', 'stackless-theme' ) )
							),
							notice
						)
					)
				);
			}

			return el( Fragment, null,
				inspector,
				el( 'div', blockProps,
					el( 'div', { className: 'stb-link-card-link' },
						el( 'span', { className: 'stb-link-card-body' },
							el( 'span', { className: 'stb-link-card-title' }, a.title || host( a.url ) ),
							a.description && el( 'span', { className: 'stb-link-card-desc' }, a.description ),
							el( 'span', { className: 'stb-link-card-site' }, window.StacklessBlocks.cardIcon( 'world' ), ' ', a.siteName || host( a.url ) )
						),
						showImage && el( 'span', { className: 'stb-link-card-image' }, el( 'img', { src: a.image, alt: '' } ) )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
