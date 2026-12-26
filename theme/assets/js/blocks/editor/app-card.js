/**
 * Stackless block editor script: App Card.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename or drop attributes
 * here. The block saves only its attributes; PHP renders the markup.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		el = wp.element.createElement,
		Fragment = wp.element.Fragment,
		useState = wp.element.useState,
		be = wp.blockEditor,
		InspectorControls = be.InspectorControls,
		MediaUpload = be.MediaUpload,
		MediaUploadCheck = be.MediaUploadCheck,
		useBlockProps = be.useBlockProps,
		c = wp.components,
		__ = wp.i18n.__;

	function isPlay( url ) {
		return /^https?:\/\/play\.google\.com\//i.test( String( url || '' ).trim() );
	}

	// Full stars, then a half star from .5 up, as PHP prints them.
	function stars( rating ) {
		var SB = window.StacklessBlocks,
			full = Math.floor( rating ),
			out = [],
			i;
		for ( i = 0; i < full; i++ ) {
			out.push( SB.icon( 'span', 'stb-icon-star-full', '', { key: 'star-' + i } ) );
		}
		if ( rating - full >= 0.5 ) {
			out.push( SB.icon( 'span', 'stb-icon-star-half', '', { key: 'half' } ) );
		}
		return out;
	}

	function priceLabel( price, currency ) {
		price = String( price === undefined || price === null ? '' : price ).trim();
		if ( price === '' || isNaN( Number( price ) ) ) {
			return price;
		}
		return Number( price ) === 0 ? __( 'Free', 'stackless-theme' ) : Number( price ).toFixed( 2 ) + ' ' + String( currency || 'USD' ).toUpperCase();
	}

	registerBlockType( 'stackless/app-card', {
		apiVersion: 3,
		title: __( 'App Card', 'stackless-theme' ),
		description: __( 'Display a mobile app with its icon, rating, price and store buttons. Fetch data automatically from the App Store or Google Play.', 'stackless-theme' ),
		icon: 'smartphone',
		category: 'stackless',
		keywords: [ 'app', 'ios', 'android', 'app store', 'google play' ],
		attributes: {
			appStoreUrl: { type: 'string', default: '' },
			playStoreUrl: { type: 'string', default: '' },
			name: { type: 'string', default: '' },
			developer: { type: 'string', default: '' },
			description: { type: 'string', default: '' },
			icon: { type: 'string', default: '' },
			iconId: { type: 'number' },
			category: { type: 'string', default: '' },
			rating: { type: 'number' },
			ratingCount: { type: 'number' },
			price: { type: 'string', default: '' },
			priceCurrency: { type: 'string', default: 'USD' },
			schemaEnabled: { type: 'boolean', default: true },
			cardStyle: { type: 'string', default: 'card' }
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
				draftState = useState( '' ),
				draft = draftState[ 0 ],
				setDraft = draftState[ 1 ];

			// The App Store answers from a lookup service, so it is asked first when both links are set.
			var fetchApp = function ( url ) {
				url = String( url || '' ).trim();
				if ( ! url ) {
					setError( __( 'Enter an App Store or Google Play link.', 'stackless-theme' ) );
					return;
				}
				setLoading( true );
				setError( null );
				window.StacklessBlocks.cardLookup( 'stackless_fetch_app', url ).then( function ( data ) {
					var next = {
						name: data.name || '',
						developer: data.developer || '',
						description: data.description || '',
						icon: data.icon || '',
						iconId: undefined,
						category: data.category || '',
						rating: Number( data.rating ) || 0,
						ratingCount: Number( data.ratingCount ) || 0,
						price: data.price === undefined ? '' : String( data.price ),
						priceCurrency: data.priceCurrency || 'USD'
					};
					if ( data.appStoreUrl ) {
						next.appStoreUrl = data.appStoreUrl;
					}
					if ( data.playStoreUrl ) {
						next.playStoreUrl = data.playStoreUrl;
					}
					setLoading( false );
					set( next );
				}, function ( message ) {
					setLoading( false );
					setError( message || __( 'The app could not be found. Check the link, or type the details by hand.', 'stackless-theme' ) );
				} );
			};

			var isEmpty = ! a.name;
			var blockProps = useBlockProps( isEmpty ? {} : { className: 'stb-app-card stb-app-card-' + a.cardStyle } );
			var rating = Math.max( 0, Math.min( 5, Number( a.rating ) || 0 ) );
			var price = priceLabel( a.price, a.priceCurrency );

			var text = function ( key, label, options ) {
				options = options || {};
				return el( options.multiline ? c.TextareaControl : c.TextControl, {
					label: label,
					help: options.help,
					type: options.multiline ? undefined : ( options.type || 'text' ),
					value: a[ key ] === undefined ? '' : a[ key ],
					onChange: function ( v ) {
						var next = {};
						next[ key ] = options.type === 'number' ? ( v === '' ? undefined : Number( v ) ) : v;
						set( next );
					}
				} );
			};
			var notice = error && el( c.Notice, {
				status: 'error',
				isDismissible: true,
				onRemove: function () { setError( null ); }
			}, error );

			var inspector = el( InspectorControls, null,
				el( c.PanelBody, { title: __( 'Fetch from a store', 'stackless-theme' ), initialOpen: true },
					text( 'appStoreUrl', __( 'App Store link', 'stackless-theme' ), { type: 'url' } ),
					text( 'playStoreUrl', __( 'Google Play link', 'stackless-theme' ), { type: 'url' } ),
					el( c.Button, {
						variant: 'primary',
						disabled: isLoading,
						style: { marginBottom: '10px' },
						onClick: function () { fetchApp( a.appStoreUrl || a.playStoreUrl ); }
					}, isLoading ? el( c.Spinner ) : __( 'Fetch App Data', 'stackless-theme' ) ),
					notice
				),
				el( c.PanelBody, { title: __( 'App details', 'stackless-theme' ), initialOpen: false },
					text( 'name', __( 'App name', 'stackless-theme' ) ),
					text( 'developer', __( 'Developer', 'stackless-theme' ) ),
					text( 'description', __( 'Description', 'stackless-theme' ), { multiline: true } ),
					text( 'category', __( 'Category', 'stackless-theme' ) ),
					text( 'rating', __( 'Rating (0 to 5)', 'stackless-theme' ), { type: 'number' } ),
					text( 'ratingCount', __( 'Number of ratings', 'stackless-theme' ), { type: 'number' } ),
					text( 'price', __( 'Price', 'stackless-theme' ), { help: __( 'A number, with 0 for a free app. Other text shows as typed.', 'stackless-theme' ) } ),
					text( 'priceCurrency', __( 'Currency', 'stackless-theme' ), { help: __( 'A three-letter code such as USD.', 'stackless-theme' ) } ),
					el( MediaUploadCheck, null,
						el( MediaUpload, {
							allowedTypes: [ 'image' ],
							value: a.iconId,
							onSelect: function ( media ) { set( { icon: media.url, iconId: media.id } ); },
							render: function ( obj ) {
								return el( 'div', null,
									a.icon && el( 'img', { src: a.icon, alt: '', style: { display: 'block', width: '72px', height: '72px', marginBottom: '8px', borderRadius: '16px' } } ),
									el( c.Button, { variant: 'secondary', onClick: obj.open, style: { marginRight: '8px' } }, a.icon ? __( 'Replace', 'stackless-theme' ) : __( 'Select Image', 'stackless-theme' ) ),
									a.icon && el( c.Button, { isDestructive: true, variant: 'tertiary', onClick: function () { set( { icon: '', iconId: undefined } ); } }, __( 'Remove', 'stackless-theme' ) )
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
							{ label: __( 'Compact', 'stackless-theme' ), value: 'compact' },
							{ label: __( 'Minimal', 'stackless-theme' ), value: 'minimal' }
						],
						onChange: function ( v ) { set( { cardStyle: v } ); }
					} ),
					el( c.ToggleControl, {
						label: __( 'Structured data', 'stackless-theme' ),
						help: __( 'Tells search engines about the app. Needs a rating, a number of ratings and a numeric price.', 'stackless-theme' ),
						checked: a.schemaEnabled !== false,
						onChange: function ( v ) { set( { schemaEnabled: v } ); }
					} )
				)
			);

			if ( isEmpty ) {
				return el( Fragment, null,
					inspector,
					el( 'div', blockProps,
						el( c.Placeholder, {
							icon: 'smartphone',
							label: __( 'App Card', 'stackless-theme' ),
							instructions: __( 'Paste the app\'s App Store or Google Play link. Add the other store\'s link in the sidebar afterwards.', 'stackless-theme' )
						},
							el( 'form', {
								style: { display: 'flex', gap: '8px', width: '100%' },
								onSubmit: function ( event ) {
									var url = String( draft || '' ).trim();
									event.preventDefault();
									if ( url ) {
										set( isPlay( url ) ? { playStoreUrl: url } : { appStoreUrl: url } );
									}
									fetchApp( url );
								}
							},
								el( 'input', {
									type: 'url',
									className: 'components-placeholder__input',
									style: { flex: '1 1 auto' },
									'aria-label': __( 'App Store or Google Play link', 'stackless-theme' ),
									placeholder: 'https://apps.apple.com/…',
									value: draft,
									onChange: function ( event ) { setDraft( event.target.value ); }
								} ),
								el( c.Button, { variant: 'primary', type: 'submit', disabled: isLoading }, isLoading ? el( c.Spinner ) : __( 'Fetch App Data', 'stackless-theme' ) )
							),
							notice
						)
					)
				);
			}

			return el( Fragment, null,
				inspector,
				el( 'div', blockProps,
					el( 'div', { className: 'stb-app-card-header' },
						a.icon && el( 'img', { src: a.icon, alt: '', className: 'stb-app-card-artwork' } ),
						el( 'div', { className: 'stb-app-card-identity' },
							el( 'h3', { className: 'stb-app-card-name' }, a.name ),
							a.developer && el( 'span', { className: 'stb-app-card-developer' }, a.developer )
						)
					),
					a.description && el( 'p', { className: 'stb-app-card-desc' }, a.description ),
					( rating > 0 || a.category || price ) && el( 'div', { className: 'stb-app-card-meta' },
						rating > 0 && el( 'span', { className: 'stb-app-card-rating' },
							el( 'span', { className: 'stb-app-card-stars' }, stars( rating ) ),
							' ' + rating.toFixed( 1 ),
							a.ratingCount > 0 && el( 'span', { className: 'stb-app-card-rating-count' }, ' (' + Number( a.ratingCount ).toLocaleString() + ')' )
						),
						a.category && el( 'span', { className: 'stb-app-card-category' }, window.StacklessBlocks.cardIcon( 'tag' ), ' ', a.category ),
						price && el( 'span', { className: 'stb-app-card-price' }, price )
					),
					( a.appStoreUrl || a.playStoreUrl ) && el( 'div', { className: 'stb-app-card-actions' },
						a.appStoreUrl && el( 'span', { className: 'button stb-app-card-button' }, window.StacklessBlocks.cardIcon( 'apple' ), ' ', __( 'App Store', 'stackless-theme' ) ),
						a.playStoreUrl && el( 'span', { className: 'button stb-app-card-button' }, window.StacklessBlocks.cardIcon( 'google-play' ), ' ', __( 'Google Play', 'stackless-theme' ) )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
