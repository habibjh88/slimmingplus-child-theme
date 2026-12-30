/**
 * "Card photo position" box (src/Cl/PhotoPosition.php): the preview follows the slider.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var box = document.querySelector( '.spd-photo-position' );

		if ( ! box ) {
			return;
		}
		var img = box.querySelector( '.spd-photo-position__frame img' );
		var range = box.querySelector( 'input[type="range"]' );
		var reset = box.querySelector( '.spd-photo-position__reset' );
		var wide = box.querySelector( '.spd-photo-position__wide' );

		if ( ! img || ! range || ! reset || ! wide ) {
			return;
		}

		function show() {
			img.style.objectPosition = '50% ' + range.value + '%';
		}

		// As wide as the 5:4 frame or wider: nothing is cut off at the top or bottom.
		function checkShape() {
			if ( img.naturalHeight ) {
				wide.hidden = img.naturalWidth / img.naturalHeight < 1.25;
			}
		}

		range.addEventListener( 'input', show );
		reset.addEventListener( 'click', function () {
			range.value = box.getAttribute( 'data-default' );
			show();
		} );
		img.addEventListener( 'load', checkShape );
		checkShape();
	} );
}() );
