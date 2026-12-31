<?php
/**
 * "Create your listing" card on an empty My Listings page (/my-account/ and the BuddyBoss profile tab).
 *
 * Shown to a professional who looks at their own list and owns no listing at all. A filter or search
 * without results does not count as empty. The card takes the place of CL's search form and
 * "No listing found." text. Staff and other people's lists are unchanged.
 *
 * A community member (who can't add listings) gets a "Become a professional" panel in the same place.
 * Its button posts to the join page; ProfessionalJoin checks the nonce and switches the account.
 * The listing form page shows them the same panel instead of CL's "no permission" bar; the form itself
 * is not run at all (ListingAccess still refuses their form requests).
 *
 * Display only: it changes no data and handles no request.
 *
 * Off switches: add_filter( 'spd_empty_listings_card', '__return_false' ); (both)
 *               add_filter( 'spd_become_professional_panel', '__return_false' ); (the panel only)
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\CommunityAccess;
use SlimmingPlus\Directory\Users\CommunitySwitch;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class EmptyListings {

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether a professional without a listing gets a "Create your listing" card on My Listings.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_empty_listings_card', true ) ) {
			return;
		}
		add_action( 'rtcl_my_account_after_my_listing', [ __CLASS__, 'render' ] );
		add_filter( 'pre_do_shortcode_tag', [ __CLASS__, 'form_page' ], 10, 2 );
	}

	/**
	 * Listing form page of a community member: the panel in place of the form.
	 *
	 * @param mixed  $output Output so far, false to run the shortcode.
	 * @param string $tag    Shortcode name.
	 *
	 * @return mixed
	 */
	public static function form_page( $output, $tag ) {
		/** This filter is documented in Classified Listing (app/Controllers/Shortcodes.php) */
		if ( false !== $output || apply_filters( 'rtcl_listing_form_shortcode_tag', 'rtcl_listing_form' ) !== $tag ) {
			return $output;
		}
		$user_id = get_current_user_id();
		/** This filter is documented in src/Users/ListingAccess.php */
		if ( ! $user_id || AccountType::can_list( $user_id ) || ! apply_filters( 'spd_listing_access', true ) ) {
			return $output;
		}
		$card = self::become_card( $user_id );

		// Nothing to offer (panel or join page off): CL's own message.
		return '' === $card ? $output : $card;
	}

	/**
	 * @param mixed $query CL's My Listings query.
	 *
	 * @return void
	 */
	public static function render( $query = null ) {
		$user_id = get_current_user_id();
		// The author check keeps the card off other people's lists and Store's "Listing for store" view.
		if ( ! $user_id || ! $query instanceof \WP_Query || $query->post_count || absint( $query->get( 'author' ) ) !== $user_id ) {
			return;
		}
		if ( AccountType::is_staff( $user_id ) || UpgradeCta::user_has_listing( $user_id ) ) {
			return;
		}
		$links = ProfessionalJoin::listing_links();
		if ( ! AccountType::can_list( $user_id ) ) {
			self::render_become( $user_id, $links['listings'] );

			return;
		}
		if ( ! AccountType::is_professional( $user_id ) ) {
			return;
		}
		if ( '' === $links['form'] ) {
			return;
		}

		UpgradeCta::register_assets(); // Same card design; also there when the upgrade card is switched off.
		wp_enqueue_style( 'spd-upgrade-cta' );
		load_template(
			SPD_PATH . 'templates/empty-listings.php',
			false,
			[
				'form'     => $links['form'],
				'listings' => $links['listings'],
			]
		);
	}

	/**
	 * The panel in its own white card, for pages without a card around it.
	 *
	 * @param int $user_id Current user, a community member.
	 *
	 * @return string '' when there is nothing to offer (panel or join page off).
	 */
	public static function become_card( $user_id ) {
		ob_start();
		self::render_become( $user_id, ProfessionalJoin::listing_links()['listings'] );
		$panel = trim( (string) ob_get_clean() );

		return '' === $panel ? '' : '<div class="spd-become-page">' . $panel . '</div>';
	}

	/**
	 * "Become a professional" panel for a community member. Nothing when they can't switch here.
	 *
	 * @param int    $user_id  Current user.
	 * @param string $listings URL of the directory, or ''.
	 *
	 * @return void
	 */
	private static function render_become( $user_id, $listings ) {
		/**
		 * Whether community members get the "Become a professional" panel (empty Listings page, listing form page).
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_become_professional_panel', true ) || AccountType::is_professional( $user_id ) ) {
			return;
		}
		// The join page handles the form: it must exist, be switched on and accept this user.
		if ( ! ProfessionalJoin::available()
			/** This filter is documented in src/Users/ProfessionalJoin.php */
			|| ! apply_filters( 'spd_can_become_professional', true, $user_id ) ) {
			return;
		}

		wp_enqueue_style( 'spd-become-professional', SPD_URL . 'assets/css/become-professional.css', [], SPD_VERSION );
		load_template(
			SPD_PATH . 'templates/become-professional.php',
			false,
			[
				'action'   => ProfessionalJoin::url(),
				'nonce'    => wp_create_nonce( 'spd_become_professional_' . $user_id ),
				'listings' => $listings,
				'returns'  => CommunitySwitch::hidden_count( $user_id ),
				'leaves'   => CommunityAccess::loses_community( $user_id ),
			]
		);
	}
}
