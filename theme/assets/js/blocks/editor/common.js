/**
 * Shared helpers for the Stackless block editor scripts.
 *
 * wp_localize_script() prints the StacklessBlocks object (colors, popups,
 * icons, iconSvg) before this file runs, so everything here extends that
 * object and never replaces it.
 */
( function ( wp ) {
	var el = wp.element.createElement;

	window.StacklessBlocks = window.StacklessBlocks || {};

	var SB = window.StacklessBlocks;

	// The block scripts read these when they load. Fill in any key that was
	// not localized so a missing one cannot stop every block from registering.
	SB.icons       = SB.icons || [];
	SB.iconSvg     = SB.iconSvg || {};
	SB.popups      = SB.popups || [];
	SB.colors      = SB.colors || {};
	SB.colors.slug = SB.colors.slug || {};
	SB.colors.hex  = SB.colors.hex || {};

	/**
	 * Build an icon element for an editor preview.
	 *
	 * Stored icon values are icon-font class names such as `stb-icon-bolt`.
	 * There is no icon font here, so the matching inline SVG is printed inside
	 * the element that carries the class. An unknown value still returns the
	 * element with its classes, only empty.
	 *
	 * @param {string} tag        Element tag, e.g. 'i' or 'span'.
	 * @param {string} value      Icon class, e.g. 'stb-icon-bolt'.
	 * @param {string} className  Optional extra classes, printed before the icon class.
	 * @param {Object} extraProps Optional extra props, e.g. { style: { color: '#000' } }.
	 * @return {Object} Element.
	 */
	SB.icon = function ( tag, value, className, extraProps ) {
		var props = {},
			icon  = value || '',
			svg   = icon ? SB.iconSvg[ icon ] : '',
			key;

		if ( extraProps ) {
			for ( key in extraProps ) {
				if ( Object.prototype.hasOwnProperty.call( extraProps, key ) ) {
					props[ key ] = extraProps[ key ];
				}
			}
		}

		props.className      = ( className ? className + ' ' : '' ) + icon;
		props['aria-hidden'] = 'true';

		if ( svg ) {
			props.dangerouslySetInnerHTML = { __html: svg };
		}

		return el( tag, props );
	};

	SB.cardIcons = SB.cardIcons || {};

	/**
	 * Build one of the card blocks' small inline icons (version tag, forks,
	 * license, author, date) for an editor preview. The SVG comes from the
	 * localized cardIcons list; an unknown name returns an empty element.
	 *
	 * @param {string} name      Key in StacklessBlocks.cardIcons, e.g. 'tag'.
	 * @param {string} className Class for the wrapper. Defaults to 'stb-card-icon'.
	 * @return {Object} Element.
	 */
	SB.cardIcon = function ( name, className ) {
		return el( 'span', {
			className: className === undefined ? 'stb-card-icon' : className,
			'aria-hidden': 'true',
			dangerouslySetInnerHTML: { __html: SB.cardIcons[ name ] || '' }
		} );
	};

	/**
	 * Ask the server to look something up for a card (a page's preview, an app). Resolves with
	 * the data; rejects with the server's message, or '' when the request itself failed, so each
	 * block words its own error.
	 *
	 * @param {string} action The admin-ajax action.
	 * @param {string} url    The address to look up.
	 * @return {Promise} Resolves with the fields for the block's attributes.
	 */
	SB.cardLookup = function ( action, url ) {
		var settings = window.StacklessCardImages,
			body = new window.FormData();

		if ( ! settings ) {
			return Promise.reject( '' );
		}
		body.append( 'action', action );
		body.append( 'nonce', settings.nonce );
		body.append( 'url', SB.text( url ).trim() );

		return window.fetch( settings.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( result ) {
				if ( result && result.success ) {
					return result.data || {};
				}
				throw ( result && 'string' === typeof result.data ? result.data : '' );
			}, function () {
				throw '';
			} );
	};

	/*
	 * Helpers for the blocks' transforms to and from core blocks.
	 */

	/** An attribute as a string: '' when unset. */
	SB.text = function ( value ) {
		return value === undefined || value === null ? '' : String( value );
	};

	/** The content of a block's text blocks (paragraphs, headings), joined. */
	SB.innerText = function ( blocks, glue ) {
		return ( blocks || [] ).map( function ( block ) {
			return block.attributes && block.attributes.content ? String( block.attributes.content ) : '';
		} ).filter( Boolean ).join( glue === undefined ? '<br>' : glue );
	};

	/** Blocks for a piece of stored HTML. A bare line of text becomes a paragraph. */
	SB.htmlToBlocks = function ( html ) {
		html = SB.text( html ).trim();
		if ( ! html ) {
			return [];
		}
		if ( ! /<(?:p|ul|ol|h[1-6]|blockquote|figure|table|pre|div)\b/i.test( html ) ) {
			html = '<p>' + html.replace( /\n{2,}/g, '</p><p>' ).replace( /\n/g, '<br>' ) + '</p>';
		}
		return wp.blocks.rawHandler( { HTML: html } );
	};

	/**
	 * A Callout's or Content Upgrade's parts as core blocks: its title as a heading, its text as
	 * paragraphs, its list, and its button.
	 */
	SB.boxToBlocks = function ( attributes ) {
		var createBlock = wp.blocks.createBlock,
			list = SB.text( attributes.list ).trim(),
			blocks = [];

		if ( attributes.title ) {
			blocks.push( createBlock( 'core/heading', { level: 3, content: SB.text( attributes.title ) } ) );
		}
		blocks = blocks.concat( SB.htmlToBlocks( attributes.text ) );
		if ( list ) {
			if ( ! /<li\b/i.test( list ) ) {
				list = list.split( /\r\n|\r|\n/ ).filter( Boolean ).map( function ( line ) {
					return '<li>' + line + '</li>';
				} ).join( '' );
			}
			blocks = blocks.concat( SB.htmlToBlocks( '<ul>' + list + '</ul>' ) );
		}
		if ( attributes.buttonText && attributes.url ) {
			blocks.push( createBlock( 'core/buttons', {}, [
				createBlock( 'core/button', { text: SB.text( attributes.buttonText ), url: attributes.url } )
			] ) );
		}
		return blocks;
	};
} )( window.wp );
