/**
 * Professional profile (src/Cl/ProfilePage.php): "Send an enquiry" opens the message form.
 *
 * The link itself scrolls to the contact card (#spd-contact); CL keeps the form there closed until
 * "Send a message" is clicked. Without this script the link still works as a plain jump.
 */
( function ( $ ) {
	'use strict';

	$( document ).on( 'click', '.spd-hero a[href="#spd-contact"]', function () {
		var $form = $( '#spd-contact .rtcl-do-email form' ).first();

		if ( ! $form.length ) {
			return;
		}
		// First empty required field: the name, or the message for a member (name and e-mail are filled in).
		function focusField() {
			var field = $form.find( ':input[required]' ).filter( function () {
				return ! this.value;
			} ).get( 0 );

			if ( field ) {
				field.focus( { preventScroll: true } );
			}
		}

		// Only opens, never closes: a second click must not hide a half-written message.
		if ( $form.is( ':visible' ) ) {
			setTimeout( focusField, 0 ); // After the browser's own jump, which takes the focus away.
		} else {
			$form.slideDown( 'fast', focusField );
		}
	} );
}( jQuery ) );
