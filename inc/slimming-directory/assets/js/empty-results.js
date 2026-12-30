/* Hint and button under CL's "no result" text (src/Cl/EmptyResults.php). */
( function ( $ ) {
	'use strict';

	var data = window.spdEmptyResults || {};

	$( document ).on( 'rtcl_ajax_filter_after_render', function () {
		$( '.rtcl-ajax-listings .rtcl-info.no-listing-found' ).each( function () {
			var hint, link;
			if ( this.querySelector( '.spd-empty__hint' ) ) {
				return;
			}
			if ( data.hint ) {
				hint = document.createElement( 'p' );
				hint.className = 'spd-empty__hint';
				hint.textContent = data.hint;
				this.appendChild( hint );
			}
			if ( data.url && data.button ) {
				link = document.createElement( 'a' );
				link.className = 'spd-empty__button';
				link.href = data.url;
				link.textContent = data.button;
				this.appendChild( link );
			}
		} );
	} );
}( window.jQuery ) );
