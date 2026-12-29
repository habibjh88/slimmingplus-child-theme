<?php
/**
 * Setup data: Classified Listing form builder forms.
 *
 * Plan gating (R4, R9, Phase 3; plans per field from the client, 2026-12-24): fields with
 * 'membership_only' => true are shown in the form and on the listing only while the owner has an active paid
 * membership (CL Store "Paid membership only" setting), and with 'plans' only for those packages ("Only these
 * plans"); free listings keep 'max_images' images (members get the package count).
 *   Free:     name, profession, short description, one photo, area, coverage, e-mail (needed by the enquiry form).
 *   Enhanced: + phone, website, social links, bio, services, coverage areas, credentials, more photos.
 *   Premium:  + video, FAQs, opening hours (and a larger gallery, Featured and Top: data/pricing.php).
 *
 * Form:  slug (match key, never renamed), title, make_default, replace_default (default-form slugs
 *        we may take over: CL's stock form), draft_forms (stock forms set to draft once,
 *        only when published, not default and unused), settings, sections.
 * Field: element (a CL form builder element; presets use their own meta name), and optional
 *        label, name (custom fields only), placeholder, help_message, required, options, fields (repeater), rows,
 *        phone_default_country (2-letter code), membership_only (bool), max_images (images field, int),
 *        plans (package keys of data/pricing.php; needs membership_only), max_repeat (repeater rows, int),
 *        collapsable (repeater, bool: rows open and close on the listing page),
 *        replace_placeholder (bool: an existing form gets our placeholder once, while it still has CL's default),
 *        add_to_existing (bool: added once to a form that already exists, at the end of its section).
 * A form that already exists (same slug) is never rebuilt: edit it in the form builder. Only membership_only,
 * plans, max_images, replace_placeholder and add_to_existing fields are added to it once (FormsStep::upgrade_existing()); an admin change
 * (or removing the added field) is kept after that.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	[
		'slug'            => 'slimming-professional',
		'title'           => 'Professional listing',
		'make_default'    => true,
		'replace_default' => [ 'sample-form' ],
		'draft_forms'     => [ 'sample-form' ],
		'settings'        => [
			'submit_btn_text' => 'Submit listing',
			'update_btn_text' => 'Update listing',
		],
		'sections'        => [
			[
				'title'  => 'About you',
				'fields' => [
					[
						'element'     => 'title',
						'label'       => 'Name or business name',
						'placeholder' => 'e.g. Jane Smith Nutrition',
						'required'    => true,
					],
					[
						'element'  => 'category',
						'label'    => 'Profession',
						'required' => true,
					],
					[
						'element'      => 'excerpt',
						'label'        => 'Short description',
						'help_message' => 'One or two sentences shown on your listing card.',
					],
					[
						'element'    => 'images',
						'label'      => 'Photo, logo and gallery',
						'help_message' => 'Free listings show one photo or logo; upgraded listings show a gallery.',
						'max_images' => 1,
					],
				],
			],
			[
				'title'  => 'Location and coverage',
				'fields' => [
					[
						'element'  => 'location',
						'label'    => 'Town / area',
						'required' => true,
					],
					[
						'element'             => 'address',
						'placeholder'         => 'e.g. 12 High Street, Bedford',
						'replace_placeholder' => true, // CL's own example is a US address.
					],
					[
						'element' => 'zipcode',
						'label'   => 'Postcode',
					],
					[ 'element' => 'map' ],
					// R8: who the professional serves. Nationwide / Online listings match every location search (Step 3).
					[
						'element'      => 'checkbox',
						'name'         => 'sp_coverage',
						'label'        => 'Coverage',
						'help_message' => 'Choose every area you serve.',
						'filterable'   => true, // Coverage filter in the archive sidebar (data/ajax-filter.php).
						'options'      => [
							[ 'label' => 'Local', 'value' => 'local' ],
							[ 'label' => 'County / Region', 'value' => 'region' ],
							[ 'label' => 'Nationwide UK', 'value' => 'nationwide' ],
							[ 'label' => 'Online / Remote UK', 'value' => 'online' ],
						],
					],
					[
						'element'         => 'textarea',
						'name'            => 'sp_coverage_areas',
						'label'           => 'Coverage areas',
						'placeholder'     => 'Towns, counties or regions you cover',
						'rows'            => 3,
						'membership_only' => true,
					],
				],
			],
			[
				'title'  => 'Contact',
				'fields' => [
					[
						'element'               => 'phone',
						'phone_default_country' => 'gb',
						'membership_only'       => true,
					],
					// Free on purpose: without an e-mail address CL shows no enquiry form. The address is not printed.
					[ 'element' => 'email' ],
					[
						'element'         => 'website',
						'membership_only' => true,
					],
					[
						'element'         => 'business_hours',
						'label'           => 'Opening hours',
						'help_message'    => 'Optional. Leave it off if your work has no fixed hours.',
						'membership_only' => true,
						'plans'           => [ 'premium' ],
						'add_to_existing' => true,
					],
				],
			],
			[
				'title'  => 'Full profile',
				'fields' => [
					[
						'element'         => 'description',
						'label'           => 'Full bio',
						'required'        => false,
						'membership_only' => true,
					],
					[
						'element'         => 'textarea',
						'name'            => 'sp_services',
						'label'           => 'Services',
						'placeholder'     => 'One service per line',
						'rows'            => 5,
						'membership_only' => true,
					],
					[
						'element'         => 'repeater',
						'name'            => 'sp_qualifications',
						'membership_only' => true,
						'label'   => 'Qualifications and certifications',
						'fields'  => [
							[ 'element' => 'text', 'name' => 'sp_qualification', 'label' => 'Qualification', 'placeholder' => 'e.g. BSc Nutrition' ],
							[ 'element' => 'text', 'name' => 'sp_qualification_body', 'label' => 'Awarded by', 'placeholder' => 'University or awarding body' ],
							[ 'element' => 'text', 'name' => 'sp_qualification_year', 'label' => 'Year', 'placeholder' => 'e.g. 2019' ],
						],
					],
					[
						'element'         => 'repeater',
						'name'            => 'sp_memberships',
						'membership_only' => true,
						'label'   => 'Association memberships',
						'fields'  => [
							[ 'element' => 'text', 'name' => 'sp_membership_body', 'label' => 'Association', 'placeholder' => 'e.g. British Dietetic Association' ],
							[ 'element' => 'text', 'name' => 'sp_membership_number', 'label' => 'Membership number' ],
						],
					],
					[
						'element'         => 'repeater',
						'name'            => 'sp_registrations',
						'membership_only' => true,
						'label'   => 'Regulatory registrations',
						'fields'  => [
							[ 'element' => 'text', 'name' => 'sp_registration_body', 'label' => 'Regulator', 'placeholder' => 'e.g. HCPC' ],
							[ 'element' => 'text', 'name' => 'sp_registration_number', 'label' => 'Registration number' ],
						],
					],
					[
						'element'         => 'social_profiles',
						'label'           => 'Social links',
						'membership_only' => true,
					],
					// R22 (client 2026-12-22): intro / promo video, embedded at the top of the paid gallery
					// ([spd_profile_gallery]). Links only, no video uploads.
					[
						'element'         => 'video_urls',
						'label'           => 'Intro or promo video',
						'placeholder'     => 'YouTube or Vimeo link',
						'help_message'    => 'Paste a YouTube or Vimeo link, e.g. https://youtu.be/abc123. Shown on upgraded listings.',
						'membership_only' => true,
						'plans'           => [ 'premium' ],
						'add_to_existing' => true,
					],
					[
						'element'         => 'repeater',
						'name'            => 'sp_faqs',
						'label'           => 'FAQs',
						'help_message'    => 'Optional. Questions clients often ask you, with your answers.',
						'max_repeat'      => 10,
						'collapsable'     => true,
						'membership_only' => true,
						'plans'           => [ 'premium' ],
						'add_to_existing' => true,
						'fields'          => [
							[ 'element' => 'text', 'name' => 'sp_faq_question', 'label' => 'Question', 'placeholder' => 'e.g. Do you offer online sessions?' ],
							[ 'element' => 'textarea', 'name' => 'sp_faq_answer', 'label' => 'Answer', 'rows' => 3 ],
						],
					],
				],
			],
		],
		// Listing details page (Phase 6): CL's Single Listing Layout builder, editable in the form builder
		// (Single Listing Layout tab). Written once to a form that has no active layout (FormsStep::apply_layout()).
		// A section/container lists 'fields' by meta name (form fields), 'shortcode:<tag>' or 'element:<layout element>'.
		// Empty sections hide themselves, so a free listing shows a compact "business card" (paid fields locked).
		// PLACEHOLDER copy: section titles until the client confirms.
		'single_layout'   => [
			// Items of CL layout elements, in this order (CL's other items are left out).
			'element_items' => [
				// Flag instead of CL's bin icon for Report abuse.
				'listing_actions' => [ 'favourite', 'share', 'report_abuse' => 'rtcl-icon-flag-empty' ],
			],
			'rows'          => [
				[
					'key'      => 'hero',
					'sections' => [
						[ 'key' => 'hero', 'css_class' => 'spd-sl-hero', 'fields' => [ 'shortcode:spd_profile_hero' ] ],
					],
				],
				[
					'key'          => 'body',
					'direction_sm' => 'column',
					'css_class'    => 'spd-sl-body',
					'columns'      => [
						[
							'key'      => 'main',
							'row_gap'  => 24,
							'sections' => [
								[ 'key' => 'about', 'title' => 'About', 'fields' => [ 'description' ] ],
								[ 'key' => 'services', 'title' => 'Services', 'css_class' => 'spd-sl-services', 'fields' => [ 'sp_services' ] ],
								[
									'key'        => 'credentials',
									'title'      => 'Credentials',
									'css_class'  => 'spd-sl-credentials',
									'containers' => [
										[ 'title' => 'Qualifications and certifications', 'fields' => [ 'sp_qualifications' ] ],
										[ 'title' => 'Association memberships', 'fields' => [ 'sp_memberships' ] ],
										[ 'title' => 'Regulatory registrations', 'fields' => [ 'sp_registrations' ] ],
									],
								],
								// Videos (R22, Premium) and photos (paid plans).
								[ 'key' => 'gallery', 'title' => 'Gallery', 'fields' => [ 'shortcode:spd_profile_gallery' ] ],
								[ 'key' => 'faqs', 'since' => '1.34.0', 'title' => 'Frequently asked questions', 'css_class' => 'spd-sl-faqs', 'fields' => [ 'sp_faqs' ] ],
								[ 'key' => 'coverage', 'title' => 'Location and coverage', 'fields' => [ 'sp_coverage', 'sp_coverage_areas', 'map' ] ],
							],
						],
						[
							'key'       => 'side',
							'width'     => 34,
							'width_sm'  => 100,
							'row_gap'   => 24,
							'css_class' => 'spd-sl-side',
							'sections'  => [
								// Harborly's actions row (Favourite, Share, Report abuse), no Print/Compare (element_items below).
								// 'since': added to a layout an earlier setup already wrote (FormsStep::layout_additions()).
								[ 'key' => 'actions', 'since' => '1.26.0', 'css_class' => 'spd-sl-actions', 'fields' => [ 'element:listing_actions' ] ],
								[ 'key' => 'claim', 'css_class' => 'spd-sl-claim', 'fields' => [ 'shortcode:spd_profile_claim' ] ],
								[ 'key' => 'contact', 'id' => 'spd-contact', 'css_class' => 'spd-sl-contact', 'fields' => [ 'element:listing_contact' ] ],
								[ 'key' => 'hours', 'since' => '1.34.0', 'title' => 'Opening hours', 'css_class' => 'spd-sl-hours', 'fields' => [ '_rtcl_bhs' ] ],
								[ 'key' => 'social', 'title' => 'Follow', 'css_class' => 'spd-sl-social', 'fields' => [ '_rtcl_social_profiles' ] ],
							],
						],
					],
				],
			],
		],
	],
];
