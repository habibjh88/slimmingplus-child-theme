<?php
/**
 * Setup step: directory pages (data/pages.php).
 *
 * A page is matched by its setup key (option spd_setup_pages) or by its slug. An existing
 * page is never changed. A page an admin deleted or trashed is not created again.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class PagesStep extends Step {

	/** Option: setup key => page id of the pages this step created or adopted. */
	const OPTION_PAGES = 'spd_setup_pages';

	/** Shortcodes a page's content may hold (nothing else is accepted). */
	const SHORTCODES = [ 'spd_professional_join' ];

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
				$status = get_post_status( absint( $pages[ $def['key'] ] ) );
				if ( $status && 'trash' !== $status ) {
					$rows[] = $this->row( self::OK, $label, __( 'Exists; left as it is.', 'slimming-plus' ) );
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

		// Content: block comments and allowed shortcodes only.
		$content = (string) $raw['content'];
		$check   = preg_replace( '/<!--\s*\/?wp:shortcode\s*-->/', '', $content );
		$pattern = '/\[(' . implode( '|', array_map( 'preg_quote', self::SHORTCODES ) ) . ')\]/';
		$check   = trim( preg_replace( $pattern, '', $check ) );
		if ( '' !== $check ) {
			return __( 'Page content may only hold the directory shortcodes.', 'slimming-plus' );
		}

		return [
			'key'     => $key,
			'slug'    => $slug,
			'title'   => sanitize_text_field( (string) $raw['title'] ),
			'content' => $content,
		];
	}
}
