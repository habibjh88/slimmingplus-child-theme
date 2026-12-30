<?php
/**
 * Setup data: pages the directory needs (src/Setup/Steps/PagesStep.php).
 *
 * key       Stable setup key (the page id is kept in option spd_setup_pages under this key).
 * slug      Page slug. An existing page with this slug is used as it is.
 * title     Page title (placeholder copy until the client sends theirs).
 * was       Optional: earlier setup titles; a page that still has one of them gets the new title.
 * content   Page content: only the directory shortcodes below are allowed ('' for an Elementor page).
 * elementor Optional: export file in elementor-templates/ (type "page"); the page is built with
 *           Elementor from it. Placeholder copy until the client sends theirs.
 * public    Optional: true = logged-out visitors may open it on the BuddyBoss Private Network.
 * revision  Optional (Elementor pages, default 1): raise it when the export changes. A page built
 *           from an older revision is rebuilt only while nobody has edited it.
 *
 * "landing" is the visitors' home page: served at / (src/BuddyBoss/HomeLanding.php), login and
 * registration on one screen (src/Elementor/LoginRegisterWidget.php); its own address is /welcome/. "login" is the short /login/ link to that
 * login screen (src/BuddyBoss/CleanLogin.php).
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
		'key'     => 'community-join',
		'slug'    => 'join-community',
		'title'   => 'Join Slimming Plus',
		'was'     => [ 'Join the community' ],
		'content' => "<!-- wp:shortcode -->\n[spd_community_join]\n<!-- /wp:shortcode -->",
		'public'  => true,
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
		// 5: full landing page with the member login form; served at / for visitors
		// (src/BuddyBoss/HomeLanding.php, client 2026-12-22 "like facebook.com").
		// 6: redesign (illustrations in elementor-templates/assets/, Animated Headline, Call to Action).
		// 7: card columns used the widget animation key and stayed invisible; featured band hidden while empty.
		// 8: partnerships banner no longer zooms on hover.
		// 9: search form uses the Auto Suggestion style (one location field, one category list).
		// 10: links are spd:url: tokens, so they work when WordPress lives in a subfolder.
		// 11: tighter spacing (login card, search card, section headers), wider hero badges, no content zoom on the partnerships banner.
		// 12: same space above and below the "Ready to start your journey?" panel.
		// 13: open registration: JOIN NOW opens the join form, "Request to join" section removed.
		// 14: login, JOIN NOW and the search only; the eight sections below were removed (client 2026-12-29).
		// 15: login and registration only, on one screen, no header or footer (client 2026-12-30).
		'revision'  => 15,
	],
	[
		'key'     => 'login',
		'slug'    => 'login',
		'title'   => 'Login',
		'content' => '',
	],
];
