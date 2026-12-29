/* Sign-up forms: show / hide the password (the button is hidden until this script runs), tick the
   length hint, and go to the first field with an error. */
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

	var invalid = document.querySelector( '.spd-join__form [aria-invalid="true"]' );
	if ( invalid ) {
		invalid.focus();
	}
}() );
