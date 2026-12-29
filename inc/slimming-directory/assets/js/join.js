/* Sign-up forms: show / hide the password. The button is hidden until this script runs. */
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
}() );
