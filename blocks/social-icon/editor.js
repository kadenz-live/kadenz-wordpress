/* Kadenz as a choice of the core block "Social Icons". Plain JavaScript, no build step. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;

	wp.blocks.registerBlockVariation( 'core/social-link', {
		name: 'kadenz',
		title: 'Kadenz',
		attributes: { service: 'kadenz' },
		isActive: [ 'service' ],
		icon: el(
			wp.primitives.SVG,
			{ viewBox: '0 0 24 24', xmlns: 'http://www.w3.org/2000/svg' },
			el( wp.primitives.Path, {
				d: 'M3.75 8.25a2.25 2.25 0 1 0 4.5 0a2.25 2.25 0 1 0-4.5 0zM3.75 15.75a2.25 2.25 0 1 0 4.5 0a2.25 2.25 0 1 0-4.5 0zM10.5 1.5H12v21h-1.5zM15 1.5h4.5v21H15z'
			} )
		)
	} );
}( window.wp ) );
