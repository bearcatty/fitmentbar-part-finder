( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;

	blocks.registerBlockType( 'fitmentbar/part-finder', {
		title: __( 'FitmentBar Part Finder', 'fitmentbar-part-finder' ),
		description: __( 'Embed a fast FitmentBar compatibility search bar, product Fit Badge, or Compatibility Table.', 'fitmentbar-part-finder' ),
		icon: 'search',
		category: 'widgets',
		keywords: [
			__( 'part finder', 'fitmentbar-part-finder' ),
			__( 'year make model', 'fitmentbar-part-finder' ),
			__( 'fitment', 'fitmentbar-part-finder' ),
		],
		attributes: {
			mode: { type: 'string', default: 'finder' },
			catalogId: { type: 'string', default: '' },
			layout: { type: 'string', default: '' },
			theme: { type: 'string', default: '' },
			locale: { type: 'string', default: '' },
			sku: { type: 'string', default: '' },
		},

		edit: function ( props ) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps( {
				style: {
					padding: '16px 20px',
					border: '1px dashed #94a3b8',
					borderRadius: '8px',
					backgroundColor: '#f8fafc',
					color: '#0f172a',
					fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
				},
			} );

			var modeLabels = {
				finder: __( 'Compatibility Search Bar (Make / Model / Year / OEM#)', 'fitmentbar-part-finder' ),
				badge: __( 'Product-Page "Confirmed Fit" Badge', 'fitmentbar-part-finder' ),
				table: __( 'Product-Page Compatibility Table', 'fitmentbar-part-finder' ),
			};

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'FitmentBar Display Settings', 'fitmentbar-part-finder' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Display Mode', 'fitmentbar-part-finder' ),
							value: attrs.mode,
							options: [
								{ label: __( 'Part Finder Search Bar', 'fitmentbar-part-finder' ), value: 'finder' },
								{ label: __( 'Product Fit Badge', 'fitmentbar-part-finder' ), value: 'badge' },
								{ label: __( 'Compatibility Table', 'fitmentbar-part-finder' ), value: 'table' },
							],
							onChange: function ( val ) {
								setAttributes( { mode: val } );
							},
						} ),
						el( TextControl, {
							label: __( 'Catalog ID Override (optional)', 'fitmentbar-part-finder' ),
							help: __( 'Leave blank to use the default Catalog ID from WooCommerce > FitmentBar settings.', 'fitmentbar-part-finder' ),
							value: attrs.catalogId,
							placeholder: 'cat_a1b2c3d4e5f6',
							onChange: function ( val ) {
								setAttributes( { catalogId: val } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Layout Override', 'fitmentbar-part-finder' ),
							value: attrs.layout,
							options: [
								{ label: __( 'Use Plugin Default', 'fitmentbar-part-finder' ), value: '' },
								{ label: __( 'Compact Horizontal Bar', 'fitmentbar-part-finder' ), value: 'compact' },
								{ label: __( 'Full Card Layout', 'fitmentbar-part-finder' ), value: 'card' },
							],
							onChange: function ( val ) {
								setAttributes( { layout: val } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Theme Override', 'fitmentbar-part-finder' ),
							value: attrs.theme,
							options: [
								{ label: __( 'Use Plugin Default', 'fitmentbar-part-finder' ), value: '' },
								{ label: __( 'Light', 'fitmentbar-part-finder' ), value: 'light' },
								{ label: __( 'Dark', 'fitmentbar-part-finder' ), value: 'dark' },
							],
							onChange: function ( val ) {
								setAttributes( { theme: val } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Language Override', 'fitmentbar-part-finder' ),
							value: attrs.locale,
							options: [
								{ label: __( 'Use Plugin Default', 'fitmentbar-part-finder' ), value: '' },
								{ label: 'English (en)', value: 'en' },
								{ label: 'Deutsch (de)', value: 'de' },
								{ label: '日本語 (ja)', value: 'ja' },
								{ label: 'Français (fr)', value: 'fr' },
								{ label: 'Español (es)', value: 'es' },
							],
							onChange: function ( val ) {
								setAttributes( { locale: val } );
							},
						} ),
						attrs.mode !== 'finder'
							? el( TextControl, {
									label: __( 'Product SKU (optional on WooCommerce product pages)', 'fitmentbar-part-finder' ),
									help: __( 'Leave blank on a WooCommerce Product page to read the product SKU automatically.', 'fitmentbar-part-finder' ),
									value: attrs.sku,
									onChange: function ( val ) {
										setAttributes( { sku: val } );
									},
							  } )
							: null
					)
				),
				el(
					'div',
					blockProps,
					el( 'strong', { style: { display: 'block', marginBottom: '4px' } }, 'FitmentBar' ),
					el( 'span', { style: { fontSize: '13px', color: '#475569' } }, modeLabels[ attrs.mode ] || modeLabels.finder ),
					attrs.catalogId
						? el( 'div', { style: { marginTop: '6px', fontSize: '12px', color: '#0f766e' } }, 'Catalog: ' + attrs.catalogId )
						: null
				)
			);
		},

		save: function () {
			// Dynamic server-side rendered block.
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
