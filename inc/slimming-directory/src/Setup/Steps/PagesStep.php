<?php
/**
 * Setup step: directory pages (data/pages.php).
 *
 * A page is matched by its setup key (option spd_setup_pages) or by its slug. An existing
 * page is never changed, except its title while it is still an earlier setup title ("was"), and an
 * Elementor page whose export has a newer "revision" and that
 * nobody has edited since setup built it (rebuilt in place). A page an admin deleted or trashed
 * is not created again. A page with an "elementor" export file is built with Elementor (wp-page
 * document) from that file; without Elementor it waits for a later run.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

use SlimmingPlus\Directory\Setup\ElementorExport;

defined( 'ABSPATH' ) || exit;

final class PagesStep extends Step {

	/** Option: setup key => page id of the pages this step created or adopted. */
	const OPTION_PAGES = 'spd_setup_pages';

	/** Option: setup key => [ 'rev' => export revision, 'hash' => md5 of the built Elementor data ]. */
	const OPTION_BUILT = 'spd_setup_pages_built';

	/** Pages built before OPTION_BUILT existed count as unedited when saved this soon after creation. */
	const LEGACY_EDIT_WINDOW = 120;

	/** Shortcodes a page's content may hold (nothing else is accepted). */
	const SHORTCODES = [ 'spd_professional_join', 'spd_community_join' ];

	/** Page settings from an export that must not overwrite the page itself. */
	const LOCKED_SETTINGS = [ 'post_title', 'post_status', 'post_name', 'post_excerpt', 'post_featured_image', 'comment_status' ];

	/**
	 * @return string
	 */
	public function id() {
		return 'pages';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Directory pages', 'slimming-plus' );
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
	 * Page id stored for a setup key, when that page is still published.
	 *
	 * @param string $key Setup key.
	 *
	 * @return int
	 */
	public static function page_id( $key ) {
		$pages = get_option( self::OPTION_PAGES, [] );
		$id    = is_array( $pages ) && isset( $pages[ $key ] ) ? absint( $pages[ $key ] ) : 0;

		return ( $id && 'publish' === get_post_status( $id ) && 'page' === get_post_type( $id ) ) ? $id : 0;
	}

	/**
	 * Published page ids of the setup pages marked "public" in data/pages.php (open to
	 * logged-out visitors on the BuddyBoss Private Network).
	 *
	 * @return int[]
	 */
	public static function public_page_ids() {
		$file = SPD_PATH . 'data/pages.php';
		$data = is_readable( $file ) ? include $file : [];
		$ids  = [];
		foreach ( is_array( $data ) ? $data : [] as $raw ) {
			if ( is_array( $raw ) && ! empty( $raw['public'] ) && ! empty( $raw['key'] ) ) {
				$id = self::page_id( sanitize_key( (string) $raw['key'] ) );
				if ( $id ) {
					$ids[] = $id;
				}
			}
		}

		return $ids;
	}

	/**
	 * @param bool $write Create pages (true) or only report (false).
	 *
	 * @return array
	 */
	private function process( $write ) {
		$rows  = [];
		$pages = get_option( self::OPTION_PAGES, [] );
		$pages = is_array( $pages ) ? $pages : [];

		foreach ( $this->data( 'pages' ) as $raw ) {
			$def = $this->validate( $raw );
			if ( is_string( $def ) ) {
				$rows[] = $this->row( self::SKIP, __( 'Invalid page', 'slimming-plus' ), $def );
				continue;
			}
			/* translators: %s: page title */
			$label = sprintf( __( 'Page: %s', 'slimming-plus' ), $def['title'] );

			// Known page (created or adopted earlier).
			if ( isset( $pages[ $def['key'] ] ) ) {
				$page_id = absint( $pages[ $def['key'] ] );
				$status  = get_post_status( $page_id );
				if ( $status && 'trash' !== $status ) {
					if ( in_array( get_post_field( 'post_title', $page_id, 'raw' ), $def['was'], true ) ) {
						$rows[] = $this->retitle( $def, $label, $page_id, $write );
						continue;
					}
					$rows[] = '' !== $def['elementor'] && $def['revision'] > $this->built_revision( $def['key'] )
						? $this->elementor_rebuild( $def, $label, $page_id, $write )
						: $this->row( self::OK, $label, __( 'Exists; left as it is.', 'slimming-plus' ) );
				} else {
					$rows[] = $this->row( self::KEEP, $label, __( 'Deleted by an admin; not created again.', 'slimming-plus' ) );
				}
				continue;
			}

			// A page with this slug already exists: adopt it, never change it.
			$existing = get_page_by_path( $def['slug'], OBJECT, 'page' );
			if ( $existing instanceof \WP_Post && 'trash' !== $existing->post_status ) {
				if ( $write ) {
					$pages[ $def['key'] ] = (int) $existing->ID;
					update_option( self::OPTION_PAGES, $pages, false );
				}
				/* translators: %s: page slug */
				$rows[] = $this->row( self::OK, $label, sprintf( __( 'Uses the existing page /%s/ (not changed).', 'slimming-plus' ), $def['slug'] ) );
				continue;
			}

			if ( '' !== $def['elementor'] ) {
				$rows[] = $this->elementor_page( $def, $label, $write, $pages );
				continue;
			}

			if ( $write ) {
				$page_id = wp_insert_post(
					[
						'post_type'      => 'page',
						'post_status'    => 'publish',
						'post_title'     => $def['title'],
						'post_name'      => $def['slug'],
						'post_content'   => $def['content'],
						'comment_status' => 'closed',
						'ping_status'    => 'closed',
						'post_author'    => get_current_user_id(),
					],
					true
				);
				if ( is_wp_error( $page_id ) || ! $page_id ) {
					$rows[] = $this->row( self::ERROR, $label, __( 'The page could not be saved.', 'slimming-plus' ) );
					continue;
				}
				$pages[ $def['key'] ] = (int) $page_id;
				update_option( self::OPTION_PAGES, $pages, false );
			}
			$rows[] = $this->row( self::CREATE, $label, '/' . $def['slug'] . '/' );
		}

		return $rows;
	}

	/**
	 * Give (or plan) a page that still has an earlier setup title its new title. The slug stays.
	 *
	 * @param array  $def     Clean page entry.
	 * @param string $label   Row label.
	 * @param int    $page_id Page id.
	 * @param bool   $write   Save (true) or only report (false).
	 *
	 * @return array Result row.
	 */
	private function retitle( array $def, $label, $page_id, $write ) {
		if ( $write ) {
			$saved = wp_update_post( wp_slash( [ 'ID' => $page_id, 'post_title' => $def['title'] ] ), true );
			if ( is_wp_error( $saved ) || ! $saved ) {
				return $this->row( self::ERROR, $label, __( 'The page could not be saved.', 'slimming-plus' ) );
			}
		}

		return $this->row( self::UPDATE, $label, __( 'New page title.', 'slimming-plus' ) );
	}

	/**
	 * Create (or plan) a page built with Elementor from its export file.
	 *
	 * @param array  $def   Clean page entry.
	 * @param string $label Row label.
	 * @param bool   $write Create the page (true) or only report (false).
	 * @param array  $pages Known setup pages (updated when a page is created).
	 *
	 * @return array Result row.
	 */
	private function elementor_page( array $def, $label, $write, array &$pages ) {
		$built = $this->load_export( $def, $label );
		if ( isset( $built['status'] ) ) {
			return $built;
		}
		/* translators: 1: page slug, 2: file name */
		$detail = sprintf( __( '/%1$s/ (Elementor, from %2$s)', 'slimming-plus' ), $def['slug'], $def['elementor'] );
		if ( ! $write ) {
			return $this->row( self::CREATE, $label, $detail );
		}

		$document = \Elementor\Plugin::$instance->documents->create(
			'wp-page',
			[
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => $def['title'],
				'post_name'      => $def['slug'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_author'    => get_current_user_id(),
			]
		);
		if ( is_wp_error( $document ) || ! $document || ! $document->get_main_id() ) {
			return $this->row( self::ERROR, $label, __( 'The page could not be saved.', 'slimming-plus' ) );
		}
		$page_id = (int) $document->get_main_id();
		$saved   = $document->save( $built );
		if ( ! $saved ) {
			// Never leave a half-built page behind (e.g. the user may not edit Elementor pages).
			wp_delete_post( $page_id, true );

			return $this->row( self::ERROR, $label, __( 'The page could not be saved.', 'slimming-plus' ) );
		}
		$pages[ $def['key'] ] = $page_id;
		update_option( self::OPTION_PAGES, $pages, false );
		$this->remember_build( $def, $page_id );

		return $this->row( self::CREATE, $label, $detail );
	}

	/**
	 * Rebuild (or plan) a known Elementor page from a newer export revision, only while nobody
	 * has edited it since setup built it. An edited page is kept and reported.
	 *
	 * @param array  $def     Clean page entry.
	 * @param string $label   Row label.
	 * @param int    $page_id Page id.
	 * @param bool   $write   Rebuild (true) or only report (false).
	 *
	 * @return array Result row.
	 */
	private function elementor_rebuild( array $def, $label, $page_id, $write ) {
		if ( ! $this->unedited( $def['key'], $page_id ) ) {
			/* translators: %d: export revision number */
			return $this->row( self::KEEP, $label, sprintf( __( 'Edited by an admin; new design (revision %d) not applied.', 'slimming-plus' ), $def['revision'] ) );
		}
		$built = $this->load_export( $def, $label );
		if ( isset( $built['status'] ) ) {
			return $built;
		}
		/* translators: 1: file name, 2: export revision number */
		$detail = sprintf( __( 'Rebuilt from %1$s (revision %2$d).', 'slimming-plus' ), $def['elementor'], $def['revision'] );
		if ( ! $write ) {
			return $this->row( self::UPDATE, $label, $detail );
		}

		$document = \Elementor\Plugin::$instance->documents->get( $page_id, false );
		if ( ! $document || ! $document->save( $built ) ) {
			return $this->row( self::ERROR, $label, __( 'The page could not be saved.', 'slimming-plus' ) );
		}
		$this->remember_build( $def, $page_id );

		return $this->row( self::UPDATE, $label, $detail );
	}

	/**
	 * Elements + page settings of a page's export, or an error/skip row.
	 *
	 * @param array  $def   Clean page entry.
	 * @param string $label Row label.
	 *
	 * @return array [ 'elements' => …, 'settings' => … ] or a result row (has "status").
	 */
	private function load_export( array $def, $label ) {
		if ( ! ElementorExport::available() ) {
			return $this->row( self::SKIP, $label, __( 'Elementor is not active; this page is created on a later run.', 'slimming-plus' ) );
		}
		$export = ElementorExport::read( $def['elementor'], [ 'page' ] );
		if ( is_string( $export ) ) {
			return $this->row( self::ERROR, $label, $export );
		}
		$missing  = [];
		$elements = ElementorExport::resolve( $export['content'], $missing );
		if ( $missing ) {
			/* translators: %s: comma-separated list of taxonomy:slug or asset:file */
			return $this->row( self::SKIP, $label, sprintf( __( 'Unknown terms or missing images: %s (run the terms step or fix the export).', 'slimming-plus' ), implode( ', ', array_unique( $missing ) ) ) );
		}

		return [
			'elements' => $elements,
			'settings' => array_diff_key( $export['page_settings'], array_flip( self::LOCKED_SETTINGS ) ),
		];
	}

	/**
	 * Export revision a setup page was last built from (1 for pages built before revisions).
	 *
	 * @param string $key Setup key.
	 *
	 * @return int
	 */
	private function built_revision( $key ) {
		$built = get_option( self::OPTION_BUILT, [] );

		return is_array( $built ) && isset( $built[ $key ]['rev'] ) ? max( 1, absint( $built[ $key ]['rev'] ) ) : 1;
	}

	/**
	 * Has nobody changed the page since setup built it?
	 * Known build: its Elementor data is still the one setup saved. Older build (no record):
	 * the page was never saved again after it was created.
	 *
	 * @param string $key     Setup key.
	 * @param int    $page_id Page id.
	 *
	 * @return bool
	 */
	private function unedited( $key, $page_id ) {
		$built = get_option( self::OPTION_BUILT, [] );
		if ( is_array( $built ) && isset( $built[ $key ]['hash'] ) && is_string( $built[ $key ]['hash'] ) ) {
			return hash_equals( $built[ $key ]['hash'], self::data_hash( $page_id ) );
		}

		$post = get_post( $page_id );
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		$created  = strtotime( $post->post_date_gmt . ' UTC' );
		$modified = strtotime( $post->post_modified_gmt . ' UTC' );

		return $created && $modified && $modified - $created <= self::LEGACY_EDIT_WINDOW;
	}

	/**
	 * Store the revision and data hash of a page setup just built.
	 *
	 * @param array $def     Clean page entry.
	 * @param int   $page_id Page id.
	 *
	 * @return void
	 */
	private function remember_build( array $def, $page_id ) {
		$built = get_option( self::OPTION_BUILT, [] );
		$built = is_array( $built ) ? $built : [];

		$built[ $def['key'] ] = [
			'rev'  => $def['revision'],
			'hash' => self::data_hash( $page_id ),
		];
		update_option( self::OPTION_BUILT, $built, false );
	}

	/**
	 * @param int $page_id Page id.
	 *
	 * @return string md5 of the page's stored Elementor data.
	 */
	private static function data_hash( $page_id ) {
		return md5( (string) get_post_meta( $page_id, '_elementor_data', true ) );
	}

	/**
	 * @param mixed $raw Raw entry.
	 *
	 * @return array|string Clean entry or an error message.
	 */
	private function validate( $raw ) {
		if ( ! is_array( $raw ) || empty( $raw['key'] ) || empty( $raw['slug'] ) || empty( $raw['title'] ) || ! isset( $raw['content'] ) ) {
			return __( 'Entry needs key, slug, title and content.', 'slimming-plus' );
		}
		$key  = sanitize_key( (string) $raw['key'] );
		$slug = sanitize_title( (string) $raw['slug'] );
		if ( '' === $key || '' === $slug ) {
			return __( 'Invalid key or slug.', 'slimming-plus' );
		}

		// Built with Elementor from an export file: no post content of its own.
		$elementor = isset( $raw['elementor'] ) ? (string) $raw['elementor'] : '';
		if ( '' !== $elementor ) {
			if ( ! preg_match( '/^[a-z0-9-]+\.json$/', $elementor ) || '' !== (string) $raw['content'] ) {
				return __( 'An Elementor page needs a valid export file name and empty content.', 'slimming-plus' );
			}

			return [
				'key'       => $key,
				'slug'      => $slug,
				'title'     => sanitize_text_field( (string) $raw['title'] ),
				'content'   => '',
				'elementor' => $elementor,
				'was'       => [],
				'revision'  => isset( $raw['revision'] ) ? max( 1, absint( $raw['revision'] ) ) : 1,
			];
		}

		// Content: block comments and allowed shortcodes only.
		$content = (string) $raw['content'];
		$check   = preg_replace( '/<!--\s*\/?wp:shortcode\s*-->/', '', $content );
		$pattern = '/\[(' . implode( '|', array_map( 'preg_quote', self::SHORTCODES ) ) . ')\]/';
		$check   = trim( preg_replace( $pattern, '', $check ) );
		if ( '' !== $check ) {
			return __( 'Page content may only hold the directory shortcodes.', 'slimming-plus' );
		}

		return [
			'key'       => $key,
			'slug'      => $slug,
			'title'     => sanitize_text_field( (string) $raw['title'] ),
			'content'   => $content,
			'elementor' => '',
			'was'       => isset( $raw['was'] ) && is_array( $raw['was'] ) ? array_map( 'sanitize_text_field', array_filter( $raw['was'], 'is_string' ) ) : [],
			'revision'  => 1,
		];
	}
}
