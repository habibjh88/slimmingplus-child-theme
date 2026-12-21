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
 * revision  Optional (Elementor pages, default 1): raise it when the export changes. A page built
 *           from an older revision is rebuilt only while nobody has edited it.
 *
 * "landing" is a public intro page at /welcome/; "login" is the short /login/ link to the
 * BuddyBoss sign-in screen (src/BuddyBoss/CleanLogin.php).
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
	[
		'key'       => 'landing',
		'slug'      => 'welcome',
		'title'     => 'Welcome to Slimming Plus',
		'content'   => '',
		'elementor' => 'landing.json',
		'public'    => true,
		// 3: same design as revision 1 again (revision 2 had a login form; the client wants the
		// BuddyBoss sign-in screen back, 2026-12-21).
		'revision'  => 3,
	],
	[
		'key'     => 'login',
		'slug'    => 'login',
		'title'   => 'Login',
		'content' => '',
	],
];
