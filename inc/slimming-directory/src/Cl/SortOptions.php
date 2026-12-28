<?php
/**
 * Sort list of the directory: no "Price" options, because professional profiles have no price.
 *
 * Covers every place that uses CL's list: the archive, category / location pages, the AJAX filter
 * and the app API. Display only: CL's sorting itself is not changed and no request input is used.
 *
 * Off switch: add_filter( 'spd_hide_price_sort', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class SortOptions {

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'rtcl_listing_orderby_options', [ __CLASS__, 'remove_price' ] );
	}

	/**
	 * @param array $options Sort key => label.
	 *
	 * @return array
	 */
	public static function remove_price( $options ) {
		/**
		 * Whether the two Price options are left out of the listing sort list.
		 *
		 * @param bool $hide Default true.
		 */
		if ( ! is_array( $options ) || ! apply_filters( 'spd_hide_price_sort', true ) ) {
			return $options;
		}
		unset( $options['price-asc'], $options['price-desc'] );

		return $options;
	}
}
