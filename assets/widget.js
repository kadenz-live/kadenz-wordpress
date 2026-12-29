/* "Show more" and "Load pictures" of the server rendered widget. */
( function () {
	'use strict';

	// The server prints everything; the further entries are hidden only here.
	Array.prototype.forEach.call( document.querySelectorAll( '.kadenz-wp li[data-kadenz-more]' ), function ( entry ) {
		entry.hidden = true;
	} );
	Array.prototype.forEach.call( document.querySelectorAll( '.kadenz-wp p.more' ), function ( more ) {
		more.hidden = false;
	} );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.kadenz-wp button[data-step]' ) : null;
		var waiting, step, i, link;

		if ( ! button ) {
			return;
		}
		waiting = button.closest( '.kadenz-wp' ).querySelectorAll( 'li[hidden]' );
		step = Number( button.getAttribute( 'data-step' ) ) || waiting.length;

		for ( i = 0; i < waiting.length && i < step; i++ ) {
			waiting[ i ].removeAttribute( 'hidden' );
		}
		link = waiting.length ? waiting[ 0 ].querySelector( 'a' ) : null;
		if ( link ) {
			link.focus();
		}
		if ( waiting.length <= step ) {
			button.parentNode.hidden = true;
		}
	} );
}() );

/* Pictures that wait for a click. */
( function () {
	'use strict';

	// Post content can carry data attributes, so only the addresses of Kadenz are accepted.
	var ALLOWED = /^https:\/\/(nbg1\.your-objectstorage\.com\/kadenz-media|kadenz\.live)\//;

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.kadenz-wp button[data-kadenz-pictures]' ) : null;
		var pictures, i, src;

		if ( ! button ) {
			return;
		}
		pictures = button.closest( '.kadenz-wp' ).querySelectorAll( 'img[data-kadenz-img]' );
		for ( i = 0; i < pictures.length; i++ ) {
			src = pictures[ i ].getAttribute( 'data-kadenz-img' );
			if ( ALLOWED.test( src ) ) {
				pictures[ i ].referrerPolicy = 'no-referrer';
				pictures[ i ].src = src;
			}
		}
		button.parentNode.hidden = true;
		button.closest( '.kadenz-wp' ).setAttribute( 'tabindex', '-1' );
		button.closest( '.kadenz-wp' ).focus();
	} );
}() );
