<?php
/**
 * Setup step: Elementor templates from the child theme (data/elementor-templates.php).
 *
 * Imports each JSON export from elementor-templates/ into the Elementor template library,
 * after resolving its term tokens (see the data file) to this site's term ids and URLs.
 * A template is matched by its setup key (option spd_setup_elementor_templates) or by its
 * exact title. An existing template is never changed. One an admin deleted is not imported again.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

use SlimmingPlus\Directory\Setup\ElementorExport;

defined( 'ABSPATH' ) || exit;

final class ElementorTemplatesStep extends Step {

	/** Option: setup key => template id of the templates this step imported or adopted. */
	const OPTION_TEMPLATES = 'spd_setup_elementor_templates';

	/** Template types this step may create. */
	const TYPES = [ 'section', 'page' ];

	/**
	 * @return string
	 */
	public function id() {
		return 'elementor-templates';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Elementor templates', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		if ( ! ElementorExport::available() ) {
			return __( 'Elementor is not active.', 'slimming-plus' );
		}

		return '';
	}

	/**
	 * @return array
	 */
	public function plan() {
		return $this->process( false );
	}

	/**
	 * @return array
	 */
	public function run() {
		return $this->process( true );
	}

	/**
	 * @param bool $write Import templates (true) or only report (false).
	 *
	 * @return array
	 */
	private function process( $write ) {
		$rows  = [];
		$known = get_option( self::OPTION_TEMPLATES, [] );
		$known = is_array( $known ) ? $known : [];

		foreach ( $this->data( 'elementor-templates' ) as $raw ) {
			$def = $this->load( $raw );
			if ( is_string( $def ) ) {
				$rows[] = $this->row( self::SKIP, __( 'Invalid template', 'slimming-plus' ), $def );
				continue;
			}
			/* translators: %s: template title */
			$label = sprintf( __( 'Template: %s', 'slimming-plus' ), $def['title'] );

			// Known template (imported or adopted earlier).
			if ( isset( $known[ $def['key'] ] ) ) {
				$status = get_post_status( absint( $known[ $def['key'] ] ) );
				if ( $status && 'trash' !== $status ) {
					$rows[] = $this->row( self::OK, $label, __( 'Exists; left as it is.', 'slimming-plus' ) );
				} else {
					$rows[] = $this->row( self::KEEP, $label, __( 'Deleted by an admin; not imported again.', 'slimming-plus' ) );
				}
				continue;
			}

			// Same title already in the library (e.g. imported by hand): adopt it, never change it.
			$existing = $this->find_by_title( $def['title'] );
			if ( $existing ) {
				if ( $write ) {
					$known[ $def['key'] ] = $existing;
					update_option( self::OPTION_TEMPLATES, $known, false );
				}
				/* translators: %d: template id */
				$rows[] = $this->row( self::OK, $label, sprintf( __( 'Uses the existing template #%d (not changed).', 'slimming-plus' ), $existing ) );
				continue;
			}

			$missing = [];
			$content = ElementorExport::resolve( $def['content'], $missing );
			if ( $missing ) {
				/* translators: %s: comma-separated list of taxonomy:slug or asset:file */
				$rows[] = $this->row( self::SKIP, $label, sprintf( __( 'Unknown terms or missing images: %s (run the terms step or fix the template).', 'slimming-plus' ), implode( ', ', array_unique( $missing ) ) ) );
				continue;
			}

			if ( $write ) {
				$source = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' );
				$id     = $source ? $source->save_item(
					[
						'content'       => $content,
						'title'         => $def['title'],
						'type'          => $def['type'],
						'page_settings' => $def['page_settings'],
					]
				) : 0;
				if ( is_wp_error( $id ) || ! $id ) {
					$rows[] = $this->row( self::ERROR, $label, __( 'The template could not be saved.', 'slimming-plus' ) );
					continue;
				}
				$known[ $def['key'] ] = (int) $id;
				update_option( self::OPTION_TEMPLATES, $known, false );
			}
			/* translators: %s: file name */
			$rows[] = $this->row( self::CREATE, $label, sprintf( __( 'Imported from %s', 'slimming-plus' ), $def['file'] ) );
		}

		return $rows;
	}

	/**
	 * Validate a data entry and read its JSON file.
	 *
	 * @param mixed $raw Raw entry.
	 *
	 * @return array|string Clean template or an error message.
	 */
	private function load( $raw ) {
		if ( ! is_array( $raw ) || empty( $raw['key'] ) || empty( $raw['file'] ) ) {
			return __( 'Entry needs key and file.', 'slimming-plus' );
		}
		$key = sanitize_key( (string) $raw['key'] );
		if ( '' === $key ) {
			return __( 'Invalid key or file name.', 'slimming-plus' );
		}
		$export = ElementorExport::read( (string) $raw['file'], self::TYPES );
		if ( is_string( $export ) ) {
			return $export;
		}

		return [ 'key' => $key, 'file' => (string) $raw['file'] ] + $export;
	}

	/**
	 * Library template id with exactly this title (any status but trash), or 0.
	 *
	 * @param string $title Template title.
	 *
	 * @return int
	 */
	private function find_by_title( $title ) {
		$query = new \WP_Query(
			[
				'post_type'              => 'elementor_library',
				'post_status'            => [ 'publish', 'draft', 'pending', 'private', 'future' ],
				'title'                  => $title,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'suppress_filters'       => true,
			]
		);

		return $query->posts ? (int) $query->posts[0] : 0;
	}
}
