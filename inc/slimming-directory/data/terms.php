<?php
/**
 * Setup data: listing categories and locations.
 *
 * PLACEHOLDER until the client sends the real category / specialism list (SlimmingPlus.md section 6).
 * Terms are matched by slug: renaming a name here does not rename an existing term.
 * Locations: data/locations-uk.php (real UK geography, not a placeholder).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$uk_locations = include __DIR__ . '/locations-uk.php';

return [
	'rtcl_category' => [
		[
			'name'     => 'Weight Management',
			'slug'     => 'weight-management',
			'children' => [
				[ 'name' => 'Weight Loss Coach', 'slug' => 'weight-loss-coach' ],
				[ 'name' => 'Slimming Consultant', 'slug' => 'slimming-consultant' ],
			],
		],
		[
			'name'     => 'Nutrition & Diet',
			'slug'     => 'nutrition-diet',
			'children' => [
				[ 'name' => 'Dietitian', 'slug' => 'dietitian' ],
				[ 'name' => 'Nutritionist', 'slug' => 'nutritionist' ],
				[ 'name' => 'Nutritional Therapist', 'slug' => 'nutritional-therapist' ],
			],
		],
		[
			'name'     => 'Fitness',
			'slug'     => 'fitness',
			'children' => [
				[ 'name' => 'Personal Trainer', 'slug' => 'personal-trainer' ],
				[ 'name' => 'Fitness Instructor', 'slug' => 'fitness-instructor' ],
				[ 'name' => 'Yoga & Pilates', 'slug' => 'yoga-pilates' ],
			],
		],
		[
			'name'     => 'Health',
			'slug'     => 'health',
			'children' => [
				[ 'name' => 'Physiotherapist', 'slug' => 'physiotherapist' ],
				[ 'name' => 'Health Coach', 'slug' => 'health-coach' ],
			],
		],
		[
			'name'     => 'Wellbeing',
			'slug'     => 'wellbeing',
			'children' => [
				[ 'name' => 'Counsellor', 'slug' => 'counsellor' ],
				[ 'name' => 'Life Coach', 'slug' => 'life-coach' ],
				[ 'name' => 'Hypnotherapist', 'slug' => 'hypnotherapist' ],
			],
		],
	],
	// UK nation → county / council area → town / city, from data/locations-uk.php (slugs from names).
	'rtcl_location' => array_map(
		static function ( $nation, $areas ) {
			return [
				'name'     => $nation,
				'children' => array_map(
					static function ( $area, $towns ) {
						return [
							'name'     => $area,
							'children' => array_map(
								static function ( $town ) {
									return [ 'name' => $town ];
								},
								$towns
							),
						];
					},
					array_keys( $areas ),
					$areas
				),
			];
		},
		array_keys( $uk_locations ),
		$uk_locations
	),
];
