<?php
/**
 * Look of the toolkits "Listing Search" widget (welcome page and anywhere else it is placed).
 *
 * The widget runs in its "Auto Suggestion" style (set in elementor-templates/landing.json): a typed
 * location with suggestions, one category list and the keyword field. This class:
 *
 *   - adds the `spd-search` class (scopes assets/css/search-form.css): one search bar with icons
 *     and dividers, stacked fields on phones;
 *   - shorter placeholders that fit the bar ("Town or county", "All specialities", "Name or
 *     keyword"), only while this widget renders, so other CL forms keep their wording;
 *   - loads assets/js/search-form.js: suggestion lists open under their own field (styled, not at
 *     the end of the page), and a location typed over a picked one no longer sends the old one.
 *
 * Display only: no request input, no writes, nothing printed.
 *
 * Needs: Classified Listing Toolkits (`rtcl_el_search_widget_data` filter); without it nothing changes.
 *
 * Off switch: add_filter( 'spd_search_form', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class SearchForm {

	const HANDLE = 'spd-search-form';

	/** Widget template whose render gets the shorter placeholders. */
	const TEMPLATE = 'elementor/search/search';

	/** @var bool Inside a restyled widget's template. */
	private static $rendering = false;

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the child theme restyles the toolkits Listing Search widget.
		 *
		 * @param bool $on Default true.
		 */
		if ( ! apply_filters( 'spd_search_form', true ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
		add_filter( 'rtcl_el_search_widget_data', [ __CLASS__, 'widget_data' ] );
		add_action( 'rtcl_before_template_part', [ __CLASS__, 'before_template' ], 10, 3 );
		add_action( 'rtcl_after_template_part', [ __CLASS__, 'after_template' ], 10, 1 );
		add_filter( 'rtcl_get_select_location_text', [ __CLASS__, 'location_text' ] );
		add_filter( 'rtcl_get_select_category_text', [ __CLASS__, 'category_text' ] );
		add_filter( 'gettext_classified-listing-toolkits', [ __CLASS__, 'keyword_text' ], 10, 2 );
	}

	/**
	 * Start of a restyled widget's template.
	 *
	 * @param string $template_name Template name.
	 * @param string $located       Template file.
	 * @param mixed  $args          Template args.
	 *
	 * @return void
	 */
	public static function before_template( $template_name, $located = '', $args = [] ) {
		if ( self::TEMPLATE === $template_name && is_array( $args ) && isset( $args['classes'] )
			&& in_array( 'spd-search', (array) $args['classes'], true ) ) {
			self::$rendering = true;
		}
	}

	/**
	 * End of the widget's template.
	 *
	 * @param string $template_name Template name.
	 *
	 * @return void
	 */
	public static function after_template( $template_name ) {
		if ( self::TEMPLATE === $template_name ) {
			self::$rendering = false;
		}
	}

	/**
	 * @param string $text Default "Select a location".
	 *
	 * @return string
	 */
	public static function location_text( $text ) {
		return self::$rendering ? __( 'Town or county', 'slimming-plus' ) : $text;
	}

	/**
	 * @param string $text Default "Select a category".
	 *
	 * @return string
	 */
	public static function category_text( $text ) {
		return self::$rendering ? __( 'All specialities', 'slimming-plus' ) : $text;
	}

	/**
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 *
	 * @return string
	 */
	public static function keyword_text( $translation, $text ) {
		return ( self::$rendering && 'Enter your keyword here ...' === $text ) ? __( 'Name or keyword', 'slimming-plus' ) : $translation;
	}

	/**
	 * Register the assets; load them in the head on the welcome page, late anywhere else the widget prints.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( self::HANDLE, SPD_URL . 'assets/css/search-form.css', [], SPD_VERSION );
		wp_register_script( self::HANDLE, SPD_URL . 'assets/js/search-form.js', [ 'jquery' ], SPD_VERSION, true );

		$landing = PagesStep::page_id( 'landing' );
		if ( $landing && (int) get_queried_object_id() === (int) $landing ) {
			self::enqueue();
		}
	}

	/**
	 * Add the scope class to every Listing Search widget.
	 *
	 * @param mixed $data Widget template data.
	 *
	 * @return mixed
	 */
	public static function widget_data( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$data['classes']   = isset( $data['classes'] ) && is_array( $data['classes'] ) ? $data['classes'] : [];
		$data['classes'][] = 'spd-search';
		self::enqueue();

		return $data;
	}

	/**
	 * @return void
	 */
	private static function enqueue() {
		if ( ! wp_style_is( self::HANDLE, 'registered' ) ) {
			// Elementor editor preview renders before wp_enqueue_scripts in some requests.
			return;
		}
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
	}
}
