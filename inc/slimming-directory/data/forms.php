<?php
/**
 * Setup data: Classified Listing form builder forms.
 *
 * PLACEHOLDER field list (R6, R8, R10) until the client confirms what free and paid listings show
 * (SlimmingPlus.md section 6). Plan gating (free vs upgrade sections) is Phase 3, not done here.
 *
 * Form:  slug (match key, never renamed), title, make_default, replace_default (default-form slugs
 *        we may take over: CL's stock form), draft_forms (stock forms set to draft once,
 *        only when published, not default and unused), settings, sections.
 * Field: element (a CL form builder element; presets use their own meta name), and optional
 *        label, name (custom fields only), placeholder, help_message, required, options, fields (repeater), rows,
 *        phone_default_country (2-letter code).
 * A form that already exists (same slug) is never changed: edit it in the form builder.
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
						'element' => 'images',
						'label'   => 'Photo, logo and gallery',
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
					[ 'element' => 'address' ],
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
						'options'      => [
							[ 'label' => 'Local', 'value' => 'local' ],
							[ 'label' => 'County / Region', 'value' => 'region' ],
							[ 'label' => 'Nationwide UK', 'value' => 'nationwide' ],
							[ 'label' => 'Online / Remote UK', 'value' => 'online' ],
						],
					],
					[
						'element'     => 'textarea',
						'name'        => 'sp_coverage_areas',
						'label'       => 'Coverage areas',
						'placeholder' => 'Towns, counties or regions you cover',
						'rows'        => 3,
					],
				],
			],
			[
				'title'  => 'Contact',
				'fields' => [
					[
						'element'               => 'phone',
						'phone_default_country' => 'gb',
					],
					[ 'element' => 'email' ],
					[ 'element' => 'website' ],
				],
			],
			[
				'title'  => 'Full profile',
				'fields' => [
					[
						'element'  => 'description',
						'label'    => 'Full bio',
						'required' => false,
					],
					[
						'element'     => 'textarea',
						'name'        => 'sp_services',
						'label'       => 'Services',
						'placeholder' => 'One service per line',
						'rows'        => 5,
					],
					[
						'element' => 'repeater',
						'name'    => 'sp_qualifications',
						'label'   => 'Qualifications and certifications',
						'fields'  => [
							[ 'element' => 'text', 'name' => 'sp_qualification', 'label' => 'Qualification', 'placeholder' => 'e.g. BSc Nutrition' ],
							[ 'element' => 'text', 'name' => 'sp_qualification_body', 'label' => 'Awarded by', 'placeholder' => 'University or awarding body' ],
							[ 'element' => 'text', 'name' => 'sp_qualification_year', 'label' => 'Year', 'placeholder' => 'e.g. 2019' ],
						],
					],
					[
						'element' => 'repeater',
						'name'    => 'sp_memberships',
						'label'   => 'Association memberships',
						'fields'  => [
							[ 'element' => 'text', 'name' => 'sp_membership_body', 'label' => 'Association', 'placeholder' => 'e.g. British Dietetic Association' ],
							[ 'element' => 'text', 'name' => 'sp_membership_number', 'label' => 'Membership number' ],
						],
					],
					[
						'element' => 'repeater',
						'name'    => 'sp_registrations',
						'label'   => 'Regulatory registrations',
						'fields'  => [
							[ 'element' => 'text', 'name' => 'sp_registration_body', 'label' => 'Regulator', 'placeholder' => 'e.g. HCPC' ],
							[ 'element' => 'text', 'name' => 'sp_registration_number', 'label' => 'Registration number' ],
						],
					],
					[
						'element' => 'social_profiles',
						'label'   => 'Social links',
					],
				],
			],
		],
	],
];
