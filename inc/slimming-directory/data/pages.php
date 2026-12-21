<?php
/**
 * Setup data: pages the directory needs (src/Setup/Steps/PagesStep.php).
 *
 * key       Stable setup key (the page id is kept in option spd_setup_pages under this key).
 * slug      Page slug. An existing page with this slug is used as it is.
 * title     Page title (placeholder copy until the client sends theirs).
 * content   Page content: only the directory shortcodes below are allowed ('' for an Elementor page).
 * elementor Optional: export file in elementor-templates/ (type "page"); the page is built with
 *           Elementor from it. Placeholder copy until the client sends theirs.
 * public    Optional: true = logged-out visitors may open it on the BuddyBoss Private Network.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	[
		'key'     => 'professional-join',
		'slug'    => 'join-as-professional',
		'title'   => 'Join as a professional',
		'content' => "<!-- wp:shortcode -->\n[spd_professional_join]\n<!-- /wp:shortcode -->",
	],
	[
		'key'       => 'partnerships',
		'slug'      => 'partnerships',
		'title'     => 'National partnerships',
		'content'   => '',
		'elementor' => 'partnerships.json',
		'public'    => true,
	],
];
