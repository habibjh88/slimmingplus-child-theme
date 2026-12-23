/**
 * Listing Search widget (src/Cl/SearchForm.php).
 *
 * - Suggestion lists open inside their own field wrapper (styled by search-form.css) instead of
 *   at the end of the page.
 * - Typing over a picked location clears its hidden slug, so an old pick is never searched.
 * - The category list shows its "All specialities" text muted, like a placeholder.
 */
( function ( $ ) {
	'use strict';

	$( document ).on( 'focusin', '.spd-search .rtcl-autocomplete', function () {
		var $input = $( this );
		var widget = $input.data( 'ui-autocomplete' );

		if ( ! widget || $input.data( 'spdSearch' ) ) {
			return;
		}
		$input.data( 'spdSearch', true );
		$input.autocomplete( 'option', 'appendTo', $input.parent() );
		if ( widget.menu && widget.menu.element ) {
			// CL's rows have no inner wrapper, so jQuery UI's own active class shows nothing: mark the row.
			widget.menu.element
				.addClass( 'spd-search-menu' )
				.on( 'menufocus', function ( event, ui ) {
					if ( ui && ui.item ) {
						ui.item.addClass( 'spd-is-active' ).siblings().removeClass( 'spd-is-active' );
					}
				} )
				.on( 'menublur', function () {
					$( this ).children().removeClass( 'spd-is-active' );
				} );
		}
	} );

	$( document ).on( 'input', '.spd-search .ws-location .rtcl-autocomplete', function () {
		$( this ).siblings( 'input[type="hidden"][name="rtcl_location"]' ).val( '' );
	} );

	function markEmpty() {
		var $select = $( this );
		$select.toggleClass( 'spd-is-empty', ! $select.val() );
	}

	$( document ).on( 'change', '.spd-search .ws-category select', markEmpty );
	$( function () {
		$( '.spd-search .ws-category select' ).each( markEmpty );
	} );
}( jQuery ) );
