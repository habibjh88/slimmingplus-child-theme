<?php
/**
 * Setup step: Privacy Policy and Terms and Conditions (data/legal-pages.php).
 *
 * Fills the empty pages BuddyBoss made for them, or creates a page when there is none. A page that
 * already has other text, or that an admin edited after setup filled it, is never changed; a page
 * an admin deleted is not created again. Also points the BuddyBoss and WordPress privacy/terms
 * settings at the pages, only while they point at nothing published.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class LegalPagesStep extends Step {

	/** Option: setup key => [ 'id' => page id, 'rev' => revision, 'hash' => md5 of the saved content ('' = admin's own text) ]. */
	const OPTION = 'spd_setup_legal_pages';

	/**
	 * @return string
	 */
	public function id() {
		return 'legal-pages';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Privacy Policy and Terms', 'slimming-plus' );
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
	 * Published legal pages known to setup (open to logged-out visitors).
	 *
	 * @return int[]
	 */
	public static function page_ids() {
		$ids = [];
		foreach ( self::records() as $record ) {
			$id = isset( $record['id'] ) ? absint( $record['id'] ) : 0;
			if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * @return array<string, array>
	 */
	private static function records() {
		$records = get_option( self::OPTION, [] );

		return is_array( $records ) ? array_filter( $records, 'is_array' ) : [];
	}

	/**
	 * @param bool $write Apply changes (true) or only report (false).
	 *
	 * @return array
	 */
	private function process( $write ) {
		$rows   = [];
		$data   = $this->data( 'legal-pages' );
		$values = isset( $data['values'] ) && is_array( $data['values'] ) ? $data['values'] : [];

		foreach ( isset( $data['pages'] ) && is_array( $data['pages'] ) ? $data['pages'] : [] as $raw ) {
			$def = $this->validate( $raw );
			if ( ! $def ) {
				$rows[] = $this->row( self::SKIP, __( 'Legal page', 'slimming-plus' ), __( 'Invalid data entry.', 'slimming-plus' ) );
				continue;
			}
			$missing = [];
			$content = $this->content( $def['file'], $values, $missing );
			if ( '' === $content ) {
				$rows[] = $this->row( self::ERROR, $def['title'], __( 'The text file is missing or holds HTML that is not allowed.', 'slimming-plus' ) );
				continue;
			}

			$row    = $this->page( $def, $content, $write );
			$rows[] = $row;
			if ( $missing && in_array( $row['status'], [ self::CREATE, self::UPDATE, self::OK ], true ) ) {
				/* translators: %s: comma-separated list of details */
				$rows[] = $this->row( self::SKIP, $def['title'], sprintf( __( 'Left out until the client sends them: %s.', 'slimming-plus' ), str_replace( '_', ' ', implode( ', ', $missing ) ) ) );
			}
			$rows = array_merge( $rows, $this->settings( $def, $write ) );
		}

		return $rows;
	}

	/**
	 * Fill, create, update or keep one page.
	 *
	 * @param array  $def     Clean page entry.
	 * @param string $content Page text.
	 * @param bool   $write   Apply (true) or only report (false).
	 *
	 * @return array Result row.
	 */
	private function page( array $def, $content, $write ) {
		$records = self::records();
		$record  = isset( $records[ $def['key'] ] ) ? $records[ $def['key'] ] : null;
		$label   = $def['title'];

		if ( $record ) {
			$post = get_post( absint( $record['id'] ) );
			if ( ! $post instanceof \WP_Post || 'trash' === $post->post_status ) {
				return $this->row( self::KEEP, $label, __( 'Deleted by an admin; not created again.', 'slimming-plus' ) );
			}
			if ( $def['revision'] <= absint( $record['rev'] ) ) {
				return $this->row( self::OK, $label, __( 'Exists; left as it is.', 'slimming-plus' ) );
			}
			if ( '' === (string) $record['hash'] || ! hash_equals( (string) $record['hash'], md5( $post->post_content ) ) || $this->uses_elementor( $post->ID ) ) {
				/* translators: %d: text revision number */
				return $this->row( self::KEEP, $label, sprintf( __( 'Edited by an admin; new text (revision %d) not applied.', 'slimming-plus' ), $def['revision'] ) );
			}

			return $this->save( $def, $content, $post, $write );
		}

		$post = $this->find( $def );
		if ( $post && ( '' !== trim( $post->post_content ) || $this->uses_elementor( $post->ID ) ) ) {
			if ( $write ) {
				$this->remember( $def, $post->ID, '' );
			}

			return $this->row( self::KEEP, $label, __( 'The page already has its own text; not changed.', 'slimming-plus' ) );
		}

		return $this->save( $def, $content, $post, $write );
	}

	/**
	 * Save the text in an existing page, or in a new one.
	 *
	 * @param array         $def     Clean page entry.
	 * @param string        $content Page text.
	 * @param \WP_Post|null $post    Page to fill, null to create one.
	 * @param bool          $write   Apply (true) or only report (false).
	 *
	 * @return array Result row.
	 */
	private function save( array $def, $content, $post, $write ) {
		$status = $post ? self::UPDATE : self::CREATE;
		/* translators: 1: page slug, 2: text revision number */
		$detail = sprintf( __( '/%1$s/ (client text, revision %2$d)', 'slimming-plus' ), $post ? $post->post_name : $def['slug'], $def['revision'] );
		if ( ! $write ) {
			return $this->row( $status, $def['title'], $detail );
		}

		$args = [
			'post_type'    => 'page',
			'post_content' => $content,
		];
		if ( $post ) {
			$args['ID'] = $post->ID;
			if ( in_array( $post->post_title, $def['replaces'], true ) ) {
				$args['post_title'] = $def['title'];
			}
			$page_id = wp_update_post( wp_slash( $args ), true );
		} else {
			$args   += [
				'post_status'    => 'publish',
				'post_title'     => $def['title'],
				'post_name'      => $def['slug'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_author'    => get_current_user_id(),
			];
			$page_id = wp_insert_post( wp_slash( $args ), true );
		}
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return $this->row( self::ERROR, $def['title'], __( 'The page could not be saved.', 'slimming-plus' ) );
		}
		$this->remember( $def, (int) $page_id, md5( (string) get_post_field( 'post_content', $page_id, 'raw' ) ) );

		return $this->row( $status, $def['title'], $detail );
	}

	/**
	 * The page BuddyBoss uses for this text, else the page with this slug.
	 *
	 * @param array $def Clean page entry.
	 *
	 * @return \WP_Post|null
	 */
	private function find( array $def ) {
		$bp_pages = get_option( 'bp-pages', [] );
		$mapped   = is_array( $bp_pages ) && ! empty( $bp_pages[ $def['component'] ] ) ? get_post( absint( $bp_pages[ $def['component'] ] ) ) : null;
		foreach ( [ $mapped, get_page_by_path( $def['slug'], OBJECT, 'page' ) ] as $post ) {
			if ( $post instanceof \WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status ) {
				return $post;
			}
		}

		return null;
	}

	/**
	 * Point the BuddyBoss (and for privacy the WordPress) page setting at the page, only while it
	 * points at nothing published.
	 *
	 * @param array $def   Clean page entry.
	 * @param bool  $write Apply (true) or only report (false).
	 *
	 * @return array Result rows (none when nothing changes).
	 */
	private function settings( array $def, $write ) {
		$records = self::records();
		$post    = isset( $records[ $def['key'] ]['id'] ) ? get_post( absint( $records[ $def['key'] ]['id'] ) ) : $this->find( $def );
		if ( $post ? 'publish' !== $post->post_status : $write ) {
			return [];
		}

		$rows     = [];
		$bp_pages = get_option( 'bp-pages', [] );
		$bp_pages = is_array( $bp_pages ) ? $bp_pages : [];
		$current  = isset( $bp_pages[ $def['component'] ] ) ? absint( $bp_pages[ $def['component'] ] ) : 0;
		if ( function_exists( 'buddypress' ) && ( ! $current || 'publish' !== get_post_status( $current ) ) ) {
			if ( $write ) {
				$bp_pages[ $def['component'] ] = $post->ID;
				update_option( 'bp-pages', $bp_pages );
			}
			/* translators: %s: page title */
			$rows[] = $this->row( self::UPDATE, sprintf( __( 'BuddyBoss page setting: %s', 'slimming-plus' ), $def['title'] ), '/' . $def['slug'] . '/' );
		}

		$current = absint( get_option( 'wp_page_for_privacy_policy', 0 ) );
		if ( 'privacy' === $def['component'] && ( ! $current || 'publish' !== get_post_status( $current ) ) ) {
			if ( $write ) {
				update_option( 'wp_page_for_privacy_policy', $post->ID );
			}
			$rows[] = $this->row( self::UPDATE, __( 'WordPress privacy page setting', 'slimming-plus' ), '/' . $def['slug'] . '/' );
		}

		return $rows;
	}

	/**
	 * Page text with the client's details filled in; lines with an empty detail are left out.
	 *
	 * @param string   $file    File name in data/legal/.
	 * @param array    $values  Token => value.
	 * @param string[] $missing Filled with the tokens that have no value.
	 *
	 * @return string '' when the file can't be used.
	 */
	private function content( $file, array $values, array &$missing ) {
		$path = SPD_PATH . 'data/legal/' . $file;
		$text = is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( '' === $text || preg_match( '/<(script|style|iframe|form|object|embed)\b|\son[a-z]+\s*=|javascript:/i', $text ) ) {
			return '';
		}

		$lines = [];
		foreach ( explode( "\n", trim( $text ) ) as $line ) {
			$keep = true;
			$line = preg_replace_callback(
				'/\{\{([a-z_]+)\}\}/',
				static function ( $m ) use ( $values, &$missing, &$keep ) {
					$value = isset( $values[ $m[1] ] ) ? trim( (string) $values[ $m[1] ] ) : '';
					if ( '' === $value ) {
						$keep      = false;
						$missing[] = $m[1];
					}

					return esc_html( $value );
				},
				$line
			);
			if ( $keep ) {
				$lines[] = $line;
			}
		}
		$missing = array_values( array_unique( $missing ) );

		return implode( "\n", $lines );
	}

	/**
	 * @param int $page_id Page id.
	 *
	 * @return bool
	 */
	private function uses_elementor( $page_id ) {
		return 'builder' === get_post_meta( $page_id, '_elementor_edit_mode', true );
	}

	/**
	 * @param array  $def     Clean page entry.
	 * @param int    $page_id Page id.
	 * @param string $hash    md5 of the saved content, '' for a page with an admin's own text.
	 *
	 * @return void
	 */
	private function remember( array $def, $page_id, $hash ) {
		$records                = self::records();
		$records[ $def['key'] ] = [
			'id'   => (int) $page_id,
			'rev'  => $def['revision'],
			'hash' => $hash,
		];
		update_option( self::OPTION, $records );
	}

	/**
	 * @param mixed $raw Data entry.
	 *
	 * @return array|null
	 */
	private function validate( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		foreach ( [ 'key', 'component', 'slug', 'title', 'file' ] as $field ) {
			if ( empty( $raw[ $field ] ) || ! is_string( $raw[ $field ] ) ) {
				return null;
			}
		}
		if ( sanitize_key( $raw['key'] ) !== $raw['key'] || ! in_array( $raw['component'], [ 'privacy', 'terms' ], true )
			|| sanitize_title( $raw['slug'] ) !== $raw['slug'] || ! preg_match( '/^[a-z0-9-]+\.html$/', $raw['file'] ) ) {
			return null;
		}

		return [
			'key'       => $raw['key'],
			'component' => $raw['component'],
			'slug'      => $raw['slug'],
			'title'     => sanitize_text_field( $raw['title'] ),
			'replaces'  => isset( $raw['replaces'] ) && is_array( $raw['replaces'] ) ? array_map( 'strval', $raw['replaces'] ) : [],
			'file'      => $raw['file'],
			'revision'  => isset( $raw['revision'] ) ? max( 1, absint( $raw['revision'] ) ) : 1,
		];
	}
}
