<?php
/**
 * Demo content: invented organisations for previewing sponsored categories, the Partnerships page and the
 * community banners (Tools → Slimming Plus setup → Demo sponsors and banners; src/Setup/DemoSponsors.php).
 *
 * No real brands. The pictures are our own drawings: data/demo-sponsors/<key>-logo.png, -banner.jpg
 * (category page) and -community.jpg (community banner). Links go to the Partnerships page of this site.
 *
 * Fields: key (stable, never change), name, category (slug, data/terms.php), message (category banner and
 *         Partnerships page), text (community banner, 140 characters at most), button.
 * Health has no demo sponsor on purpose, so a free category can be tried at the sponsorship checkout.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	[
		'key'      => 'brindlemoor',
		'name'     => 'Brindlemoor Weight Clinics',
		'category' => 'weight-management',
		'message'  => 'Weight management programmes led by nurses and dietitians, in clinics and online. Sample sponsor for this preview.',
		'text'     => 'Friendly weight clinics, in person and online. Sample advert.',
		'button'   => 'See the programmes',
	],
	[
		'key'      => 'nutrivale',
		'name'     => 'Nutrivale Kitchen',
		'category' => 'nutrition-diet',
		'message'  => 'Balanced recipe boxes with clear portions and nutrition facts for every meal. Sample sponsor for this preview.',
		'text'     => 'Balanced recipe boxes, portioned for you. Sample advert.',
		'button'   => 'Browse the recipes',
	],
	[
		'key'      => 'stridewell',
		'name'     => 'Stridewell Active',
		'category' => 'fitness',
		'message'  => 'Beginner running and walking groups, with a coach at every session. Sample sponsor for this preview.',
		'text'     => 'Walking and running groups for beginners. Sample advert.',
		'button'   => 'Find a group',
	],
	[
		'key'      => 'calmharbour',
		'name'     => 'Calmharbour Mind',
		'category' => 'wellbeing',
		'message'  => 'Short guided sessions for sleep, stress and everyday balance. Sample sponsor for this preview.',
		'text'     => 'Guided sessions for better sleep and less stress. Sample advert.',
		'button'   => 'Try a session',
	],
];
