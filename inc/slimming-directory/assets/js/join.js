/* Sign-up forms: show / hide the password (the button is hidden until this script runs), tick the
   length hint, switch between login and registration on the home page, and go to the first field with an error. */
( function () {
	'use strict';

	document.querySelectorAll( '.spd-join [data-spd-toggle]' ).forEach( function ( button ) {
		var input = document.getElementById( button.getAttribute( 'data-spd-toggle' ) );
		if ( ! input ) {
			return;
		}
		button.hidden = false;
		button.addEventListener( 'click', function () {
			var show = 'password' === input.type;
			input.type = show ? 'text' : 'password';
			button.textContent = button.getAttribute( show ? 'data-hide' : 'data-show' );
			button.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
			input.focus();
		} );
	} );

	document.querySelectorAll( '.spd-join [data-spd-min]' ).forEach( function ( hint ) {
		var input = document.getElementById( 'spd_password' );
		var min = parseInt( hint.getAttribute( 'data-spd-min' ), 10 );
		if ( ! input || ! min ) {
			return;
		}
		var update = function () {
			// Counted like the server does: trimmed, by character.
			hint.classList.toggle( 'is-ok', Array.from( input.value.trim() ).length >= min );
		};
		input.addEventListener( 'input', update );
		update();
	} );

	// Home page: switch between the login and the registration form. Without this
	// script the two links reload the page with the other form open.
	document.querySelectorAll( '.spd-home' ).forEach( function ( home ) {
		var links = home.querySelectorAll( '[data-spd-open]' );
		links.forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				home.setAttribute( 'data-spd-view', link.getAttribute( 'data-spd-open' ) );
				// The link just used is hidden now: move on to the first field of the form that shows.
				var field = home.querySelector( '.spd-home__' + link.getAttribute( 'data-spd-open' ) + ' input:not([type="hidden"])' );
				if ( field ) {
					field.focus( { preventScroll: true } );
				}
				window.scrollTo( 0, 0 );
			} );
		} );
	} );

	var invalid = document.querySelector( '.spd-join__form input[aria-invalid="true"], .spd-join__types[aria-invalid="true"] input' );
	if ( invalid ) {
		invalid.focus();
	}
}() );
