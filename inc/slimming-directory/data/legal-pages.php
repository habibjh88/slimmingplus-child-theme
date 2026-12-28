<?php
/**
 * Setup data: Privacy Policy and Terms and Conditions (src/Setup/Steps/LegalPagesStep.php).
 *
 * Text: data/legal/*.html, made from the client's documents (received 2026-12-24) by
 * tools/build-legal.py in the project folder. Editor blocks, one block per line.
 *
 * values  Details the client still has to send. A line whose {{token}} is empty is left out of the
 *         page. Fill a value in, raise "revision" on the pages that use it and raise SETUP_VERSION.
 * pages   key       Stable setup key (page id kept in option spd_setup_legal_pages).
 *         component BuddyBoss page setting ("privacy" / "terms", option bp-pages).
 *         slug      Page slug (BuddyBoss already made empty pages with these slugs).
 *         title     Page title.
 *         replaces  Titles of the empty BuddyBoss page that may be changed to "title".
 *         file      Text file in data/legal/.
 *         revision  Raise it when the text changes: a page nobody has edited is updated.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	'values' => [
		'company_number'         => '', // Both documents; the client sent "[INSERT COMPANY NUMBER]" / "00000000".
		'privacy_email'          => 'hello@slimming.co.uk', // Default: the site's own address.
		'privacy_effective_date' => '01 January 2027', // Default: same date as the client's Terms.
		'privacy_updated_date'   => '01 January 2027',
	],
	'pages'  => [
		[
			'key'       => 'privacy',
			'component' => 'privacy',
			'slug'      => 'privacy-policy',
			'title'     => 'Privacy Policy',
			'replaces'  => [],
			'file'      => 'privacy-policy.html',
			'revision'  => 2,
		],
		[
			'key'       => 'terms',
			'component' => 'terms',
			'slug'      => 'terms-of-service',
			'title'     => 'Terms and Conditions',
			'replaces'  => [ 'Terms of Service' ],
			'file'      => 'terms.html',
			'revision'  => 1,
		],
	],
];
