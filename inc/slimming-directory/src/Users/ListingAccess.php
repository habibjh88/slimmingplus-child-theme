<?php
/**
 * Community members cannot create, claim or receive listings (Phase 2).
 *
 * Server side first: every Classified Listing entry point that creates or edits a listing,
 * uploads listing media or submits a claim refuses users who are not professionals
 * (AccountType::can_list()). CL only hides the form from its "buyer" type and never checks the
 * type in its submit handlers, so the checks here run before CL's own handlers.
 * The UI changes (no form, no claim button, no listing menu items) follow the same rule.
 *
 * Off switch (everything back to CL's behaviour): add_filter( 'spd_listing_access', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

final class ListingAccess {

	/**
	 * admin-ajax actions that create or edit a listing or upload media for one.
	 * Hooked for logged-in users and visitors (CL adds the nopriv ones when guest posting is on).
	 */
	const LISTING_AJAX = [
		'rtcl_update_listing',          // Form builder submit (new + edit).
		'rtcl_post_new_listing',        // Classic form submit.
		'rtcl_fb_gallery_image_upload', // Form builder image upload (can start a listing).
		'rtcl_fb_file_upload',          // Form builder file upload.
		'rtcl_gallery_upload',          // Classic gallery upload (creates a temp listing).
		'rtcl_fb_write_with_ai',        // Form builder AI writer (uses the site's paid AI tokens).
	];

	/** admin-ajax action of the claim form (rtcl-claim-listing, logged-in only). */
	const CLAIM_AJAX = 'rtcl_claim_form_submit';

	/** Write routes of the CL Pro mobile API (and claim-listing's) that create or edit listings or order a package. */
	const REST_ROUTES = '#^/rtcl/v1/(checkout|listing/form|listing/fb(/[a-z/]+)?|claim-listing|my/listing/renew|my/mark-as-sold|my/manage/listings/change-status)/?$#';

	/** CL account menu items a community member does not get. */
	const MENU_ITEMS = [ 'listings', 'add-listing', 'payments' ];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether community members are kept out of listing creation and claims.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_listing_access', true ) ) {
			return;
		}

		foreach ( self::LISTING_AJAX as $action ) {
			add_action( 'wp_ajax_' . $action, [ __CLASS__, 'guard_listing_ajax' ], 0 );
			add_action( 'wp_ajax_nopriv_' . $action, [ __CLASS__, 'guard_listing_ajax' ], 0 );
		}
		add_action( 'wp_ajax_' . self::CLAIM_AJAX, [ __CLASS__, 'guard_claim_ajax' ], 0 );
		add_filter( 'rtcl_fb_extra_form_validation', [ __CLASS__, 'form_validation' ], 10, 2 );
		add_filter( 'rest_request_before_callbacks', [ __CLASS__, 'guard_rest' ], 10, 3 );

		add_action( 'rtcl_before_add_edit_listing_before_category_condition', [ __CLASS__, 'block_form_page' ], 1 );
		add_filter( 'rtcl_account_menu_items', [ __CLASS__, 'menu_items' ], 1000 );
		add_action( 'wp', [ __CLASS__, 'hide_claim_ui' ] );
	}

	/**
	 * The message a community member gets.
	 *
	 * @return string Plain text.
	 */
	public static function message() {
		$message = __( 'Only professional accounts can add or claim listings in the directory.', 'slimming-plus' );

		/**
		 * Message shown when a community member tries to add or claim a listing (plain text).
		 *
		 * @param string $message Message.
		 */
		return (string) apply_filters( 'spd_listing_access_message', $message );
	}

	/**
	 * Stop a listing create/edit/upload request before CL handles it.
	 *
	 * @return void
	 */
	public static function guard_listing_ajax() {
		if ( AccountType::can_list() ) {
			return;
		}
		// Status 200 like CL's own errors, so its form script shows the message.
		wp_send_json_error( esc_html( self::message() ) );
	}

	/**
	 * Stop a claim from a community member before rtcl-claim-listing saves it.
	 * Same response shape as the claim plugin ({ success, message }).
	 *
	 * @return void
	 */
	public static function guard_claim_ajax() {
		if ( AccountType::can_list() ) {
			return;
		}
		wp_send_json(
			[
				'success' => false,
				'message' => esc_html( self::message() ),
			]
		);
	}

	/**
	 * Second check inside CL's form builder submit (in case the AJAX guard was removed).
	 *
	 * @param mixed $errors WP_Error from CL.
	 * @param mixed $form   CL form.
	 *
	 * @return mixed
	 */
	public static function form_validation( $errors, $form = null ) {
		if ( $errors instanceof \WP_Error && ! AccountType::can_list() ) {
			$errors->add( 'spd_not_professional', esc_html( self::message() ) );
		}

		return $errors;
	}

	/**
	 * Refuse listing/claim write requests of the mobile REST API. Runs after the route's own
	 * permission callback, so the API's sign-in has set the current user.
	 *
	 * @param mixed            $response Response so far (null to go on).
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 *
	 * @return mixed
	 */
	public static function guard_rest( $response, $handler, $request ) {
		if ( null !== $response || ! $request instanceof \WP_REST_Request ) {
			return $response;
		}
		if ( in_array( $request->get_method(), [ 'GET', 'HEAD', 'OPTIONS' ], true ) ) {
			return $response;
		}
		if ( ! preg_match( self::REST_ROUTES, (string) $request->get_route() ) || AccountType::can_list() ) {
			return $response;
		}

		return new \WP_Error( 'spd_not_professional', self::message(), [ 'status' => 403 ] );
	}

	/**
	 * Listing form page: show a notice instead of the form. CL prints the notice and stops.
	 *
	 * @return void
	 */
	public static function block_form_page() {
		if ( AccountType::can_list() || ! class_exists( '\Rtcl\Helpers\Functions' ) || ! method_exists( '\Rtcl\Helpers\Functions', 'add_notice' ) ) {
			return;
		}
		\Rtcl\Helpers\Functions::add_notice( esc_html( self::message() ), 'error' );
	}

	/**
	 * CL "My account" menu without listing items for community members.
	 *
	 * @param mixed $items Menu items.
	 *
	 * @return mixed
	 */
	public static function menu_items( $items ) {
		if ( ! is_array( $items ) || ! is_user_logged_in() || AccountType::can_list() ) {
			return $items;
		}

		return array_diff_key( $items, array_flip( self::MENU_ITEMS ) );
	}

	/**
	 * No claim button or claim popup for signed-in community members. Visitors keep the
	 * button (it asks them to sign in); the AJAX guard still refuses a community member.
	 *
	 * @return void
	 */
	public static function hide_claim_ui() {
		$class = '\RtclClaimListing\Hooks\ActionHooks';
		if ( ! is_user_logged_in() || AccountType::can_list() || ! class_exists( $class ) ) {
			return;
		}
		if ( method_exists( $class, 'get_listing_claim_form' ) ) {
			remove_action( 'rtcl_single_action_after_list_item', [ ltrim( $class, '\\' ), 'get_listing_claim_form' ] );
		}
		if ( method_exists( $class, 'get_listing_form_popup' ) ) {
			remove_action( 'rtcl_single_listing_after_action', [ ltrim( $class, '\\' ), 'get_listing_form_popup' ] );
		}
	}
}
