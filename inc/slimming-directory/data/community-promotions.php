<?php
/**
 * Setup data: "Featured professionals" and sponsored banners on the community pages (PromotionsStep).
 *
 * Each widget is placed once per sidebar; after that it belongs to the admin (Appearance › Widgets).
 * after: the widget (id base) it goes below, '' = top of the sidebar. Order matters: later rows with ''
 * land above earlier ones.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_featured = [
	'title'  => 'Featured professionals',
	'label'  => 'Promoted',
	'button' => 'View all professionals',
	'count'  => 4,
];
$spd_rows     = [];
foreach ( [ 'activity_right', 'members', 'groups', 'group', 'forums' ] as $spd_sidebar ) {
	$spd_rows[] = [ 'sidebar' => $spd_sidebar, 'widget' => 'featured', 'after' => '', 'settings' => $spd_featured ];
	$spd_rows[] = [ 'sidebar' => $spd_sidebar, 'widget' => 'banner', 'after' => '', 'settings' => [ 'count' => 1 ] ];
}
// Profiles: the Professional Directory stays near the top (client, 2026-12-30), one banner above it.
$spd_rows[] = [ 'sidebar' => 'profile', 'widget' => 'featured', 'after' => 'spd-directory', 'settings' => $spd_featured ];
$spd_rows[] = [ 'sidebar' => 'profile', 'widget' => 'banner', 'after' => '', 'settings' => [ 'count' => 1 ] ];

return $spd_rows;
