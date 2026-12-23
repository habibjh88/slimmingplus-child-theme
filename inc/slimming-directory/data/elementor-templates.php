<?php
/**
 * Setup data: Elementor templates imported from the child theme's elementor-templates/ folder
 * (src/Setup/Steps/ElementorTemplatesStep.php).
 *
 * key  Stable setup key (the template id is kept in option spd_setup_elementor_templates).
 * file JSON file name in elementor-templates/ (Elementor export format).
 *
 * Term ids differ between sites, so a template never holds a category/location id. It holds a
 * token that is resolved on the site at import time (an unknown slug stops that template):
 *   "spd:term:rtcl_category:fitness"      → the term id (inside a widget's category list)
 *   "spd:term_url:rtcl_category:fitness"  → the term archive URL (relative, for links)
 *   "spd:url:/listings/"                  → a site path under home_url() (never write "/listings/":
 *                                            it breaks when WordPress lives in a subfolder)
 * Taxonomies: rtcl_category, rtcl_location, rtcl_tag.
 *
 * A template with the same title that already exists is used as it is. An imported template is
 * never changed again; one an admin deleted is not imported again.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	[
		'key'  => 'featured-professionals',
		'file' => 'featured-professionals.json',
	],
	[
		'key'  => 'featured-by-category',
		'file' => 'featured-by-category.json',
	],
];
