<?php
/**
 * Reads the child theme's Elementor exports (elementor-templates/*.json) for the setup steps.
 *
 * Term ids differ between sites, so an export never holds a category/location id. It holds a
 * token that is resolved on the site at import time (see data/elementor-templates.php):
 *   "spd:term:rtcl_category:fitness"      → the term id
 *   "spd:term_url:rtcl_category:fitness"  → the term archive URL (relative)
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup;

defined( 'ABSPATH' ) || exit;

final class ElementorExport {

	/** Taxonomies a token may point to. */
	const TAXONOMIES = [ 'rtcl_category', 'rtcl_location', 'rtcl_tag' ];

	/** Largest export file read (bytes). */
	const MAX_BYTES = 524288;

	/**
	 * Is Elementor loaded?
	 *
	 * @return bool
	 */
	public static function available() {
		return did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Read and check one export file.
	 *
	 * @param string   $file  File name in elementor-templates/ (a-z, 0-9, dashes, .json).
	 * @param string[] $types Allowed Elementor template types.
	 *
	 * @return array|string {title, type, content, page_settings} or an error message.
	 */
	public static function read( $file, array $types ) {
		$file = (string) $file;
		if ( ! preg_match( '/^[a-z0-9-]+\.json$/', $file ) ) {
			return __( 'Invalid file name.', 'slimming-plus' );
		}

		$path = dirname( SPD_PATH, 2 ) . '/elementor-templates/' . $file;
		if ( ! is_readable( $path ) || filesize( $path ) > self::MAX_BYTES ) {
			/* translators: %s: file name */
			return sprintf( __( 'File %s is missing or too large.', 'slimming-plus' ), $file );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
		$json = json_decode( (string) file_get_contents( $path ), true );
		if ( ! is_array( $json ) || empty( $json['title'] ) || empty( $json['content'] ) || ! is_array( $json['content'] )
			|| empty( $json['type'] ) || ! in_array( $json['type'], $types, true ) ) {
			/* translators: %s: file name */
			return sprintf( __( 'File %s is not a valid Elementor export.', 'slimming-plus' ), $file );
		}

		return [
			'title'         => sanitize_text_field( (string) $json['title'] ),
			'type'          => (string) $json['type'],
			'content'       => $json['content'],
			'page_settings' => isset( $json['page_settings'] ) && is_array( $json['page_settings'] ) ? $json['page_settings'] : [],
		];
	}

	/**
	 * Replace term tokens anywhere in the export content.
	 *
	 * @param mixed $value   Content (or part of it).
	 * @param array $missing Collects "taxonomy:slug" of tokens whose term does not exist.
	 *
	 * @return mixed
	 */
	public static function resolve( $value, array &$missing ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $item ) {
				$value[ $k ] = self::resolve( $item, $missing );
			}

			return $value;
		}
		if ( ! is_string( $value ) || 0 !== strpos( $value, 'spd:' ) ) {
			return $value;
		}
		if ( ! preg_match( '/^spd:(term|term_url):([a-z_]+):([a-z0-9-]+)$/', $value, $m ) || ! in_array( $m[2], self::TAXONOMIES, true ) ) {
			return $value;
		}

		$term = get_term_by( 'slug', $m[3], $m[2] );
		if ( ! $term instanceof \WP_Term ) {
			$missing[] = $m[2] . ':' . $m[3];

			return '';
		}
		if ( 'term' === $m[1] ) {
			return (string) $term->term_id;
		}
		$link = get_term_link( $term );

		return is_wp_error( $link ) ? '' : wp_make_link_relative( $link );
	}
}
