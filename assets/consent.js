/* "Load on click": adds the Kadenz embed script only after a click. */
( function () {
	'use strict';

	// Post content can carry data attributes, so only the Kadenz embed address is accepted.
	var ALLOWED = /^https:\/\/kadenz\.live\/api\/v1\/embed\/account\/[a-z0-9-]+\.js\?[a-z0-9=&]+$/;

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( 'button[data-kadenz-load]' ) : null;
		var box = button ? button.closest( '.kadenz-consent' ) : null;
		var src = box ? box.getAttribute( 'data-kadenz-src' ) : null;
		var script, timer, observer;

		if ( ! src || ! ALLOWED.test( src ) ) {
			return;
		}

		// The widget draws itself where its script tag stands.
		script = document.createElement( 'script' );
		script.src = src;
		script.crossOrigin = 'anonymous';
		script.referrerPolicy = 'no-referrer';
		script.async = true;
		function failed() {
			var message = box.querySelector( '[data-kadenz-error]' );
			window.clearTimeout( timer );
			observer.disconnect();
			script.remove();
			box.hidden = false;
			if ( message ) {
				message.textContent = message.getAttribute( 'data-kadenz-error' );
			}
			button.focus();
		}

		// The script can load and still show nothing: wait for the widget itself.
		observer = new MutationObserver( function () {
			if ( box.parentNode.querySelector( 'kadenz-widget' ) ) {
				window.clearTimeout( timer );
				observer.disconnect();
			}
		} );
		observer.observe( box.parentNode, { childList: true } );
		timer = window.setTimeout( failed, 8000 );
		script.onerror = failed;
		box.hidden = true;
		box.parentNode.insertBefore( script, box.nextSibling );
		box.parentNode.setAttribute( 'tabindex', '-1' );
		box.parentNode.focus();
	} );
}() );
