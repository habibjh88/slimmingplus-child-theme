<?php
/**
 * Setup data: Classified Listing settings.
 *
 * Entry: [ 'option' => 'rtcl_*_settings', 'key' => '…', 'value' => …, 'type' => text|key|code|int|choice|keys|latlng|color|bool,
 *          'choices' => [ … ], 'default' => [ shipped default(s) ] ]
 * A value is written only when the key is missing or still equals one of its 'default' values.
 * Defaults come from classified-listing/app/Helpers/Installer.php.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	// UK pounds, symbol before the amount (£25.00). Listing prices and payments.
	[
		'option'  => 'rtcl_general_currency_settings',
		'key'     => 'currency',
		'value'   => 'GBP',
		'type'    => 'code',
		'default' => [ 'USD', 'dollar', '' ],
	],
	[
		'option'  => 'rtcl_general_currency_settings',
		'key'     => 'currency_position',
		'value'   => 'left',
		'type'    => 'choice',
		'choices' => [ 'left', 'right', 'left_space', 'right_space' ],
		'default' => [ 'right', '' ],
	],
	[
		'option'  => 'rtcl_payment_settings',
		'key'     => 'currency',
		'value'   => 'GBP',
		'type'    => 'code',
		'default' => [ 'USD', '' ],
	],
	[
		'option'  => 'rtcl_payment_settings',
		'key'     => 'currency_position',
		'value'   => 'left',
		'type'    => 'choice',
		'choices' => [ 'left', 'right', 'left_space', 'right_space' ],
		'default' => [ 'right', '' ],
	],
	// R12: new and edited listings wait for admin approval (already the CL default; kept explicit).
	[
		'option'  => 'rtcl_general_settings',
		'key'     => 'new_listing_status',
		'value'   => 'pending',
		'type'    => 'choice',
		'choices' => [ 'pending', 'publish', 'draft' ],
		'default' => [ 'pending', '' ],
	],
	[
		'option'  => 'rtcl_general_settings',
		'key'     => 'edited_listing_status',
		'value'   => 'pending',
		'type'    => 'choice',
		'choices' => [ 'pending', 'publish', 'draft' ],
		'default' => [ 'pending', '' ],
	],
	// R2/R4: Store membership on. Free level = 1 free listing per professional (no package);
	// Enhanced / Premium are paid membership packages (data/pricing.php). Decision 2026-12-20.
	[
		'option'  => 'rtcl_membership_settings',
		'key'     => 'enable',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes', 'no' ],
		'default' => [ '', 'no' ],
	],
	[
		'option'  => 'rtcl_membership_settings',
		'key'     => 'enable_free_ads',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes', 'no' ],
		'default' => [ '', 'no' ],
	],
	[
		'option'  => 'rtcl_membership_settings',
		'key'     => 'number_of_free_ads',
		'value'   => 1,
		'type'    => 'int',
		'default' => [ 3, '' ],
	],
	// Free ads are counted over this many days; ~10 years = one free listing per professional.
	[
		'option'  => 'rtcl_membership_settings',
		'key'     => 'renewal_days_for_free_ads',
		'value'   => 3650,
		'type'    => 'int',
		'default' => [ 30, '' ],
	],
	// Free listings are a lasting "business card": never expire (0 = never, CL sets never_expires).
	// Paid membership listings still take the membership expiry date from Store. Placeholder 2026-12-20.
	[
		'option'  => 'rtcl_general_settings',
		'key'     => 'listing_duration',
		'value'   => 0,
		'type'    => 'int',
		'default' => [ 15, '' ],
	],
	// UK location levels (data/terms.php: nation → county → town/city). Location type stays "local".
	[
		'option'  => 'rtcl_general_location_settings',
		'key'     => 'location_level_first',
		'value'   => 'Country',
		'type'    => 'text',
		'default' => [ 'State', '' ],
	],
	[
		'option'  => 'rtcl_general_location_settings',
		'key'     => 'location_level_second',
		'value'   => 'County',
		'type'    => 'text',
		'default' => [ 'City', '' ],
	],
	[
		'option'  => 'rtcl_general_location_settings',
		'key'     => 'location_level_third',
		'value'   => 'Town / City',
		'type'    => 'text',
		'default' => [ 'Town', '' ],
	],
	// R8: Nationwide / Online professionals match every location and radius search
	// (CL free 6.3.3.1+, `WideCoverageQuery`; ignored by older CL). Field + values = data/forms.php › sp_coverage.
	[
		'option'  => 'rtcl_general_location_settings',
		'key'     => 'wide_coverage',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes' ],
		// No default: written only when missing; a saved "off" is the admin's choice.
		'default' => [],
	],
	[
		'option'  => 'rtcl_general_location_settings',
		'key'     => 'wide_coverage_meta_key',
		'value'   => 'sp_coverage',
		'type'    => 'key',
		'default' => [ '' ],
	],
	[
		'option'  => 'rtcl_general_location_settings',
		'key'     => 'wide_coverage_values',
		'value'   => 'nationwide, online',
		'type'    => 'text',
		'default' => [ '' ],
	],
	// Map (OpenStreetMap, CL default) centred on the UK when a listing has no point yet.
	// Radius search units are miles by CL default (Options::radius_search_options()); nothing to set.
	[
		'option'  => 'rtcl_misc_map_settings',
		'key'     => 'map_center',
		'value'   => [
			'address' => 'United Kingdom',
			'lat'     => 54.0,
			'lng'     => -2.5,
		],
		'type'    => 'latlng',
		'default' => [
			[
				'address' => '',
				'lat'     => 0,
				'lng'     => 0,
			],
		],
	],
	// R13: Slimming Plus branded emails. Colour = BuddyBoss Customizer accent (#0078C8).
	// Sender name/address already come from the site name/admin e-mail (CL installer); the logo
	// header comes from the BuddyBoss logo at runtime (src/Cl/Emails.php). Placeholder copy 2026-12-20.
	[
		'option'  => 'rtcl_email_settings',
		'key'     => 'email_base_color',
		'value'   => '#0078c8',
		'type'    => 'color',
		'default' => [ '#0071bd', '' ],
	],
	[
		'option'  => 'rtcl_email_settings',
		'key'     => 'email_footer_text',
		'value'   => '{site_link} · Find trusted health, fitness and wellbeing professionals',
		'type'    => 'text',
		'default' => [ '{site_title}', '' ],
	],
	// Enquiry e-mail to the professional (listing contact form). CL ships "Thank you for mail".
	[
		'option'  => 'rtcl_email_templates_settings',
		'key'     => 'contact_subject',
		'value'   => '[{site_title}] New enquiry: {listing_title}',
		'type'    => 'text',
		'default' => [ '[{site_title}] Contact via {listing_title}', '[{site_title}] Contact via - {listing_title}', '' ],
	],
	// Order completed e-mail subject: CL shipped "[{site_title}] : #… Order is completed." (stray
	// colon/full stop), stored by its installer. Fixed in CL free 6.3.3.1 for new installs only.
	[
		'option'  => 'rtcl_email_templates_settings',
		'key'     => 'order_completed_subject',
		'value'   => '[{site_title}] #{order_number} Order is completed',
		'type'    => 'text',
		'default' => [ '[{site_title}] : #{order_number} Order is completed.', '' ],
	],
	[
		'option'  => 'rtcl_email_templates_settings',
		'key'     => 'contact_heading',
		'value'   => 'You have a new enquiry',
		'type'    => 'text',
		'default' => [ 'Thank you for mail', '' ],
	],
	// Phase 2: CL's own sign-up off. The community's sign-up is closed; CL's form/AJAX would open
	// accounts (and the private community) to visitors. Professionals register through the child
	// theme's route. Code guard as well: src/Users/RegistrationGuard.php.
	[
		'option'  => 'rtcl_account_settings',
		'key'     => 'enable_myaccount_registration',
		'value'   => 'no',
		'type'    => 'choice',
		'choices' => [ 'yes', 'no' ],
		'default' => [ 'yes', '' ],
	],
	// CL account types on. The types themselves (Community Member, Professional / Advertiser) replace
	// Seller and Buyer in src/Users/AccountType.php; an empty type counts as Community Member there.
	// The two labels below are CL's own and only show if those types are ever switched off.
	[
		'option'  => 'rtcl_account_settings',
		'key'     => 'enable_user_type',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes', 'no' ],
		'default' => [ 'no', '' ],
	],
	[
		'option'  => 'rtcl_account_settings',
		'key'     => 'seller_user_type_label',
		'value'   => 'Professional',
		'type'    => 'text',
		'default' => [ 'Seller', '' ],
	],
	[
		'option'  => 'rtcl_account_settings',
		'key'     => 'buyer_user_type_label',
		'value'   => 'Community member',
		'type'    => 'text',
		'default' => [ 'Buyer', '' ],
	],
	// Account Details asks for the current password before the e-mail or password changes, so an open
	// session is not enough to take over the account. Needs CL free with `require_current_password`
	// (6.3.3.1); older versions ignore the key.
	[
		'option'  => 'rtcl_account_settings',
		'key'     => 'require_current_password',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes', 'no' ],
		'default' => [ '' ],
	],
	// Phase 3: claim listing (rtcl-claim-listing, React settings screen saves real booleans).
	// Claims always wait for admin approval (status "pending", approved in Claim Listing admin).
	// Placeholder until the client answers (section 6): free claim, no document upload, because
	// the plugin stores claim PDFs (ID papers) in a public uploads folder. Defaults: Settings.jsx;
	// a missing option means "claim off" in the plugin.
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'claimEnable',
		'value'   => true,
		'type'    => 'bool',
		// No default: written only when missing; a saved "off" is the admin's choice.
		'default' => [],
	],
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'badgeEnable',
		'value'   => true,
		'type'    => 'bool',
		// No default: written only when missing; a saved "off" is the admin's choice.
		'default' => [],
	],
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'enableAttachment',
		'value'   => false,
		'type'    => 'bool',
		'default' => [ true ],
	],
	// Once claimed, no further claim form (stops a second claim on a professional's listing).
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'disableClaimedForm',
		'value'   => true,
		'type'    => 'bool',
		'default' => [ false ],
	],
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'claimTitle',
		'value'   => 'Claim this listing',
		'type'    => 'text',
		'default' => [ 'Claim this listing!', '' ],
	],
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'popupTitle',
		'value'   => 'Claim your listing',
		'type'    => 'text',
		'default' => [ 'Claim Listing', '' ],
	],
	[
		'option'  => 'rtcl_claim_settings',
		'key'     => 'buttonText',
		'value'   => 'Send claim request',
		'type'    => 'text',
		'default' => [ 'Submit', '' ],
	],
	// Phase 4 (R14): show the "Featured" badge on cards and the listing page. CL ships both lists
	// without 'featured', so a paid Featured promotion was invisible.
	// Phase 6 (R20) professional cards: category, location, short description and the badges only.
	// Date, views and price mean nothing for a professional, and "by <author>" named the admin on
	// pre-filled listings. The excerpt is the Short description only (Cl/ListingCard.php).
	[
		'option'  => 'rtcl_archive_listing_settings',
		'key'     => 'display_options',
		'value'   => [ 'category', 'location', 'excerpt', 'featured', 'top' ],
		'type'    => 'keys',
		// Installer value, the settings-screen default, then the SETUP_VERSION 1.10.0 and 1.11.0 values.
		'default' => [
			[ 'date', 'user', 'views', 'category', 'location', 'price' ],
			[ 'date', 'user', 'views', 'category', 'location', 'excerpt', 'price' ],
			[ 'date', 'user', 'views', 'category', 'location', 'price', 'featured' ],
			[ 'date', 'user', 'views', 'category', 'location', 'price', 'featured', 'top' ],
		],
	],
	[
		'option'  => 'rtcl_single_listing_settings',
		'key'     => 'display_options_detail',
		'value'   => [ 'date', 'user', 'views', 'category', 'location', 'price', 'featured', 'top' ],
		'type'    => 'keys',
		'default' => [
			[ 'date', 'user', 'views', 'category', 'location', 'price' ],
			[ 'date', 'user', 'views', 'category', 'location', 'tags', 'price' ],
			[ 'date', 'user', 'views', 'category', 'location', 'price', 'featured' ],
		],
	],
	// Phase 4 (R15): paid "Top" listings in a block above the listings on category, location and
	// search pages (CL Pro feature, off on this site). Random order, so several Top professionals
	// in one category share the spot. Bump-up needs no setting: Pro's daily cron refreshes the
	// listing date and archives sort by date (newest first).
	[
		'option'  => 'rtcl_archive_listing_settings',
		'key'     => 'listing_enable_top_listing',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes' ],
		// No default: written only when missing; a saved "off" is the admin's choice.
		'default' => [],
	],
	[
		'option'  => 'rtcl_archive_listing_settings',
		'key'     => 'listing_top_per_page',
		'value'   => 3,
		'type'    => 'int',
		// Placeholder: 3 fills one row of the 3-column card grid.
		'default' => [ 2, '' ],
	],
	// R15: every matching promoted listing first in search / filter results, and the
	// Top block follows the radius search (Pro 4.4.2.1+, `TopListingsFirst`; ignored by older Pro).
	[
		'option'  => 'rtcl_archive_listing_settings',
		'key'     => 'listing_top_first_in_results',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes' ],
		// No default: written only when missing; a saved "off" is the admin's choice.
		'default' => [],
	],
	// Paid placement is labelled for visitors: "Promoted" instead of Pro's "Top" (placeholder).
	[
		'option'  => 'rtcl_general_listing_label_settings',
		'key'     => 'listing_top_label',
		'value'   => 'Promoted',
		'type'    => 'text',
		'default' => [ 'Top', '' ],
	],
	// R16: Category sponsorship (Store 3.2.4.1+, `RtclStore\Sponsorship`; ignored by older Store).
	// Adds the "Category sponsorship" pricing type, its checkout page and the Sponsorships admin list.
	[
		'option'  => 'rtcl_membership_settings',
		'key'     => 'enable_category_sponsorship',
		'value'   => 'yes',
		'type'    => 'choice',
		'choices' => [ 'yes' ],
		// No default: written only when missing; a saved "off" is the admin's choice.
		'default' => [],
	],
	// Phase 6: CL colours follow the BuddyBoss accent (#0078c8) instead of CL's purple, on the details
	// page, archive and buttons. Written only while CL's default is still saved. Placeholder until brand assets.
	[
		'option'  => 'rtcl_style_settings',
		'key'     => 'primary',
		'value'   => '#0078c8',
		'type'    => 'color',
		'default' => [ '#3232ff', '' ],
	],
	[
		'option'  => 'rtcl_style_settings',
		'key'     => 'link_hover',
		'value'   => '#0078c8',
		'type'    => 'color',
		'default' => [ '#3232ff', '' ],
	],
	[
		'option'  => 'rtcl_style_settings',
		'key'     => 'button',
		'value'   => '#0078c8',
		'type'    => 'color',
		'default' => [ '#3232ff', '' ],
	],
	[
		'option'  => 'rtcl_style_settings',
		'key'     => 'button_hover',
		'value'   => '#00609f',
		'type'    => 'color',
		'default' => [ '#2525d0', '' ],
	],
	// Robert 2026-12-24: listings show on the member's BuddyBoss profile, never automatically in the
	// community news feed. rtcl-buddyboss posts every new listing there while this key is missing.
	// The profile tab needs no setting. Harmless without the plugin.
	[
		'option'  => 'rtcl_buddyboss_settings',
		'key'     => 'post_listing_activity',
		'value'   => 'no',
		'type'    => 'choice',
		'choices' => [ 'yes', 'no' ],
		// No default: written only when missing; a saved "yes" is the admin's choice.
		'default' => [],
	],
];
