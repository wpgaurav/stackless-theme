/**
 * Stackless block editor script: Timeline and Timeline Item.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename or drop attributes
 * here. Both blocks save only their inner blocks; PHP renders the markup.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		createBlock = wp.blocks.createBlock,
		el = wp.element.createElement,
		useSelect = wp.data.useSelect,
		be = wp.blockEditor,
		InnerBlocks = be.InnerBlocks,
		RichText = be.RichText,
		useBlockProps = be.useBlockProps,
		useInnerBlocksProps = be.useInnerBlocksProps,
		__ = wp.i18n.__;

	// What an entry's body can hold. No headings: the entry has its own title.
	var BODY_BLOCKS = [ 'core/paragraph', 'core/list', 'core/image', 'core/buttons', 'core/table', 'core/quote', 'core/code' ];
	var BODY_TEMPLATE = [ [ 'core/paragraph', { placeholder: __( 'What happened…', 'stackless-theme' ) } ] ];

	function text( value ) {
		return window.StacklessBlocks.text( value );
	}

	registerBlockType( 'stackless/timeline', {
		apiVersion: 3,
		title: __( 'Timeline', 'stackless-theme' ),
		description: __( 'Dated entries along a line, for histories, changelogs and roadmaps.', 'stackless-theme' ),
		icon: 'backup',
		category: 'stackless',
		keywords: [ 'timeline', 'history', 'changelog', 'roadmap', 'events' ],
		styles: [
			{ name: 'default', label: __( 'Default', 'stackless-theme' ), isDefault: true },
			{ name: 'alternating', label: __( 'Alternating', 'stackless-theme' ) }
		],
		transforms: {
			// A List: each item becomes an entry, with the item as its title and a nested list as
			// its body.
			from: [ {
				type: 'block',
				blocks: [ 'core/list' ],
				transform: function ( attributes, innerBlocks ) {
					return createBlock( 'stackless/timeline', {}, ( innerBlocks || [] ).map( function ( item ) {
						return createBlock( 'stackless/timeline-item', { title: text( item.attributes.content ) }, item.innerBlocks || [] );
					} ) );
				}
			} ],
			// The reverse: the date and the title, in bold, then the body's text. A list in the body
			// stays nested; other blocks have no place in a list item.
			to: [ {
				type: 'block',
				blocks: [ 'core/list' ],
				transform: function ( attributes, innerBlocks ) {
					var SB = window.StacklessBlocks;
					return createBlock( 'core/list', {}, ( innerBlocks || [] ).map( function ( item ) {
						var head = [ text( item.attributes.date ), text( item.attributes.title ) ].filter( Boolean ).join( ': ' );
						var body = item.innerBlocks || [];
						var rest = SB.innerText( body.filter( function ( b ) { return b.name !== 'core/list'; } ) );
						var content = ( head ? '<strong>' + head + '</strong>' : '' ) + ( head && rest ? ' ' : '' ) + rest;
						return createBlock( 'core/list-item', { content: content }, body.filter( function ( b ) { return b.name === 'core/list'; } ) );
					} ) );
				}
			} ]
		},
		edit: function () {
			var innerProps = useInnerBlocksProps( useBlockProps( { className: 'stb-timeline' } ), {
				allowedBlocks: [ 'stackless/timeline-item' ],
				template: [
					[ 'stackless/timeline-item', {} ],
					[ 'stackless/timeline-item', {} ],
					[ 'stackless/timeline-item', {} ]
				],
				renderAppender: InnerBlocks.ButtonBlockAppender
			} );
			return el( 'div', innerProps );
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );

	registerBlockType( 'stackless/timeline-item', {
		apiVersion: 3,
		title: __( 'Timeline Item', 'stackless-theme' ),
		description: __( 'One entry: a date, a title and what happened.', 'stackless-theme' ),
		parent: [ 'stackless/timeline' ],
		icon: 'backup',
		attributes: {
			date: { type: 'string', default: '' },
			title: { type: 'string', default: '' }
		},
		edit: function ( props ) {
			var blockProps = useBlockProps( { className: 'stb-timeline-item' } );
			var isEmpty = useSelect( function ( select ) {
				return ! select( 'core/block-editor' ).getBlockOrder( props.clientId ).length;
			}, [ props.clientId ] );
			// With every block removed the body would have no height; the button appender leaves
			// something to click.
			var bodyProps = useInnerBlocksProps( { className: 'stb-timeline-body' }, {
				allowedBlocks: BODY_BLOCKS,
				template: BODY_TEMPLATE,
				templateLock: false,
				renderAppender: isEmpty ? InnerBlocks.ButtonBlockAppender : undefined
			} );
			return el( 'div', blockProps,
				el( 'span', { className: 'stb-timeline-marker', 'aria-hidden': 'true' } ),
				el( 'div', { className: 'stb-timeline-content' },
					el( RichText, {
						tagName: 'p',
						className: 'stb-timeline-date',
						value: props.attributes.date,
						allowedFormats: [],
						placeholder: __( 'Date', 'stackless-theme' ),
						onChange: function ( v ) { props.setAttributes( { date: v } ); }
					} ),
					// h4, as the front end prints it: entry titles stay out of the table of contents.
					el( RichText, {
						tagName: 'h4',
						className: 'stb-timeline-title',
						value: props.attributes.title,
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
						placeholder: __( 'Title', 'stackless-theme' ),
						onChange: function ( v ) { props.setAttributes( { title: v } ); }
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
