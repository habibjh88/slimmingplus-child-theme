<?php
/**
 * Plan gating (R4, R9): keep a hidden "Full bio" out of the page's SEO / social meta.
 *
 * CL Store hides "Paid membership only" fields on a listing whose owner has no active membership
 * (classified-listing-store 3.2.4.1+, CL free filter `rtcl_fb_field_locked`). Yoast builds the meta and
 * Open Graph description from the post content when a listing has no short description, so a hidden
 * bio would still reach the page head. Here that description falls back to the short description,
 * or to nothing. Code only, nothing in the DB.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class PlanGatingSeo {

	const HELPER_CLASS = '\Rtcl\Services\FormBuilder\FBHelper';

	/**
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( self::HELPER_CLASS ) || ! method_exists( self::HELPER_CLASS, 'isFieldLocked' ) ) {
			return; // CL free without the lock filter: nothing is hidden, nothing to do.
		}
		foreach ( [ 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description' ] as $hook ) {
			add_filter( $hook, [ __CLASS__, 'description' ], 20 );
		}
	}

	/**
	 * @param mixed $description Description Yoast will print.
	 *
	 * @return mixed
	 */
	public static function description( $description ) {
		if ( ! is_singular( 'rtcl_listing' ) || ! function_exists( 'rtcl' ) ) {
			return $description;
		}
		$listing = rtcl()->factory->get_listing( get_queried_object_id() );
		if ( ! $listing || ! method_exists( $listing, 'getForm' ) ) {
			return $description;
		}
		$form  = $listing->getForm();
		$field = $form ? $form->getFieldByElement( 'description' ) : null;
		if ( ! is_array( $field ) || ! call_user_func( [ self::HELPER_CLASS, 'isFieldLocked' ], $field, $listing, 'view' ) ) {
			return $description;
		}
		// The short description can be a paid-only field too (the hero checks the same).
		$excerpt_field = $form->getFieldByElement( 'excerpt' );
		if ( is_array( $excerpt_field ) && call_user_func( [ self::HELPER_CLASS, 'isFieldLocked' ], $excerpt_field, $listing, 'view' ) ) {
			return '';
		}
		$excerpt = trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $listing->get_id() ) ) );

		return '' !== $excerpt ? wp_trim_words( $excerpt, 30, '…' ) : '';
	}
}
