<?php
/**
 * Setup data: site footer columns (src/Setup/Steps/FooterMenusStep.php).
 *
 * One entry per BuddyBoss footer widget area. The step creates the menu and puts it in the area,
 * but only while the area still holds exactly the menus listed in "replaces" (the original
 * footer, whose links pointed at one admin's profile). An area an admin has changed is kept.
 *
 * key      Stable setup key (menu id kept in option spd_setup_footer_menus).
 * sidebar  Widget area id (BuddyBoss theme: footer-1 … footer-4).
 * replaces Slugs of the menus the area holds today, in order.
 * menu     Menu name (Appearance → Menus).
 * title    Column heading (widget title).
 * items    type "page": a published page, by slug (skipped when missing).
 *          type "bp":   a BuddyBoss link, by nav slug. "login" shows only to visitors; every
 *                       other slug ("profile", "messages", "logout"…) only to signed-in members,
 *                       pointing at their own profile.
 *
 *          added:       optional; true = also put once into a menu this step made earlier, when it
 *                       has no link to that page yet (every other item of an existing menu is left alone).
 *
 * Placeholder copy until the client sends theirs.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	[
		'key'      => 'directory',
		'sidebar'  => 'footer-1',
		'replaces' => [ 'footer-column-1', 'footer-column-1-menu-2' ],
		'menu'     => 'Footer: Directory',
		'title'    => 'Directory',
		'items'    => [
			[ 'type' => 'page', 'slug' => 'listings', 'title' => 'Find a professional' ],
			[ 'type' => 'page', 'slug' => 'join-as-professional', 'title' => 'Join as a professional' ],
		],
	],
	[
		'key'      => 'community',
		'sidebar'  => 'footer-2',
		'replaces' => [ 'footer-column-2' ],
		'menu'     => 'Footer: Community',
		'title'    => 'Community',
		'items'    => [
			[ 'type' => 'page', 'slug' => 'news-feed', 'title' => 'News feed' ],
			[ 'type' => 'page', 'slug' => 'members', 'title' => 'Members' ],
			[ 'type' => 'page', 'slug' => 'groups', 'title' => 'Groups' ],
			[ 'type' => 'page', 'slug' => 'forums', 'title' => 'Forums' ],
		],
	],
	[
		'key'      => 'account',
		'sidebar'  => 'footer-3',
		'replaces' => [ 'footer-column-3', 'footer-column-3-menu-2' ],
		'menu'     => 'Footer: Your account',
		'title'    => 'Your account',
		'items'    => [
			[ 'type' => 'bp', 'slug' => 'login', 'title' => 'Log in' ],
			[ 'type' => 'bp', 'slug' => 'profile', 'title' => 'My profile' ],
			[ 'type' => 'bp', 'slug' => 'messages', 'title' => 'Messages' ],
			[ 'type' => 'bp', 'slug' => 'notifications', 'title' => 'Notifications' ],
			[ 'type' => 'bp', 'slug' => 'settings', 'title' => 'Account settings' ],
			[ 'type' => 'bp', 'slug' => 'logout', 'title' => 'Log out' ],
		],
	],
	[
		'key'      => 'about',
		'sidebar'  => 'footer-4',
		'replaces' => [ 'footer-column-4' ],
		'menu'     => 'Footer: About',
		'title'    => 'About',
		'items'    => [
			[ 'type' => 'page', 'slug' => 'contact-us', 'title' => 'Contact us' ],
			[ 'type' => 'page', 'slug' => 'partnerships', 'title' => 'Partner with us' ],
			[ 'type' => 'page', 'slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'added' => true ],
			[ 'type' => 'page', 'slug' => 'terms-of-service', 'title' => 'Terms and Conditions', 'added' => true ],
		],
	],
];
