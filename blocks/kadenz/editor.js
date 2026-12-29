/* Editor of the kadenz/widget block. Plain JavaScript, no build step. */
( function ( wp, settings ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var components = wp.components;
	var useState = wp.element.useState;
	// The global itself is only a compatibility layer in newer versions.
	var Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

	// Takes over the name when the field is left, so that half-typed names are
	// never asked for at Kadenz.
	function SlugControl( props ) {
		var state = useState( null );
		var draft = state[ 0 ];

		function commit() {
			if ( draft !== null ) {
				props.onCommit( draft );
				state[ 1 ]( null );
			}
		}

		return el( components.TextControl, {
			label: props.label,
			help: props.help,
			value: draft === null ? props.value : draft,
			onChange: state[ 1 ],
			onBlur: commit,
			onKeyDown: function ( event ) {
				if ( event.key === 'Enter' ) {
					commit();
				}
			},
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true
		} );
	}

	// An empty value means: use the default of Settings > Kadenz.
	function options( list ) {
		return [ { value: '', label: __( 'Site default', 'kadenz' ) } ].concat(
			list.map( function ( item ) {
				return { value: item[ 0 ], label: item[ 1 ] };
			} )
		);
	}

	function edit( props ) {
		var attributes = props.attributes;
		var yesNo = [ [ '1', __( 'Yes', 'kadenz' ) ], [ '0', __( 'No', 'kadenz' ) ] ];
		var slug = attributes.slug || settings.slug || '';

		function setter( key ) {
			return function ( value ) {
				var change = {};
				change[ key ] = value;
				props.setAttributes( change );
			};
		}

		function text( key, label, help, type ) {
			return el( components.TextControl, {
				key: key,
				label: label,
				help: help,
				type: type || 'text',
				min: type === 'number' ? 1 : undefined,
				max: type === 'number' ? 10 : undefined,
				value: attributes[ key ],
				onChange: setter( key ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			} );
		}

		function select( key, label, list ) {
			return el( components.SelectControl, {
				key: key,
				label: label,
				value: attributes[ key ],
				options: options( list ),
				onChange: setter( key ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			} );
		}

		var slugHelp = __( 'The last part of the address of your Kadenz profile.', 'kadenz' );

		var panel = el(
			wp.blockEditor.InspectorControls,
			{ key: 'panel' },
			el(
				components.PanelBody,
				{ title: __( 'Widget settings', 'kadenz' ) },
				el( SlugControl, {
					key: 'slug',
					label: __( 'Profile name (slug)', 'kadenz' ),
					help: slugHelp,
					value: attributes.slug,
					onCommit: setter( 'slug' )
				} ),
				select( 'show', __( 'Show', 'kadenz' ), [
					[ 'events', __( 'Dates', 'kadenz' ) ],
					[ 'slots', __( 'Open slots', 'kadenz' ) ],
					[ 'profile', __( 'Profile card', 'kadenz' ) ]
				] ),
				select( 'view', __( 'View', 'kadenz' ), [
					[ 'posters', __( 'Posters', 'kadenz' ) ],
					[ 'list', __( 'List', 'kadenz' ) ]
				] ),
				select( 'theme', __( 'Theme', 'kadenz' ), [
					[ 'dark', __( 'Dark', 'kadenz' ) ],
					[ 'light', __( 'Light', 'kadenz' ) ],
					[ 'site', __( 'Like this website', 'kadenz' ) ]
				] ),
				text( 'accent', __( 'Accent colour', 'kadenz' ), __( 'Six characters, for example c9a86f. Empty means site default.', 'kadenz' ) ),
				select( 'radius', __( 'Corners', 'kadenz' ), [
					[ '0', __( 'Square', 'kadenz' ) ],
					[ '6', __( 'Slightly rounded', 'kadenz' ) ],
					[ '18', __( 'Very rounded', 'kadenz' ) ]
				] ),
				text( 'count', __( 'Number of entries', 'kadenz' ), __( '1 to 10. Empty means site default.', 'kadenz' ), 'number' ),
				select( 'doors', __( 'Show door times', 'kadenz' ), yesNo ),
				select( 'more', __( 'Button for more entries', 'kadenz' ), yesNo ),
				select( 'lang', __( 'Language of the widget', 'kadenz' ), [
					[ 'de', 'Deutsch' ],
					[ 'en', 'English' ]
				] )
			)
		);

		var preview;

		if ( slug && settings.mode !== 'script' ) {
			// Rendered by the website's server, like the published page.
			preview = el(
				components.Disabled,
				{ key: 'preview' },
				el( Preview, { block: 'kadenz/widget', attributes: attributes } )
			);
		} else {
			// The embed line does not run in the editor. The slug field stands in the
			// side panel: a field here would vanish with the first letter typed.
			preview = el(
				components.Placeholder,
				{
					key: 'preview',
					icon: 'calendar-alt',
					label: 'Kadenz',
					instructions: slug
						/* translators: %s: profile name (slug). */
						? sprintf( __( 'The widget for "%s" appears on the published page.', 'kadenz' ), slug )
						: __( 'Enter the profile name (slug) to show the widget.', 'kadenz' )
				}
			);
		}

		return el( 'div', wp.blockEditor.useBlockProps(), panel, preview );
	}

	wp.blocks.registerBlockType( 'kadenz/widget', {
		edit: edit,
		save: function () {
			return null;
		}
	} );
}( window.wp, window.kadenzBlock || {} ) );
