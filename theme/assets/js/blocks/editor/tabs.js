/**
 * Stackless block editor script: Tabs and Tab.
 *
 * Block names, attributes and save output are a storage contract: content
 * saved with them has to keep parsing. Do not rename or drop attributes
 * here. Both blocks save only their inner blocks; PHP renders the markup.
 *
 * The editor shows one Tab at a time. Which one is open is not saved: the
 * published block always opens on its first tab.
 */
( function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType,
		createBlock = wp.blocks.createBlock,
		el = wp.element.createElement,
		Fragment = wp.element.Fragment,
		useState = wp.element.useState,
		useEffect = wp.element.useEffect,
		useSelect = wp.data.useSelect,
		useDispatch = wp.data.useDispatch,
		be = wp.blockEditor,
		InnerBlocks = be.InnerBlocks,
		InspectorControls = be.InspectorControls,
		RichText = be.RichText,
		useBlockProps = be.useBlockProps,
		useInnerBlocksProps = be.useInnerBlocksProps,
		c = wp.components,
		__ = wp.i18n.__,
		sprintf = wp.i18n.sprintf;

	function text( value ) {
		return window.StacklessBlocks.text( value );
	}

	// A title is plain text on the page, so markup from another block's rich text is dropped.
	function plain( html ) {
		return text( html ).replace( /<[^>]+>/g, '' );
	}

	function fallbackTitle( index ) {
		/* translators: %d: the tab's position, starting at 1. */
		return sprintf( __( 'Tab %d', 'stackless-theme' ), index + 1 );
	}

	function tab( title, innerBlocks ) {
		return createBlock( 'stackless/tab', { title: plain( title ) }, innerBlocks || [] );
	}

	registerBlockType( 'stackless/tabs', {
		apiVersion: 3,
		title: __( 'Tabs', 'stackless-theme' ),
		description: __( 'Panels of content behind a row of tabs.', 'stackless-theme' ),
		icon: 'category',
		category: 'stackless',
		keywords: [ 'tabs', 'tabbed', 'panels', 'switcher' ],
		styles: [
			{ name: 'default', label: __( 'Default', 'stackless-theme' ), isDefault: true },
			{ name: 'pills', label: __( 'Pills', 'stackless-theme' ) },
			{ name: 'boxed', label: __( 'Boxed', 'stackless-theme' ) }
		],
		attributes: {
			label: { type: 'string', default: '' },
			justify: { type: 'string', default: 'start' },
			phone: { type: 'string', default: 'accordion' }
		},
		transforms: {
			from: [
				{
					// Several Details blocks, selected together: each becomes a tab.
					type: 'block',
					isMultiBlock: true,
					blocks: [ 'core/details' ],
					transform: function ( attributesList, innerBlocksList ) {
						return createBlock( 'stackless/tabs', {}, attributesList.map( function ( attributes, i ) {
							return tab( attributes.summary, innerBlocksList[ i ] );
						} ) );
					}
				},
				{
					type: 'block',
					blocks: [ 'core/accordion' ],
					transform: function ( attributes, innerBlocks ) {
						return createBlock( 'stackless/tabs', {}, ( innerBlocks || [] ).map( function ( item ) {
							var title = '', body = [];
							( item.innerBlocks || [] ).forEach( function ( part ) {
								if ( part.name === 'core/accordion-heading' ) title = part.attributes.title;
								if ( part.name === 'core/accordion-panel' ) body = part.innerBlocks || [];
							} );
							return tab( title, body );
						} ) );
					}
				}
			],
			to: [
				{
					type: 'block',
					blocks: [ 'core/details' ],
					transform: function ( attributes, innerBlocks ) {
						return ( innerBlocks || [] ).map( function ( item ) {
							return createBlock( 'core/details', { summary: text( item.attributes.title ) }, item.innerBlocks );
						} );
					}
				},
				{
					type: 'block',
					blocks: [ 'core/accordion' ],
					transform: function ( attributes, innerBlocks ) {
						return createBlock( 'core/accordion', {}, ( innerBlocks || [] ).map( function ( item ) {
							return createBlock( 'core/accordion-item', {}, [
								createBlock( 'core/accordion-heading', { title: text( item.attributes.title ) } ),
								createBlock( 'core/accordion-panel', {}, item.innerBlocks )
							] );
						} ) );
					}
				}
			],
			// Ungroup, in the block's options menu: each tab's title becomes a heading above its blocks.
			ungroup: function ( attributes, innerBlocks ) {
				var blocks = [];
				( innerBlocks || [] ).forEach( function ( item ) {
					if ( item.attributes.title ) {
						blocks.push( createBlock( 'core/heading', { level: 3, content: text( item.attributes.title ) } ) );
					}
					blocks = blocks.concat( item.innerBlocks || [] );
				} );
				return blocks;
			}
		},
		edit: function ( props ) {
			var a = props.attributes,
				clientId = props.clientId,
				state = useState( 0 ),
				open = state[ 0 ],
				setOpen = state[ 1 ],
				actions = useDispatch( 'core/block-editor' );

			var tabs = useSelect( function ( select ) {
				return select( 'core/block-editor' ).getBlocks( clientId );
			}, [ clientId ] );

			// The tab that holds the selection, so picking a block in the List View opens its tab.
			var selected = useSelect( function ( select ) {
				var editor = select( 'core/block-editor' ),
					order = editor.getBlockOrder( clientId ),
					i;
				for ( i = 0; i < order.length; i++ ) {
					if ( editor.isBlockSelected( order[ i ] ) || editor.hasSelectedInnerBlock( order[ i ], true ) ) {
						return i;
					}
				}
				return -1;
			}, [ clientId ] );

			useEffect( function () {
				if ( selected > -1 ) {
					setOpen( selected );
				}
			}, [ selected ] );

			var current = Math.max( 0, Math.min( open, tabs.length - 1 ) );

			var blockProps = useBlockProps( {
				className: 'stb-tabs stb-tabs-editor' + ( a.justify === 'center' || a.justify === 'fill' ? ' is-justify-' + a.justify : '' )
			} );
			var innerProps = useInnerBlocksProps( { className: 'stb-tabs-panels' }, {
				allowedBlocks: [ 'stackless/tab' ],
				template: [
					[ 'stackless/tab', { title: fallbackTitle( 0 ) } ],
					[ 'stackless/tab', { title: fallbackTitle( 1 ) } ]
				],
				orientation: 'horizontal',
				renderAppender: false
			} );

			var addTab = function () {
				actions.insertBlock( createBlock( 'stackless/tab', {} ), tabs.length, clientId, false );
				setOpen( tabs.length );
			};

			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Settings', 'stackless-theme' ), initialOpen: true },
						el( c.SelectControl, {
							label: __( 'Tab alignment', 'stackless-theme' ),
							value: a.justify,
							options: [
								{ label: __( 'Start', 'stackless-theme' ), value: 'start' },
								{ label: __( 'Center', 'stackless-theme' ), value: 'center' },
								{ label: __( 'Fill the row', 'stackless-theme' ), value: 'fill' }
							],
							onChange: function ( v ) { props.setAttributes( { justify: v } ); }
						} ),
						el( c.SelectControl, {
							label: __( 'On phones', 'stackless-theme' ),
							help: __( 'An accordion stacks the tabs, so no title is cut off or scrolled out of view.', 'stackless-theme' ),
							value: a.phone,
							options: [
								{ label: __( 'Accordion', 'stackless-theme' ), value: 'accordion' },
								{ label: __( 'A row of tabs that scrolls', 'stackless-theme' ), value: 'scroll' }
							],
							onChange: function ( v ) { props.setAttributes( { phone: v } ); }
						} ),
						el( c.TextControl, {
							label: __( 'Label', 'stackless-theme' ),
							help: __( 'Says what the tabs are for to people using a screen reader. Not shown on the page.', 'stackless-theme' ),
							value: a.label,
							onChange: function ( v ) { props.setAttributes( { label: v } ); }
						} )
					)
				),
				el( 'div', blockProps,
					// Only the open tab's blocks show; the others stay in the document.
					el( 'style', null, '#block-' + clientId + ' > .stb-tabs-panels > .wp-block-stackless-tab:not(:nth-child(' + ( current + 1 ) + ')){display:none}' ),
					el( 'div', { className: 'stb-tabs-list' },
						tabs.map( function ( item, i ) {
							return el( 'div', {
								key: item.clientId,
								className: 'stb-tabs-tab' + ( i === current ? ' is-active' : '' ),
								onClick: function () { setOpen( i ); }
							},
								el( RichText, {
									tagName: 'span',
									value: item.attributes.title,
									allowedFormats: [],
									withoutInteractiveFormatting: true,
									placeholder: fallbackTitle( i ),
									onChange: function ( v ) { actions.updateBlockAttributes( item.clientId, { title: v } ); }
								} )
							);
						} ),
						// A plain button with its own drawing: the editor's canvas has no icon font.
						el( 'button', {
							type: 'button',
							className: 'stb-tabs-add',
							'aria-label': __( 'Add a tab', 'stackless-theme' ),
							title: __( 'Add a tab', 'stackless-theme' ),
							onClick: addTab
						},
							el( 'svg', { xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: 20, height: 20, 'aria-hidden': 'true', focusable: 'false' },
								el( 'path', { d: 'M11 12.5V17.5H12.5V12.5H17.5V11H12.5V6H11V11H6V12.5H11Z', fill: 'currentColor' } )
							)
						)
					),
					el( 'div', innerProps )
				)
			);
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );

	registerBlockType( 'stackless/tab', {
		apiVersion: 3,
		title: __( 'Tab', 'stackless-theme' ),
		description: __( 'One tab: its title and the blocks it shows.', 'stackless-theme' ),
		parent: [ 'stackless/tabs' ],
		icon: 'category',
		attributes: {
			title: { type: 'string', default: '' }
		},
		edit: function ( props ) {
			var innerProps = useInnerBlocksProps( useBlockProps( { className: 'stb-tab-panel' } ), {
				template: [ [ 'core/paragraph', { placeholder: __( 'What this tab shows…', 'stackless-theme' ) } ] ],
				templateLock: false
			} );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Settings', 'stackless-theme' ), initialOpen: true },
						el( c.TextControl, {
							label: __( 'Tab title', 'stackless-theme' ),
							value: plain( props.attributes.title ),
							onChange: function ( v ) { props.setAttributes( { title: v } ); }
						} )
					)
				),
				el( 'div', innerProps )
			);
		},
		save: function () {
			return el( InnerBlocks.Content, {} );
		}
	} );
} )( window.wp );
