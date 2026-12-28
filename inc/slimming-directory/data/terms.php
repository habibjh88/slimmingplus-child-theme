<?php
/**
 * Setup data: listing categories and locations.
 *
 * Default list (Mamun 2026-12-24: professional defaults instead of waiting for the client).
 * Keep every name unique in the tree: the CSV import matches a category by name alone.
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
				[ 'name' => 'Weight Loss Group', 'slug' => 'weight-loss-group' ],
				[ 'name' => 'Weight Management Clinic', 'slug' => 'weight-management-clinic' ],
				[ 'name' => 'Behaviour Change Coach', 'slug' => 'behaviour-change-coach' ],
			],
		],
		[
			'name'     => 'Nutrition & Diet',
			'slug'     => 'nutrition-diet',
			'children' => [
				[ 'name' => 'Dietitian', 'slug' => 'dietitian' ],
				[ 'name' => 'Nutritionist', 'slug' => 'nutritionist' ],
				[ 'name' => 'Nutritional Therapist', 'slug' => 'nutritional-therapist' ],
				[ 'name' => 'Sports Nutritionist', 'slug' => 'sports-nutritionist' ],
				[ 'name' => 'Healthy Cooking & Meal Planning', 'slug' => 'healthy-cooking-meal-planning' ],
			],
		],
		[
			'name'     => 'Fitness',
			'slug'     => 'fitness',
			'children' => [
				[ 'name' => 'Personal Trainer', 'slug' => 'personal-trainer' ],
				[ 'name' => 'Fitness Instructor', 'slug' => 'fitness-instructor' ],
				[ 'name' => 'Yoga & Pilates', 'slug' => 'yoga-pilates' ],
				[ 'name' => 'Strength & Conditioning Coach', 'slug' => 'strength-conditioning-coach' ],
				[ 'name' => 'Running & Walking Coach', 'slug' => 'running-walking-coach' ],
				[ 'name' => 'Gym & Fitness Studio', 'slug' => 'gym-fitness-studio' ],
			],
		],
		[
			'name'     => 'Health',
			'slug'     => 'health',
			'children' => [
				[ 'name' => 'Physiotherapist', 'slug' => 'physiotherapist' ],
				[ 'name' => 'Health Coach', 'slug' => 'health-coach' ],
				[ 'name' => 'Osteopath', 'slug' => 'osteopath' ],
				[ 'name' => 'Chiropractor', 'slug' => 'chiropractor' ],
				[ 'name' => 'Sports & Massage Therapist', 'slug' => 'sports-massage-therapist' ],
				[ 'name' => 'Menopause & Women’s Health', 'slug' => 'menopause-womens-health' ],
				[ 'name' => 'Diabetes & Long-Term Conditions Support', 'slug' => 'diabetes-long-term-conditions' ],
			],
		],
		[
			'name'     => 'Wellbeing',
			'slug'     => 'wellbeing',
			'children' => [
				[ 'name' => 'Counsellor', 'slug' => 'counsellor' ],
				[ 'name' => 'Life Coach', 'slug' => 'life-coach' ],
				[ 'name' => 'Hypnotherapist', 'slug' => 'hypnotherapist' ],
				[ 'name' => 'Psychotherapist', 'slug' => 'psychotherapist' ],
				[ 'name' => 'CBT Therapist', 'slug' => 'cbt-therapist' ],
				[ 'name' => 'Mindfulness & Meditation Teacher', 'slug' => 'mindfulness-meditation' ],
				[ 'name' => 'Sleep & Stress Coach', 'slug' => 'sleep-stress-coach' ],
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
