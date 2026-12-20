<?php
/**
 * Setup data: listing categories and locations.
 *
 * PLACEHOLDER until the client sends the real category / specialism list (SlimmingPlus.md section 6).
 * Terms are matched by slug: renaming a name here does not rename an existing term.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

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
	'rtcl_location' => [
		[ 'name' => 'England', 'slug' => 'england' ],
		[ 'name' => 'Scotland', 'slug' => 'scotland' ],
		[ 'name' => 'Wales', 'slug' => 'wales' ],
		[ 'name' => 'Northern Ireland', 'slug' => 'northern-ireland' ],
	],
];
