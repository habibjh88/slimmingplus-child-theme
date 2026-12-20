<?php
/**
 * Setup step: listing categories and locations (data/terms.php).
 *
 * Terms are matched by slug. A missing term is created under its parent;
 * an existing one is never renamed or moved.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class TermsStep extends Step {

	/** Only these taxonomies may be written by this step. */
	const TAXONOMIES = [ 'rtcl_category', 'rtcl_location' ];

	const MAX_DEPTH    = 4;
	const MAX_NAME_LEN = 190;

	/**
	 * @return string
	 */
	public function id() {
		return 'terms';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Listing categories and locations', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		foreach ( self::TAXONOMIES as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				return __( 'Activate Classified Listing first.', 'slimming-plus' );
			}
		}

		return '';
	}

	/**
	 * @return array
	 */
	public function plan() {
		return $this->walk_all( false );
	}

	/**
	 * @return array
	 */
	public function run() {
		return $this->walk_all( true );
	}

	/**
	 * @param bool $write Create missing terms (true) or only report (false).
	 *
	 * @return array
	 */
	private function walk_all( $write ) {
		$rows = [];
		foreach ( $this->data( 'terms' ) as $taxonomy => $terms ) {
			if ( ! in_array( $taxonomy, self::TAXONOMIES, true ) || ! is_array( $terms ) ) {
				$rows[] = $this->row( self::SKIP, (string) $taxonomy, __( 'Taxonomy not allowed in setup data.', 'slimming-plus' ) );
				continue;
			}
			$this->walk( $taxonomy, $terms, 0, '', 1, $write, $rows );
		}

		return $rows;
	}

	/**
	 * @param string   $taxonomy  Taxonomy.
	 * @param array    $terms     Term definitions.
	 * @param int|null $parent_id Parent term id; null when the parent does not exist yet (dry run).
	 * @param string   $path      Readable parent path.
	 * @param int      $depth     Current depth.
	 * @param bool     $write     Write or dry run.
	 * @param array    $rows      Result rows (by reference).
	 *
	 * @return void
	 */
	private function walk( $taxonomy, array $terms, $parent_id, $path, $depth, $write, array &$rows ) {
		if ( $depth > self::MAX_DEPTH ) {
			return;
		}
		foreach ( $terms as $def ) {
			if ( ! is_array( $def ) || empty( $def['name'] ) ) {
				continue;
			}
			$name = sanitize_text_field( (string) $def['name'] );
			$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, self::MAX_NAME_LEN ) : substr( $name, 0, self::MAX_NAME_LEN );
			$slug = sanitize_title( ! empty( $def['slug'] ) ? (string) $def['slug'] : $name );
			if ( '' === $name || '' === $slug ) {
				continue;
			}
			$label    = $taxonomy . ': ' . ( '' === $path ? '' : $path . ' › ' ) . $name;
			$children = isset( $def['children'] ) && is_array( $def['children'] ) ? $def['children'] : [];

			$existing = get_term_by( 'slug', $slug, $taxonomy );
			if ( $existing instanceof \WP_Term ) {
				$same_parent = null !== $parent_id && (int) $existing->parent === (int) $parent_id;
				$rows[]      = $this->row(
					$same_parent ? self::OK : self::KEEP,
					$label,
					$same_parent ? '' : __( 'Exists under another parent; left where it is.', 'slimming-plus' )
				);
				$this->walk( $taxonomy, $children, (int) $existing->term_id, $path . ( '' === $path ? '' : ' › ' ) . $name, $depth + 1, $write, $rows );
				continue;
			}

			$new_id = null;
			if ( $write ) {
				if ( null === $parent_id ) {
					$rows[] = $this->row( self::SKIP, $label, __( 'Parent term is missing.', 'slimming-plus' ) );
					continue;
				}
				$created = wp_insert_term(
					$name,
					$taxonomy,
					[
						'slug'   => $slug,
						'parent' => (int) $parent_id,
					]
				);
				if ( is_wp_error( $created ) ) {
					$rows[] = $this->row( self::ERROR, $label, $created->get_error_message() );
					continue;
				}
				$new_id = (int) $created['term_id'];
			}
			$rows[] = $this->row( self::CREATE, $label, $slug );
			$this->walk( $taxonomy, $children, $new_id, $path . ( '' === $path ? '' : ' › ' ) . $name, $depth + 1, $write, $rows );
		}
	}
}
