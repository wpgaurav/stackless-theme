/**
 * Stackless block editor script: Steps and Step.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename, add or drop attributes
 * here. A Step's body moved from the `text` attribute to inner blocks; the
 * deprecation below upgrades the old form when it is edited.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		el = wp.element.createElement,
		InnerBlocks = wp.blockEditor.InnerBlocks,
		useBlockProps = wp.blockEditor.useBlockProps,
		useInnerBlocksProps = wp.blockEditor.useInnerBlocksProps,
		useSelect = wp.data.useSelect,
		__ = wp.i18n.__;

	// What a step's body can hold. No headings: the step has its own title.
	var BODY_BLOCKS = [ 'core/paragraph', 'core/list', 'core/image', 'core/buttons', 'core/table', 'core/quote' ];
	var BODY_TEMPLATE = [ [ 'core/paragraph', { placeholder: __( 'Describe the step…', 'stackless-theme' ) } ] ];

	// As PHP declares them for a child block (stackless_theme_blocks_supports()). A deprecation
	// reads only the attributes it knows, and these hand it the anchor, colors, spacing and type
	// an author set.
	var CHILD_SUPPORTS = {
		anchor: true,
		className: true,
		html: false,
		spacing: { padding: true },
		typography: { fontSize: true, lineHeight: true },
		color: { text: true, background: true }
	};

	/**
	 * A legacy `text` string as blocks.
	 *
	 * A blank line starts a paragraph, and so do two line breaks in a row, which is what pressing
	 * Enter twice left in the old field. A single newline or <br> is a line break. Inline markup
	 * stays, as the paragraph's rich text.
	 */
	function legacyBlocks( html ) {
		html = String( null == html ? '' : html ).replace( /\r\n?/g, '\n' );

		// A hand-written body can carry a list or a table. Those are blocks now, so the paste
		// pipeline sorts them out.
		if ( /<(?:ul|ol|dl|table|blockquote|pre|figure|img|h[1-6]|div|hr)\b/i.test( html ) && 'function' === typeof wp.blocks.rawHandler ) {
			try {
				var converted = wp.blocks.rawHandler( { HTML: wp.autop && wp.autop.autop ? wp.autop.autop( html ) : html } );
				if ( converted && converted.length ) {
					return converted;
				}
			} catch ( e ) {}
		}

		return html
			.replace( /<\/p\s*>/gi, '\n\n' )
			.replace( /<p(?:\s[^>]*)?>/gi, '' )
			.replace( /[ \t]*<br\s*\/?>[ \t]*\n?/gi, '\n' )
			.split( /\n\s*\n/ )
			.map( function ( part ) { return part.replace( /^\s+|\s+$/g, '' ).replace( /\s*\n\s*/g, '<br>' ); } )
			.filter( function ( part ) { return '' !== part; } )
			.map( function ( part ) { return wp.blocks.createBlock( 'core/paragraph', { content: part } ); } );
	}

	// PHP prints the inner blocks whenever they show something, and the old attribute only when
	// they do not. An empty paragraph shows nothing.
	function hasContent( innerBlocks ) {
		return ( innerBlocks || [] ).some( function ( block ) {
			return 'core/paragraph' !== block.name || '' !== String( ( block.attributes && block.attributes.content ) || '' ).replace( /\s+/g, '' );
		} );
	}

	registerBlockType( 'stackless/steps', {
		apiVersion: 3,
		title: __( 'Steps', 'stackless-theme' ),
		description: __( 'Create a sequence of steps.', 'stackless-theme' ),
		icon: 'editor-ol',
		category: 'stackless',
		// "Transform to" from an ordered core List: each item becomes a Step.
		transforms: {
			from: [ {
				type: 'block',
				blocks: [ 'core/list' ],
				isMatch: function ( attributes ) { return !! attributes.ordered; },
				transform: function ( attributes, innerBlocks ) {
					// The item's text is the step's first paragraph; a list nested in the item
					// comes along after it.
					var steps = ( innerBlocks || [] ).map( function ( b ) {
						var text = b.attributes && b.attributes.content ? String( b.attributes.content ) : '';
						var body = text ? [ wp.blocks.createBlock( 'core/paragraph', { content: text } ) ] : [];
						return wp.blocks.createBlock( 'stackless/step', {}, body.concat( b.innerBlocks || [] ) );
					} );
					return wp.blocks.createBlock( 'stackless/steps', {}, steps );
				}
			} ],
			// The reverse: a step's title, in bold, and its text become the list item; a list nested
			// in the step stays nested. Other blocks in a step have no place in a list item.
			to: [ {
				type: 'block',
				blocks: [ 'core/list' ],
				transform: function ( attributes, innerBlocks ) {
					var SB = window.StacklessBlocks;
					var items = ( innerBlocks || [] ).map( function ( step ) {
						var title = SB.text( step.attributes.title );
						var body = step.innerBlocks || [];
						var text = SB.innerText( body.filter( function ( b ) { return b.name !== 'core/list'; } ) ) || SB.text( step.attributes.text );
						var content = ( title ? '<strong>' + title + '</strong>' : '' ) + ( title && text ? ' ' : '' ) + text;
						return wp.blocks.createBlock( 'core/list-item', { content: content }, body.filter( function ( b ) { return b.name === 'core/list'; } ) );
					} );
					return wp.blocks.createBlock( 'core/list', { ordered: true }, items );
				}
			} ]
		},
		edit: function () {
			var blockProps = useBlockProps( { className: 'stb-steps-editor' } );
			return el(
				'div', blockProps,
				el( InnerBlocks, {
					allowedBlocks: [ 'stackless/step' ],
					template: [
						[ 'stackless/step', { number: '1' } ],
						[ 'stackless/step', { number: '2' } ]
					]
				} )
			);
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );

	registerBlockType( 'stackless/step', {
		apiVersion: 3,
		title: __( 'Step', 'stackless-theme' ),
		parent: [ 'stackless/steps' ],
		icon: 'editor-ol',
		// `text` stays declared so content that still carries it keeps parsing; the deprecation
		// below moves it into blocks when the step is edited.
		attributes: {
			number: { type: 'string' },
			title: { type: 'string' },
			text: { type: 'string' }
		},
		deprecated: [
			{
				// The body was one `text` string and save returned nothing. That markup is a
				// self-closing comment, which still validates against a save of nothing but inner
				// blocks, so without isEligible the editor would never run this and would drop
				// the text on save.
				isEligible: function ( attributes ) { return 'string' === typeof attributes.text && '' !== attributes.text.replace( /\s+/g, '' ); },
				attributes: {
					number: { type: 'string' },
					title: { type: 'string' },
					text: { type: 'string' }
				},
				supports: CHILD_SUPPORTS,
				save: function () { return null; },
				migrate: function ( attributes, innerBlocks ) {
					var newAttrs = Object.assign( {}, attributes );
					delete newAttrs.text;
					return [ newAttrs, hasContent( innerBlocks ) ? innerBlocks : legacyBlocks( attributes.text ) ];
				}
			}
		],
		edit: function ( props ) {
			var RichText = wp.blockEditor.RichText;
			var blockProps = useBlockProps( { className: 'stb-step-editor' } );
			var isEmpty = useSelect( function ( select ) {
				return ! select( 'core/block-editor' ).getBlockOrder( props.clientId ).length;
			}, [ props.clientId ] );
			// With every block removed the body would have no height at all; the button appender
			// leaves something to click.
			var bodyProps = useInnerBlocksProps( { className: 'stb-step-body-editor' }, {
				allowedBlocks: BODY_BLOCKS,
				template: BODY_TEMPLATE,
				templateLock: false,
				renderAppender: isEmpty ? InnerBlocks.ButtonBlockAppender : undefined
			} );
			return el(
				'div', blockProps,
				el( 'div', { className: 'stb-step-number-editor' },
					el( RichText, {
						tagName: 'span',
						value: props.attributes.number,
						placeholder: '#',
						onChange: function ( val ) { props.setAttributes( { number: val } ); }
					} )
				),
				el( 'div', { className: 'stb-step-content-editor' },
					// h4, as the front end prints it: step titles stay out of the table of contents.
					el( RichText, {
						tagName: 'h4',
						value: props.attributes.title,
						placeholder: __( 'Step Title', 'stackless-theme' ),
						onChange: function ( val ) { props.setAttributes( { title: val } ); }
					} ),
					el( 'div', bodyProps )
				)
			);
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );
} )( window.wp );
