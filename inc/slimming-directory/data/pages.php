<?php
/**
 * Setup data: pages the directory needs (src/Setup/Steps/PagesStep.php).
 *
 * key     Stable setup key (the page id is kept in option spd_setup_pages under this key).
 * slug    Page slug. An existing page with this slug is used as it is.
 * title   Page title (placeholder copy until the client sends theirs).
 * content Page content: only the directory shortcodes below are allowed.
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
];
