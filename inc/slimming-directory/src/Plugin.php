<?php
/**
 * Directory bootstrap: decides what to load.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory;

use SlimmingPlus\Directory\Setup\AdminPage;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/**
	 * Load the directory features.
	 *
	 * @return void
	 */
	public static function init() {
		load_theme_textdomain( 'slimming-plus', get_stylesheet_directory() . '/languages' );

		if ( is_admin() ) {
			AdminPage::init();
		}

		// Partnerships enquiry form limits (no-op without Elementor Pro).
		Elementor\EnquiryForm::init();

		// Landing page: no empty "Featured professionals" band (no-op without Elementor).
		Elementor\LandingSections::init();

		// Login and registration widget (home page). The registration half needs Classified Listing.
		Elementor\Widgets::init();

		// Privacy: no YouTube / Vimeo cookies on pages without an AutomatorWP video (no-op without AutomatorWP Pro).
		Privacy\VideoScripts::init();

		if ( ! self::cl_active() ) {
			return;
		}

		// Directory features (user types, BuddyBoss glue, templates…) are registered here as they are built.
		Cl\BaseLocation::init();
		Cl\Emails::init();
		Cl\PlanGatingSeo::init();
		Cl\UpgradeCta::init();
		Cl\PlanPromotions::init();
		Cl\PromoteButton::init();
		Cl\EmptyListings::init();
		Cl\MemberUpgrades::init();
		Cl\BusinessArea::init();
		Cl\ListingLimit::init();
		Cl\EmptyResults::init();
		Cl\LockedSectionNote::init();
		Cl\ProfilePage::init();
		Cl\Wording::init();
		Cl\SortOptions::init();
		Cl\ListingCard::init();
		Cl\PhotoPosition::init();
		Cl\SearchForm::init();
		Cl\VerifiedBadge::init();
		Cl\PageLayout::init();
		Cl\GuestSession::init();
		Users\AccountType::init();
		Users\ListingAccess::init();
		Users\RegistrationGuard::init();
		Users\ProfessionalJoin::init();
		Users\CommunitySwitch::init();
		Users\CommunityJoin::init();
		Users\PasswordNotice::init();
		Users\AccountChangeGuard::init();

		if ( is_admin() ) {
			Cl\CsvImport::init();
		}

		if ( function_exists( 'buddypress' ) ) {
			BuddyBoss\CommunityGuard::init();
			BuddyBoss\BusinessMenus::init();
			BuddyBoss\PublicDirectory::init();
			BuddyBoss\PrivateRestApi::init();
			BuddyBoss\SingleLogin::init();
			BuddyBoss\HomeLanding::init();
			BuddyBoss\CleanLogin::init();
			BuddyBoss\ProfileListingsTab::init();
			BuddyBoss\ProfileDirectory::init();
			Promotions\CommunityPromotions::init();
		}
	}

	/**
	 * Is the Classified Listing base plugin loaded?
	 *
	 * @return bool
	 */
	public static function cl_active() {
		return defined( 'RTCL_VERSION' ) && function_exists( 'rtcl' );
	}

	/**
	 * Is Classified Listing Pro loaded?
	 *
	 * @return bool
	 */
	public static function cl_pro_active() {
		return self::cl_active() && method_exists( rtcl(), 'has_pro' ) && rtcl()->has_pro();
	}

	/**
	 * Is Classified Listing Store loaded?
	 *
	 * @return bool
	 */
	public static function cl_store_active() {
		return self::cl_active() && defined( 'RTCL_STORE_VERSION' ) && function_exists( 'rtclStore' );
	}
}
