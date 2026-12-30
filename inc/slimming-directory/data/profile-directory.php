<?php
/**
 * Setup data: "Professional Directory" panel on member profiles (ProfileDirectoryStep).
 *
 * The widget is placed once, above the other widgets of BuddyBoss' "Members → Single Profile" sidebar.
 * After that it belongs to the admin (Appearance › Widgets). The categories are read live from
 * Listings › Categories; there is no list to maintain here.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	'sidebar' => 'profile',
	'widget'  => [
		'title'  => 'Professional Directory',
		'text'   => 'Choose a category to find a professional.',
		'button' => 'View all professionals',
	],
];
