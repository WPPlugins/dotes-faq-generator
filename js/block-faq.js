/**
 * Block "dotes-faq/faq": editor UI. Rendering is done on the server.
 */
( function ( wp, data ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var Placeholder = wp.components.Placeholder;
	var ServerSideRender = wp.serverSideRender;

	data = data || {};
	var groups = data.groups || [];
	var categories = data.categories || [];
	var modes = data.modes || {};

	var groupOptions = [ { value: 0, label: __( '— Select a FAQ —', 'dotes-faq-generator' ) } ].concat( groups );
	var categoryOptions = [ { value: '', label: __( '— All categories —', 'dotes-faq-generator' ) } ].concat( categories );
	var modeOptions = [ { value: '', label: __( 'Default (plugin settings)', 'dotes-faq-generator' ) } ];
	Object.keys( modes ).forEach( function ( key ) {
		modeOptions.push( { value: key, label: modes[ key ] } );
	} );

	wp.blocks.registerBlockType( 'dotes-faq/faq', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var inspector = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __( 'FAQ', 'dotes-faq-generator' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'FAQ group', 'dotes-faq-generator' ),
						value: attributes.id,
						options: groupOptions,
						onChange: function ( value ) {
							setAttributes( { id: parseInt( value, 10 ) || 0 } );
						},
					} ),
					! attributes.id &&
						el( SelectControl, {
							label: __( 'Category', 'dotes-faq-generator' ),
							help: __( 'Without a group, the block lists the FAQs of this category (or all FAQs).', 'dotes-faq-generator' ),
							value: attributes.category,
							options: categoryOptions,
							onChange: function ( value ) {
								setAttributes( { category: value } );
							},
						} ),
					! attributes.id &&
						el( TextControl, {
							type: 'number',
							label: __( 'Maximum number of questions', 'dotes-faq-generator' ),
							help: __( '0 uses the plugin setting.', 'dotes-faq-generator' ),
							value: attributes.limit,
							min: 0,
							onChange: function ( value ) {
								setAttributes( { limit: parseInt( value, 10 ) || 0 } );
							},
						} ),
					el( SelectControl, {
						label: __( 'Display mode', 'dotes-faq-generator' ),
						value: attributes.toggle,
						options: modeOptions,
						onChange: function ( value ) {
							setAttributes( { toggle: value } );
						},
					} ),
					! attributes.id &&
						el( TextControl, {
							label: __( 'Title', 'dotes-faq-generator' ),
							value: attributes.title,
							onChange: function ( value ) {
								setAttributes( { title: value } );
							},
						} ),
					! attributes.id &&
						el( ToggleControl, {
							label: __( 'Show search field', 'dotes-faq-generator' ),
							checked: !! attributes.search,
							onChange: function ( value ) {
								setAttributes( { search: value } );
							},
						} )
				)
			);

			var preview = ServerSideRender
				? el( ServerSideRender, { block: 'dotes-faq/faq', attributes: attributes } )
				: el( Placeholder, { icon: 'editor-help', label: __( 'FAQ (Dotes)', 'dotes-faq-generator' ) } );

			return el( 'div', blockProps, inspector, preview );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp, window.dotesFaqBlock );
