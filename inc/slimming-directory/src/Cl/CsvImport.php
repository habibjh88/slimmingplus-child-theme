<?php
/**
 * Bulk CSV import of free professional listings (R2), on top of CL's own importer.
 *
 * CL (Listings → Import / Export → Listings CSV) already uploads, maps and inserts rows,
 * admin only (manage_options + nonce). For our professional form it misses three things:
 *  - custom fields are offered for mapping only once a listing already uses the form;
 *  - imported listings get no `_rtcl_form_id`, so the form's custom fields never show;
 *  - checkbox and repeater cells are stored as one raw string.
 * It also filters the title, content and contact cells CL stores unfiltered, and skips CL's per-row "listing received / published" e-mails to the admin.
 * This class fixes those, and only while CL's listing-import AJAX request runs. Everything
 * else (export, the listing form, the admin editor) is untouched.
 *
 * Cell formats (also explained on Tools → Slimming Plus setup):
 *  - checkbox: values or labels separated by "," ";" or "|"   e.g. "Local, Online / Remote UK"
 *  - repeater: rows separated by ";" or a line break, columns by "|", in the sub-field order
 *              e.g. "BSc Nutrition | University of Leeds | 2019; Diploma | ION | 2021"
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class CsvImport {

	/** CL AJAX action: upload + mapping table. */
	const ACTION_UPLOAD = 'rtcl_import_listings';

	/** CL AJAX action: insert the mapped rows. */
	const ACTION_PROCESS = 'rtcl_import_process_listing_data';

	/** Custom field elements a CSV cell can fill. */
	const ELEMENTS = [ 'text', 'textarea', 'number', 'url', 'select', 'radio', 'checkbox', 'repeater' ];

	/** Repeater sub-field elements a CSV cell can fill (no files). */
	const SUB_ELEMENTS = [ 'text', 'textarea', 'number', 'url', 'select', 'radio' ];

	/** Template files, relative to inc/slimming-directory/. */
	const TEMPLATE = 'data/import/professionals-template.csv';
	const EXAMPLE  = 'data/import/professionals-example.csv';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Turn the CSV import helper off.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_csv_import', true ) ) {
			return;
		}

		add_filter( 'rtcl_listings_export_import_custom_fields', [ __CLASS__, 'import_fields' ], 20 );
		add_action( 'save_post_rtcl_listing', [ __CLASS__, 'normalise' ], 20, 1 );
		add_filter( 'rtcl_mail_callback', [ __CLASS__, 'mute_listing_emails' ], 20, 2 );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'filter_post_data' ], 20, 1 );
	}

	/**
	 * CL's importer saves title, content and excerpt from the CSV as they are, and the listing
	 * page prints the content unfiltered: a "<script>" in a CSV would run for every visitor.
	 * Filter them like a post written by a user without unfiltered_html.
	 *
	 * @param mixed $data Slashed post data.
	 *
	 * @return mixed
	 */
	public static function filter_post_data( $data ) {
		if ( ! is_array( $data ) || 'rtcl_listing' !== ( $data['post_type'] ?? '' ) || ! self::in_import( [ self::ACTION_PROCESS ] ) ) {
			return $data;
		}

		if ( isset( $data['post_title'] ) ) {
			$data['post_title'] = wp_slash( sanitize_text_field( wp_unslash( (string) $data['post_title'] ) ) );
		}
		foreach ( [ 'post_content', 'post_excerpt' ] as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$data[ $key ] = wp_filter_post_kses( (string) $data[ $key ] );
			}
		}

		return $data;
	}

	/**
	 * Skip CL's "listing received / submitted / published" e-mails while rows are imported:
	 * they go to the listing owner (the admin) and would send two e-mails per row.
	 *
	 * @param mixed  $callback Mail callback (wp_mail).
	 * @param object $email    CL e-mail object.
	 *
	 * @return mixed
	 */
	public static function mute_listing_emails( $callback, $email = null ) {
		if ( ! is_object( $email ) || empty( $email->id ) || ! self::in_import( [ self::ACTION_PROCESS ] ) ) {
			return $callback;
		}

		/**
		 * CL e-mail ids not sent during a CSV listing import.
		 *
		 * @param string[] $ids E-mail ids.
		 */
		$muted = (array) apply_filters( 'spd_csv_import_muted_emails', [ 'listing_submitted', 'listing_submitted_admin', 'listing_published' ] );

		return in_array( (string) $email->id, $muted, true ) ? '__return_true' : $callback;
	}

	/**
	 * "Bulk import professionals" box on Tools → Slimming Plus setup (the page checks manage_options).
	 *
	 * @return void
	 */
	public static function render_help() {
		$import_url = admin_url( 'admin.php?page=rtcl-import-export' );

		echo '<h2>' . esc_html__( 'Bulk import professionals (CSV)', 'slimming-plus' ) . '</h2>';
		echo '<p>' . esc_html__( 'Pre-fill free listings that professionals can claim later. Fill in the template, then upload it under Classified Listing → Import / Export → Listings CSV. The columns map by themselves.', 'slimming-plus' ) . '</p>';
		echo '<ul style="list-style:disc;padding-left:20px">';
		$tips = [
			__( 'One row per professional, at most 100 rows per file. Save as CSV (UTF-8, comma separated).', 'slimming-plus' ),
			__( 'Leave the author columns out: imported listings belong to the admin, so the professional can claim them.', 'slimming-plus' ),
			__( 'Status: publish (live now) or pending (review first).', 'slimming-plus' ),
			__( 'Categories and Locations: parent > child, e.g. "Nutrition & Diet > Dietitian", "England > Greater Manchester > Manchester". A name that does not exist yet is created, so check the spelling.', 'slimming-plus' ),
			__( 'A location name is matched anywhere in the list, so never use the same name on two levels: write "Cardiff > Cardiff City", not "Cardiff > Cardiff".', 'slimming-plus' ),
			__( 'Coverage: Local, County / Region, Nationwide UK, Online / Remote UK, separated by commas.', 'slimming-plus' ),
			__( 'Qualifications, memberships and registrations: columns separated by "|", entries by ";", e.g. "BSc Nutrition | University of Leeds | 2019; Diploma | ION | 2021".', 'slimming-plus' ),
			__( 'Map Latitude / Map Longitude: needed for radius ("near me") search. Without them the listing still shows in category and location searches.', 'slimming-plus' ),
			__( 'Social Profiles: network|link, separated by commas, e.g. "facebook|https://facebook.com/janesmith".', 'slimming-plus' ),
		];
		foreach ( $tips as $tip ) {
			echo '<li>' . esc_html( $tip ) . '</li>';
		}
		echo '</ul>';
		printf(
			'<p><a class="button" href="%1$s" download>%2$s</a> <a class="button" href="%3$s" download>%4$s</a> <a class="button button-primary" href="%5$s">%6$s</a></p>',
			esc_url( SPD_URL . self::TEMPLATE ),
			esc_html__( 'Download empty template', 'slimming-plus' ),
			esc_url( SPD_URL . self::EXAMPLE ),
			esc_html__( 'Download example (3 rows)', 'slimming-plus' ),
			esc_url( $import_url ),
			esc_html__( 'Open CSV import', 'slimming-plus' )
		);
	}

	/**
	 * Offer the default form's custom fields in the mapping table, labelled like the form,
	 * so CSV headers such as "Coverage" match by themselves.
	 *
	 * @param mixed $fields [ meta key => label ].
	 *
	 * @return mixed
	 */
	public static function import_fields( $fields ) {
		if ( ! is_array( $fields ) || ! self::in_import( [ self::ACTION_UPLOAD, self::ACTION_PROCESS ] ) ) {
			return $fields;
		}

		foreach ( self::custom_fields() as $name => $field ) {
			$label           = isset( $field['label'] ) && '' !== trim( (string) $field['label'] ) ? (string) $field['label'] : $name;
			$fields[ $name ] = sanitize_text_field( $label );
		}

		return $fields;
	}

	/**
	 * After CL inserted a row: link the default form and store the form's custom fields
	 * the way the listing form does. Runs twice per row (insert, then meta update); a value
	 * already in its final shape is left alone, so the second pass changes nothing.
	 *
	 * @param int $post_id Listing id.
	 *
	 * @return void
	 */
	public static function normalise( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || wp_is_post_revision( $post_id ) || ! self::in_import( [ self::ACTION_PROCESS ] ) ) {
			return;
		}

		$form = self::form();
		if ( ! $form ) {
			return;
		}

		$form_id = absint( $form->id );
		if ( $form_id && ! get_post_meta( $post_id, '_rtcl_form_id', true ) ) {
			update_post_meta( $post_id, '_rtcl_form_id', $form_id );
		}

		self::sanitize_core_meta( $post_id );

		foreach ( self::custom_fields() as $name => $field ) {
			$values = get_post_meta( $post_id, $name, false );
			// Only a single raw string, as CL's importer writes it, is converted.
			if ( 1 !== count( $values ) || ! is_string( $values[0] ) ) {
				continue;
			}
			self::store( $post_id, $name, $field, $values[0] );
		}
	}

	/**
	 * CL's importer stores contact and address cells unfiltered: clean them.
	 *
	 * @param int $post_id Listing id.
	 *
	 * @return void
	 */
	private static function sanitize_core_meta( $post_id ) {
		$rules = [
			'address'   => 'sanitize_textarea_field',
			'zipcode'   => 'sanitize_text_field',
			'phone'     => 'sanitize_text_field',
			'email'     => 'sanitize_email',
			'website'   => 'esc_url_raw',
			'latitude'  => [ __CLASS__, 'coordinate' ],
			'longitude' => [ __CLASS__, 'coordinate' ],
		];
		foreach ( $rules as $key => $callback ) {
			$raw = get_post_meta( $post_id, $key, true );
			if ( ! is_string( $raw ) || '' === $raw ) {
				continue;
			}
			$clean = (string) call_user_func( $callback, $raw );
			if ( $clean === $raw ) {
				continue;
			}
			if ( '' === $clean ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, wp_slash( $clean ) );
			}
		}
	}

	/**
	 * @param string $raw Latitude or longitude.
	 *
	 * @return string Number, or '' when not a valid coordinate.
	 */
	private static function coordinate( $raw ) {
		$raw = trim( (string) $raw );

		return is_numeric( $raw ) && abs( (float) $raw ) <= 180 ? $raw : '';
	}

	/**
	 * @param int    $post_id Listing id.
	 * @param string $name    Meta key.
	 * @param array  $field   Form builder field.
	 * @param string $raw     Raw cell.
	 *
	 * @return void
	 */
	private static function store( $post_id, $name, array $field, $raw ) {
		$element = (string) $field['element'];

		if ( 'checkbox' === $element ) {
			$chosen = [];
			foreach ( self::split( $raw, '/[,;|\r\n]+/' ) as $part ) {
				$value = self::option_value( $field, $part );
				if ( null !== $value ) {
					$chosen[] = $value;
				}
			}
			$chosen = array_values( array_unique( self::sanitize( $chosen, $field ) ) );

			delete_post_meta( $post_id, $name );
			foreach ( $chosen as $value ) {
				add_post_meta( $post_id, $name, wp_slash( (string) $value ) );
			}

			return;
		}

		if ( 'repeater' === $element ) {
			$rows  = self::sanitize( self::repeater_rows( $field, $raw ), $field );
			$rows  = is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : [];
			$limit = (int) apply_filters( 'spd_csv_import_repeater_rows', 20 );
			$rows  = array_slice( $rows, 0, max( 1, $limit ) );
			if ( $rows ) {
				update_post_meta( $post_id, $name, wp_slash( $rows ) );
			} else {
				delete_post_meta( $post_id, $name );
			}

			return;
		}

		if ( in_array( $element, [ 'select', 'radio' ], true ) ) {
			$raw = self::option_value( $field, $raw );
			if ( null === $raw ) {
				delete_post_meta( $post_id, $name );

				return;
			}
		}

		$value = self::sanitize( $raw, $field );
		if ( is_scalar( $value ) && '' !== (string) $value ) {
			update_post_meta( $post_id, $name, wp_slash( (string) $value ) );
		} else {
			delete_post_meta( $post_id, $name );
		}
	}

	/**
	 * "a | b | c; d | e" → [ [ sub1 => a, sub2 => b, sub3 => c ], [ sub1 => d, sub2 => e ] ].
	 * A cell may also name its sub-field: "sp_qualification_year: 2019".
	 *
	 * @param array  $field Repeater field.
	 * @param string $raw   Raw cell.
	 *
	 * @return array
	 */
	private static function repeater_rows( array $field, $raw ) {
		$subs = [];
		foreach ( isset( $field['fields'] ) && is_array( $field['fields'] ) ? $field['fields'] : [] as $sub ) {
			if ( is_array( $sub ) && ! empty( $sub['name'] ) && in_array( $sub['element'] ?? '', self::SUB_ELEMENTS, true ) ) {
				$subs[] = (string) $sub['name'];
			}
		}
		if ( ! $subs ) {
			return [];
		}

		$rows = [];
		foreach ( self::split( $raw, '/[;\r\n]+/' ) as $line ) {
			$item  = [];
			$cells = array_map( 'trim', explode( '|', $line ) );
			foreach ( $cells as $i => $cell ) {
				$key = $subs[ $i ] ?? null;
				if ( preg_match( '/^([a-z0-9_\-]+)\s*:\s*(.*)$/i', $cell, $m ) && in_array( $m[1], $subs, true ) ) {
					$key  = $m[1];
					$cell = $m[2];
				}
				if ( null !== $key && '' !== $cell ) {
					$item[ $key ] = $cell;
				}
			}
			if ( $item ) {
				$rows[] = $item;
			}
		}

		return $rows;
	}

	/**
	 * Match a cell against a field's options by value or label (case-insensitive).
	 *
	 * @param array  $field Field with options.
	 * @param string $text  Cell text.
	 *
	 * @return string|null Option value, null when none matches.
	 */
	private static function option_value( array $field, $text ) {
		$text = strtolower( trim( (string) $text ) );
		if ( '' === $text ) {
			return null;
		}
		foreach ( isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : [] as $option ) {
			$value = isset( $option['value'] ) ? (string) $option['value'] : '';
			$label = isset( $option['label'] ) ? (string) $option['label'] : '';
			if ( '' !== $value && ( strtolower( $value ) === $text || strtolower( trim( $label ) ) === $text ) ) {
				return $value;
			}
		}

		return null;
	}

	/**
	 * CL's own sanitizer for the field, WordPress' as a fallback.
	 *
	 * @param mixed $value Value.
	 * @param array $field Field.
	 *
	 * @return mixed
	 */
	private static function sanitize( $value, array $field ) {
		$helper = '\Rtcl\Services\FormBuilder\FBHelper';
		if ( class_exists( $helper ) && method_exists( $helper, 'sanitizeFieldValue' ) ) {
			return $helper::sanitizeFieldValue( $value, $field );
		}

		if ( is_array( $value ) ) {
			array_walk_recursive(
				$value,
				static function ( &$item ) {
					$item = sanitize_textarea_field( (string) $item );
				}
			);

			return $value;
		}

		return 'textarea' === ( $field['element'] ?? '' ) ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
	}

	/**
	 * @param string $raw     Text.
	 * @param string $pattern Separator regex.
	 *
	 * @return string[] Trimmed, non-empty parts.
	 */
	private static function split( $raw, $pattern ) {
		$parts = preg_split( $pattern, (string) $raw );

		return array_values( array_filter( array_map( 'trim', is_array( $parts ) ? $parts : [] ), 'strlen' ) );
	}

	/**
	 * Is this CL's own listing-import AJAX request, by an admin with a valid CL nonce?
	 * CL checks the same before it imports; checked again so nothing here runs elsewhere.
	 *
	 * @param string[] $actions Allowed AJAX actions.
	 *
	 * @return bool
	 */
	private static function in_import( array $actions ) {
		static $cache = [];

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is verified right below.
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		if ( ! wp_doing_ajax() || ! in_array( $action, $actions, true ) ) {
			return false;
		}
		if ( isset( $cache[ $action ] ) ) {
			return $cache[ $action ];
		}

		$ok = false;
		if ( current_user_can( 'manage_options' ) && function_exists( 'rtcl' ) ) {
			$nonce_id   = isset( rtcl()->nonceId ) ? (string) rtcl()->nonceId : '';
			$nonce_text = isset( rtcl()->nonceText ) ? (string) rtcl()->nonceText : '';
			$nonce      = $nonce_id && isset( $_POST[ $nonce_id ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_id ] ) ) : '';
			$ok         = $nonce && $nonce_text && wp_verify_nonce( $nonce, $nonce_text );
		}
		// phpcs:enable

		$cache[ $action ] = (bool) $ok;

		return $cache[ $action ];
	}

	/**
	 * CL's default listing form (the professional form after setup).
	 *
	 * @return object|null
	 */
	private static function form() {
		$helper = '\Rtcl\Services\FormBuilder\FBHelper';
		if ( ! class_exists( $helper ) || ! method_exists( $helper, 'getDefaultForm' ) ) {
			return null;
		}
		if ( method_exists( $helper, 'isEnabled' ) && ! $helper::isEnabled() ) {
			return null;
		}
		$form = $helper::getDefaultForm();

		return is_object( $form ) && method_exists( $form, 'getFieldAsGroup' ) ? $form : null;
	}

	/**
	 * Importable custom fields of the default form, keyed by meta name.
	 *
	 * @return array
	 */
	private static function custom_fields() {
		static $fields = null;
		if ( null !== $fields ) {
			return $fields;
		}

		$fields = [];
		$form   = self::form();
		if ( ! $form ) {
			return $fields;
		}

		$custom = $form->getFieldAsGroup( 'custom' );
		foreach ( is_array( $custom ) ? $custom : [] as $name => $field ) {
			$name = (string) $name;
			if ( is_array( $field ) && preg_match( '/^[a-z0-9_\-]+$/i', $name ) && in_array( $field['element'] ?? '', self::ELEMENTS, true ) ) {
				$fields[ $name ] = $field;
			}
		}

		return $fields;
	}
}
