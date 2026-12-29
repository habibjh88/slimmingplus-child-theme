/**
 * Professional profile (src/Cl/ProfilePage.php): "Send an enquiry" opens the message form, gallery
 * photos open in a lightbox.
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

	// Gallery: CL Pro's own lightbox (PhotoSwipe), the one its listing slider uses. Without Pro, or with
	// the lightbox turned off in the CL settings, the link keeps opening the photo in a new tab.
	$( document ).on( 'click', '.spd-gallery a', function ( e ) {
		var settings = window.rtcl_single_listing_localized_params || {},
			pswp = document.querySelector( '.pswp' ),
			link = this,
			$links = $( link ).closest( '.spd-gallery' ).find( 'a' ),
			lightbox;

		if ( e.ctrlKey || e.metaKey || e.shiftKey || ! pswp || ! settings.photoswipe_enabled ||
			typeof window.PhotoSwipe === 'undefined' || typeof window.PhotoSwipeUI_Default === 'undefined' ) {
			return;
		}
		e.preventDefault();

		lightbox = new window.PhotoSwipe(
			pswp,
			window.PhotoSwipeUI_Default,
			$links.map( function () {
				return {
					src: this.href,
					w: parseInt( this.getAttribute( 'data-width' ), 10 ) || 1024,
					h: parseInt( this.getAttribute( 'data-height' ), 10 ) || 768
				};
			} ).get(),
			$.extend( {}, settings.photoswipe_options, { index: $links.index( link ) } )
		);
		// Keyboard users continue where they were.
		lightbox.listen( 'destroy', function () {
			link.focus( { preventScroll: true } );
		} );
		lightbox.init();
	} );
}( jQuery ) );
