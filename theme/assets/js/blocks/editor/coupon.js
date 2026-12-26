/**
 * Stackless block editor script: Coupon.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename or drop attributes
 * here. The block saves only its attributes; PHP renders the markup.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		el = wp.element.createElement,
		Fragment = wp.element.Fragment,
		be = wp.blockEditor,
		RichText = be.RichText,
		InspectorControls = be.InspectorControls,
		useBlockProps = be.useBlockProps,
		c = wp.components,
		__ = wp.i18n.__;

	// Whether a YYYY-MM-DD day is over, by the editor's clock. The site's own time zone decides on
	// the published page.
	function isOver( date ) {
		if ( ! /^\d{4}-\d{2}-\d{2}$/.test( date || '' ) ) {
			return false;
		}
		var parts = date.split( '-' );
		return Date.now() > new Date( Number( parts[ 0 ] ), Number( parts[ 1 ] ) - 1, Number( parts[ 2 ] ), 23, 59, 59 ).getTime();
	}

	// The day as the reader's language writes it. The published page uses the site's date format.
	function day( date ) {
		var parts = String( date ).split( '-' );
		try {
			return new Date( Number( parts[ 0 ] ), Number( parts[ 1 ] ) - 1, Number( parts[ 2 ] ) ).toLocaleDateString( undefined, { year: 'numeric', month: 'long', day: 'numeric' } );
		} catch ( e ) {
			return date;
		}
	}

	registerBlockType( 'stackless/coupon', {
		apiVersion: 3,
		title: __( 'Coupon', 'stackless-theme' ),
		description: __( 'A deal with its discount, a code to copy, an expiry date and a button.', 'stackless-theme' ),
		icon: 'tickets-alt',
		category: 'stackless',
		keywords: [ 'coupon', 'deal', 'discount', 'promo code', 'offer' ],
		styles: [
			{ name: 'default', label: __( 'Default', 'stackless-theme' ), isDefault: true },
			{ name: 'ticket', label: __( 'Ticket', 'stackless-theme' ) },
			{ name: 'compact', label: __( 'Compact', 'stackless-theme' ) }
		],
		attributes: {
			discount: { type: 'string', default: '' },
			title: { type: 'string', default: '' },
			description: { type: 'string', default: '' },
			code: { type: 'string', default: '' },
			url: { type: 'string', default: '' },
			buttonText: { type: 'string', default: '' },
			expires: { type: 'string', default: '' },
			whenExpired: { type: 'string', default: 'mark' },
			newTab: { type: 'boolean', default: true },
			sponsored: { type: 'boolean', default: false }
		},
		example: {
			attributes: {
				discount: '40% OFF',
				title: __( 'Save on every annual plan', 'stackless-theme' ),
				code: 'SAVE40',
				url: '#'
			}
		},
		edit: function ( props ) {
			var a = props.attributes,
				set = props.setAttributes,
				over = isOver( a.expires ),
				blockProps = useBlockProps( { className: 'stb-coupon' + ( over ? ' is-expired' : '' ) } );

			var text = function ( key, label, help, type ) {
				return el( c.TextControl, {
					label: label,
					help: help,
					type: type || 'text',
					value: a[ key ],
					onChange: function ( v ) {
						var next = {};
						next[ key ] = v;
						set( next );
					},
					__nextHasNoMarginBottom: true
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
					},
					__nextHasNoMarginBottom: true
				} );
			};
			var row = function ( control ) {
				return el( 'div', { style: { marginBottom: '16px' } }, control );
			};

			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Deal', 'stackless-theme' ), initialOpen: true },
						row( text( 'code', __( 'Coupon code', 'stackless-theme' ), __( 'Leave empty for a deal that needs no code.', 'stackless-theme' ) ) ),
						row( text( 'url', __( 'Deal link', 'stackless-theme' ), '', 'url' ) ),
						row( text( 'buttonText', __( 'Button Text', 'stackless-theme' ), __( 'Leave empty for "Get Deal".', 'stackless-theme' ) ) ),
						row( toggle( 'newTab', __( 'Open in new tab', 'stackless-theme' ) ) ),
						row( toggle( 'sponsored', __( 'Sponsored link', 'stackless-theme' ), __( 'Adds rel="sponsored nofollow". Links under /go/ get it without this.', 'stackless-theme' ) ) )
					),
					el( c.PanelBody, { title: __( 'Expiry', 'stackless-theme' ), initialOpen: true },
						row( text( 'expires', __( 'Last day', 'stackless-theme' ), __( 'The coupon ends at midnight on this day, in the site\'s time zone. Leave empty for no end.', 'stackless-theme' ), 'date' ) ),
						row( el( c.SelectControl, {
							label: __( 'After the last day', 'stackless-theme' ),
							value: a.whenExpired,
							options: [
								{ label: __( 'Mark the coupon as expired', 'stackless-theme' ), value: 'mark' },
								{ label: __( 'Hide the coupon', 'stackless-theme' ), value: 'hide' }
							],
							onChange: function ( v ) { set( { whenExpired: v } ); },
							__nextHasNoMarginBottom: true
						} ) ),
						over && a.whenExpired === 'hide' && el( c.Notice, { status: 'warning', isDismissible: false }, __( 'This coupon has ended and is hidden on the site.', 'stackless-theme' ) )
					)
				),
				el( 'div', blockProps,
					el( RichText, {
						tagName: 'div',
						className: 'stb-coupon-discount',
						value: a.discount,
						allowedFormats: [],
						placeholder: __( '40% OFF', 'stackless-theme' ),
						onChange: function ( v ) { set( { discount: v } ); }
					} ),
					el( 'div', { className: 'stb-coupon-body' },
						el( RichText, {
							tagName: 'p',
							className: 'stb-coupon-title',
							value: a.title,
							allowedFormats: [ 'core/bold', 'core/italic' ],
							placeholder: __( 'What the deal is', 'stackless-theme' ),
							onChange: function ( v ) { set( { title: v } ); }
						} ),
						el( RichText, {
							tagName: 'p',
							className: 'stb-coupon-desc',
							value: a.description,
							allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							placeholder: __( 'Terms, or who it is for', 'stackless-theme' ),
							onChange: function ( v ) { set( { description: v } ); }
						} ),
						a.expires && el( 'p', { className: 'stb-coupon-expiry' },
							window.StacklessBlocks.icon( 'span', 'stb-icon-clock' ),
							' ',
							/* translators: %s: a date, e.g. December 31, 2026. */
							wp.i18n.sprintf( over ? __( 'Expired %s', 'stackless-theme' ) : __( 'Expires %s', 'stackless-theme' ), day( a.expires ) )
						)
					),
					el( 'div', { className: 'stb-coupon-actions' },
						a.code && el( 'div', { className: 'stb-coupon-code' },
							el( 'code', { className: 'stb-coupon-code-text' }, a.code ),
							el( 'span', { className: 'stb-coupon-copy' }, window.StacklessBlocks.icon( 'span', 'stb-icon-copy' ), ' ', __( 'Copy', 'stackless-theme' ) )
						),
						el( 'span', { className: 'button stb-coupon-button' }, a.buttonText || __( 'Get Deal', 'stackless-theme' ) )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
