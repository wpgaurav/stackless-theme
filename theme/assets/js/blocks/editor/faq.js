/**
 * Stackless block editor script: FAQ and FAQ Item.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename, add or drop attributes
 * here.
 */
( function ( wp ) {
	var registerBlockType  = wp.blocks.registerBlockType,
		el                 = wp.element.createElement,
		Fragment           = wp.element.Fragment,
		InnerBlocks        = wp.blockEditor.InnerBlocks,
		InspectorControls  = wp.blockEditor.InspectorControls,
		RichText           = wp.blockEditor.RichText,
		useBlockProps      = wp.blockEditor.useBlockProps,
		useInnerBlocksProps = wp.blockEditor.useInnerBlocksProps,
		useSelect          = wp.data.useSelect,
		PanelBody          = wp.components.PanelBody,
		ToggleControl      = wp.components.ToggleControl,
		__                 = wp.i18n.__;

	/* ------------------------------------------------------------------ */
	/*  Parent: FAQ container                                              */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'stackless/faq', {
		apiVersion: 3,
		title: __( 'FAQ', 'stackless-theme' ),
		description: __( 'Create a schema-ready FAQ section with accordions.', 'stackless-theme' ),
		icon: 'editor-help',
		category: 'stackless',
		transforms: {
			from: [
				// One or several Details blocks: each becomes a question.
				{
					type: 'block',
					isMultiBlock: true,
					blocks: [ 'core/details' ],
					transform: function ( attributesList, innerBlocksList ) {
						var SB = window.StacklessBlocks;
						return wp.blocks.createBlock( 'stackless/faq', {}, attributesList.map( function ( attributes, i ) {
							return wp.blocks.createBlock( 'stackless/faq-item', { question: SB.text( attributes.summary ) }, innerBlocksList[ i ] || [] );
						} ) );
					}
				},
				{
					type: 'block',
					blocks: [ 'core/accordion' ],
					transform: function ( attributes, innerBlocks ) {
						var SB = window.StacklessBlocks;
						var items = ( innerBlocks || [] ).map( function ( item ) {
							var question = '', answer = [];
							( item.innerBlocks || [] ).forEach( function ( part ) {
								if ( part.name === 'core/accordion-heading' ) question = SB.text( part.attributes.title );
								if ( part.name === 'core/accordion-panel' ) answer = part.innerBlocks || [];
							} );
							return wp.blocks.createBlock( 'stackless/faq-item', { question: question }, answer );
						} );
						return wp.blocks.createBlock( 'stackless/faq', { multiOpen: ! attributes.autoclose }, items );
					}
				}
			],
			// An answer still held in the old attribute is turned into blocks on the way out.
			to: [
				{
					type: 'block',
					blocks: [ 'core/details' ],
					transform: function ( attributes, innerBlocks ) {
						var SB = window.StacklessBlocks;
						return ( innerBlocks || [] ).map( function ( item ) {
							var answer = item.innerBlocks.length ? item.innerBlocks : SB.htmlToBlocks( item.attributes.answer );
							return wp.blocks.createBlock( 'core/details', { summary: SB.text( item.attributes.question ) }, answer );
						} );
					}
				},
				{
					type: 'block',
					blocks: [ 'core/accordion' ],
					transform: function ( attributes, innerBlocks ) {
						var SB = window.StacklessBlocks;
						return wp.blocks.createBlock( 'core/accordion', { autoclose: ! attributes.multiOpen }, ( innerBlocks || [] ).map( function ( item ) {
							var answer = item.innerBlocks.length ? item.innerBlocks : SB.htmlToBlocks( item.attributes.answer );
							return wp.blocks.createBlock( 'core/accordion-item', {}, [
								wp.blocks.createBlock( 'core/accordion-heading', { title: SB.text( item.attributes.question ) } ),
								wp.blocks.createBlock( 'core/accordion-panel', {}, answer )
							] );
						} ) );
					}
				}
			]
		},
		attributes: {
			schemaEnabled: { type: 'boolean', default: true },
			multiOpen: {
				type: 'boolean',
				default: false
			},
			firstOpen: {
				type: 'boolean',
				default: true
			}
		},
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'faq-editor' } );

			return el( Fragment, null,
				el( InspectorControls, null,
					el( PanelBody, { title: __( 'Settings', 'stackless-theme' ), initialOpen: true },
					el( ToggleControl, { label: __( 'Include FAQ schema', 'stackless-theme' ), help: __( 'Optional vocabulary for other consumers. Google no longer displays FAQ rich results.', 'stackless-theme' ), checked: a.schemaEnabled, onChange: function(v) { props.setAttributes({schemaEnabled:v}); } } ),
						el( ToggleControl, {
							label: __( 'Allow multiple open', 'stackless-theme' ),
							help: __( 'When enabled, opening one item does not close others.', 'stackless-theme' ),
							checked: a.multiOpen,
							onChange: function ( v ) { props.setAttributes( { multiOpen: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'First item open by default', 'stackless-theme' ),
							checked: a.firstOpen,
							onChange: function ( v ) { props.setAttributes( { firstOpen: v } ); }
						} )
					)
				),
				el( 'div', blockProps,
					el( InnerBlocks, {
						allowedBlocks: [ 'stackless/faq-item' ],
						template: [ [ 'stackless/faq-item' ] ]
					} )
				)
			);
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );

	/* ------------------------------------------------------------------ */
	/*  Child: FAQ item                                                    */
	/* ------------------------------------------------------------------ */

	// What an answer can hold. No headings: the question is the heading.
	var ANSWER_BLOCKS = [ 'core/paragraph', 'core/list', 'core/image', 'core/buttons', 'core/table', 'core/quote' ];
	var ANSWER_TEMPLATE = [ [ 'core/paragraph', { placeholder: __( 'Write the answer…', 'stackless-theme' ) } ] ];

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
	 * A legacy `answer` string as blocks.
	 *
	 * The front end ran the string through wpautop(): a blank line starts a paragraph, and so do
	 * two line breaks in a row, which is what pressing Enter twice left in the old field. A single
	 * newline or <br> is a line break. Inline markup stays, as the paragraph's rich text.
	 */
	function legacyBlocks( html ) {
		html = String( null == html ? '' : html ).replace( /\r\n?/g, '\n' );

		// A hand-written answer can carry a list or a table. Those are blocks now, so the paste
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

	registerBlockType( 'stackless/faq-item', {
		apiVersion: 3,
		title: __( 'FAQ Item', 'stackless-theme' ),
		description: __( 'A single question and answer pair.', 'stackless-theme' ),
		parent: [ 'stackless/faq' ],
		icon: 'editor-help',
		// `answer` stays declared so content that still carries it keeps parsing; the deprecation
		// below moves it into blocks when the item is edited.
		attributes: {
			question: { type: 'string' },
			answer: { type: 'string' }
		},
		deprecated: [
			{
				// The answer was one `answer` string and save returned nothing. That markup is a
				// self-closing comment, which still validates against a save of nothing but inner
				// blocks, so without isEligible the editor would never run this and would drop
				// the answer on save.
				isEligible: function ( attributes ) { return 'string' === typeof attributes.answer && '' !== attributes.answer.replace( /\s+/g, '' ); },
				attributes: {
					question: { type: 'string' },
					answer: { type: 'string' }
				},
				supports: CHILD_SUPPORTS,
				save: function () { return null; },
				migrate: function ( attributes, innerBlocks ) {
					var newAttrs = Object.assign( {}, attributes );
					delete newAttrs.answer;
					return [ newAttrs, hasContent( innerBlocks ) ? innerBlocks : legacyBlocks( attributes.answer ) ];
				}
			}
		],
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'faq-item-editor' } );
			var isEmpty = useSelect( function ( select ) {
				return ! select( 'core/block-editor' ).getBlockOrder( props.clientId ).length;
			}, [ props.clientId ] );
			// With every block removed the answer would collapse to its padding; the button
			// appender leaves something to click.
			var answerProps = useInnerBlocksProps( { className: 'faq-a' }, {
				allowedBlocks: ANSWER_BLOCKS,
				template: ANSWER_TEMPLATE,
				templateLock: false,
				renderAppender: isEmpty ? InnerBlocks.ButtonBlockAppender : undefined
			} );

			return el( 'div', blockProps,
				el( 'div', { className: 'faq-q' },
					el( RichText, {
						tagName: 'p',
						className: 'faq-q-text',
						value: a.question,
						placeholder: __( 'Write your question…', 'stackless-theme' ),
						onChange: function ( val ) { props.setAttributes( { question: val } ); }
					} )
				),
				el( 'div', answerProps )
			);
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );
} )( window.wp );
