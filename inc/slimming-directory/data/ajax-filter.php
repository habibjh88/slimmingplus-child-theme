<?php
/**
 * Setup data: CL Ajax filter for the directory archives (AjaxFilterStep).
 *
 * The filter form goes into rtcl_filter_settings (CL › Settings › Ajax Filter builder) and a
 * "Classified Listing Ajax Filter" widget showing it goes into the Listing archive sidebar.
 * Both are created once; after that they belong to the admin (edit them in the filter builder
 * and in Appearance › Widgets).
 *
 * Item ids and their keys come from CL's Options::filterFormItems() ("cf" = CL Pro custom
 * fields: it lists the form fields marked filterable, here sp_coverage, see data/forms.php).
 * Only keys CL defines for an item are accepted; text, select, switch and number values only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	'filter' => [
		'id'    => 'spd-directory',
		'name'  => 'Directory filter',
		'items' => [
			[
				'id'          => 'search',
				'title'       => 'Keyword',
				'placeholder' => 'Name, service or specialism',
			],
			[
				'id'         => 'category',
				'title'      => 'Category',
				'type'       => 'checkbox',
				'show_count' => 1,
				'more_less'  => 1,
			],
			[
				'id'         => 'location',
				'title'      => 'Location',
				'type'       => 'checkbox',
				'show_count' => 1,
				'more_less'  => 1,
			],
			[
				'id'    => 'radius_filter',
				'title' => 'Distance',
				'unit'  => 'miles',
			],
			[
				'id'    => 'cf',
				'title' => 'Coverage',
			],
		],
	],
	'widget' => [
		'sidebar' => 'rtcl-archive-sidebar',
		'title'   => 'Find a professional',
	],
];
