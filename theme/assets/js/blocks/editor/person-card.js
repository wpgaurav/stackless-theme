/**
 * Stackless block editor script: Person Card.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename or drop attributes
 * here. The block saves only its attributes; PHP renders the markup.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		el = wp.element.createElement,
		Fragment = wp.element.Fragment,
		useSelect = wp.data.useSelect,
		be = wp.blockEditor,
		InspectorControls = be.InspectorControls,
		MediaUpload = be.MediaUpload,
		MediaUploadCheck = be.MediaUploadCheck,
		RichText = be.RichText,
		useBlockProps = be.useBlockProps,
		c = wp.components,
		__ = wp.i18n.__;

	// The networks and their icons, as PHP knows them (stackless_theme_blocks_card_person_networks()).
	function network( url ) {
		var data = window.StacklessBlocks.person || {},
			networks = data.networks || {},
			fallback = networks[ '*' ] || [ 'world', '' ],
			host = '',
			domain;

		url = String( url || '' ).trim();
		if ( /^mailto:/i.test( url ) ) {
			return networks[ 'mailto:' ] || fallback;
		}
		try {
			host = new window.URL( url ).hostname.toLowerCase().replace( /^www\./, '' );
		} catch ( e ) {
			return fallback;
		}
		for ( domain in networks ) {
			if ( Object.prototype.hasOwnProperty.call( networks, domain ) && ( host === domain || host.slice( -( domain.length + 1 ) ) === '.' + domain ) ) {
				return networks[ domain ];
			}
		}
		if ( /mastodon|mstdn/.test( host ) && networks.mastodon ) {
			return networks.mastodon;
		}
		return fallback;
	}

	function linkIcon( url, key ) {
		var data = window.StacklessBlocks.person || {},
			found = network( url );
		return el( 'span', {
			key: key,
			className: 'stb-person-card-link',
			title: found[ 1 ],
			dangerouslySetInnerHTML: { __html: ( data.icons || {} )[ found[ 0 ] ] || '' }
		} );
	}

	registerBlockType( 'stackless/person-card', {
		apiVersion: 3,
		title: __( 'Person Card', 'stackless-theme' ),
		description: __( 'Introduce a person with a photo, role, short bio and links.', 'stackless-theme' ),
		icon: 'businessperson',
		category: 'stackless',
		keywords: [ 'person', 'author', 'team', 'bio', 'profile' ],
		attributes: {
			name: { type: 'string', default: '' },
			role: { type: 'string', default: '' },
			organization: { type: 'string', default: '' },
			bio: { type: 'string', default: '' },
			image: { type: 'string', default: '' },
			imageId: { type: 'number' },
			url: { type: 'string', default: '' },
			links: { type: 'array', default: [], items: { type: 'string' } },
			cardStyle: { type: 'string', default: 'card' },
			schemaEnabled: { type: 'boolean', default: true }
		},
		example: {
			attributes: {
				name: 'Ada Lovelace',
				role: __( 'Mathematician', 'stackless-theme' ),
				bio: __( 'Wrote the first published program for a computer that had not been built yet.', 'stackless-theme' )
			}
		},
		edit: function ( props ) {
			var a = props.attributes,
				set = props.setAttributes,
				links = Array.isArray( a.links ) ? a.links : [],
				blockProps = useBlockProps( { className: 'stb-person-card stb-person-card-' + a.cardStyle } );

			// The site's authors, to fill the card from a profile. Empty for a user who may not list them.
			var authors = useSelect( function ( select ) {
				return select( 'core' ).getUsers( { who: 'authors', per_page: 50, context: 'view' } ) || [];
			}, [] );

			var fillFrom = function ( id ) {
				var user = authors.filter( function ( entry ) { return String( entry.id ) === String( id ); } )[ 0 ];
				if ( ! user ) {
					return;
				}
				var avatars = user.avatar_urls || {},
					sizes = Object.keys( avatars ).map( Number ).sort( function ( x, y ) { return y - x; } );
				set( {
					name: user.name || '',
					bio: user.description || '',
					url: user.url || user.link || '',
					image: sizes.length ? avatars[ sizes[ 0 ] ] : '',
					imageId: undefined
				} );
			};

			var setLink = function ( index, value ) {
				var next = links.slice();
				next[ index ] = value;
				set( { links: next } );
			};
			var text = function ( key, label, type, help ) {
				return el( c.TextControl, {
					label: label,
					help: help,
					type: type || 'text',
					value: a[ key ],
					onChange: function ( v ) {
						var next = {};
						next[ key ] = v;
						set( next );
					}
				} );
			};
			// The photo, or an empty circle, is a button that opens the media library.
			var photo = function ( obj ) {
				return el( 'button', {
					type: 'button',
					className: 'stb-person-card-photo-add',
					'aria-label': a.image ? __( 'Replace photo', 'stackless-theme' ) : __( 'Choose a photo', 'stackless-theme' ),
					onClick: obj.open
				}, a.image ? el( 'img', { src: a.image, alt: '' } ) : window.StacklessBlocks.cardIcon( 'user', '' ) );
			};

			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Person', 'stackless-theme' ), initialOpen: true },
						authors.length > 0 && el( c.SelectControl, {
							label: __( 'Fill from a site author', 'stackless-theme' ),
							help: __( 'Copies the name, bio, website and profile picture. Nothing stays linked to the profile.', 'stackless-theme' ),
							value: '',
							options: [ { label: __( 'Choose an author…', 'stackless-theme' ), value: '' } ].concat( authors.map( function ( user ) {
								return { label: user.name, value: String( user.id ) };
							} ) ),
							onChange: fillFrom
						} ),
						text( 'organization', __( 'Organization', 'stackless-theme' ) ),
						text( 'url', __( 'Website or profile', 'stackless-theme' ), 'url', __( 'The name links here.', 'stackless-theme' ) ),
						el( MediaUploadCheck, null,
							el( MediaUpload, {
								allowedTypes: [ 'image' ],
								value: a.imageId,
								onSelect: function ( media ) { set( { image: media.url, imageId: media.id } ); },
								render: function ( obj ) {
									return el( 'div', null,
										el( c.Button, { variant: 'secondary', onClick: obj.open, style: { marginRight: '8px' } }, a.image ? __( 'Replace photo', 'stackless-theme' ) : __( 'Choose a photo', 'stackless-theme' ) ),
										a.image && el( c.Button, { isDestructive: true, variant: 'tertiary', onClick: function () { set( { image: '', imageId: undefined } ); } }, __( 'Remove', 'stackless-theme' ) )
									);
								}
							} )
						)
					),
					el( c.PanelBody, { title: __( 'Links', 'stackless-theme' ), initialOpen: true },
						links.map( function ( link, index ) {
							return el( 'div', { key: 'link-' + index, style: { display: 'flex', alignItems: 'flex-end', gap: '4px', marginBottom: '8px' } },
								el( 'div', { style: { flex: '1 1 auto' } },
									el( c.TextControl, {
										/* translators: %d: the link's position, starting at 1. */
										label: wp.i18n.sprintf( __( 'Link %d', 'stackless-theme' ), index + 1 ),
										hideLabelFromVision: true,
										type: 'url',
										placeholder: 'https://',
										value: link,
										onChange: function ( v ) { setLink( index, v ); },
										__nextHasNoMarginBottom: true
									} )
								),
								el( c.Button, {
									icon: 'no-alt',
									label: __( 'Remove link', 'stackless-theme' ),
									onClick: function () { set( { links: links.filter( function ( unused, i ) { return i !== index; } ) } ); }
								} )
							);
						} ),
						el( c.Button, { variant: 'secondary', onClick: function () { set( { links: links.concat( [ '' ] ) } ); } }, __( 'Add a link', 'stackless-theme' ) ),
						el( 'p', { className: 'components-base-control__help', style: { marginTop: '8px' } }, __( 'Each link gets its network\'s icon. Use mailto: for an email address.', 'stackless-theme' ) )
					),
					el( c.PanelBody, { title: __( 'Design', 'stackless-theme' ), initialOpen: false },
						el( c.SelectControl, {
							label: __( 'Style', 'stackless-theme' ),
							value: a.cardStyle,
							options: [
								{ label: __( 'Card', 'stackless-theme' ), value: 'card' },
								{ label: __( 'Centered', 'stackless-theme' ), value: 'centered' },
								{ label: __( 'Minimal', 'stackless-theme' ), value: 'minimal' }
							],
							onChange: function ( v ) { set( { cardStyle: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Structured data', 'stackless-theme' ),
							help: __( 'Tells search engines who this person is: name, role, photo and links.', 'stackless-theme' ),
							checked: a.schemaEnabled !== false,
							onChange: function ( v ) { set( { schemaEnabled: v } ); }
						} )
					)
				),
				el( 'div', blockProps,
					el( MediaUploadCheck, null,
						el( MediaUpload, {
							allowedTypes: [ 'image' ],
							value: a.imageId,
							onSelect: function ( media ) { set( { image: media.url, imageId: media.id } ); },
							render: function ( obj ) {
								return el( 'div', { className: 'stb-person-card-photo' }, photo( obj ) );
							}
						} )
					),
					el( 'div', { className: 'stb-person-card-body' },
						el( RichText, {
							tagName: 'h3',
							className: 'stb-person-card-name',
							value: a.name,
							allowedFormats: [],
							placeholder: __( 'Name', 'stackless-theme' ),
							onChange: function ( v ) { set( { name: v } ); }
						} ),
						el( 'p', { className: 'stb-person-card-role' },
							el( RichText, {
								tagName: 'span',
								value: a.role,
								allowedFormats: [],
								placeholder: __( 'Role', 'stackless-theme' ),
								onChange: function ( v ) { set( { role: v } ); }
							} ),
							a.organization ? ( a.role ? ', ' : '' ) + a.organization : null
						),
						el( RichText, {
							tagName: 'p',
							className: 'stb-person-card-bio',
							value: a.bio,
							allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							placeholder: __( 'A sentence or two about them', 'stackless-theme' ),
							onChange: function ( v ) { set( { bio: v } ); }
						} ),
						links.filter( Boolean ).length > 0 && el( 'div', { className: 'stb-person-card-links' },
							links.filter( Boolean ).map( function ( link, index ) { return linkIcon( link, 'icon-' + index ); } )
						)
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
