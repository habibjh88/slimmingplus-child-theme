<?php
/**
 * Setup step: form builder forms (data/forms.php).
 *
 * A form is matched by slug. A missing form is built from CL's own field defaults
 * (AvailableFields) plus the overrides in the data file, and saved like CL's form import.
 * An existing form is never changed: the admin owns it once it exists.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class FormsStep extends Step {

	/** Field keys the data file may set; everything else comes from CL's defaults. */
	const TEXT_KEYS = [ 'label', 'placeholder', 'help_message' ];

	const MAX_LEN     = 190;
	const MAX_OPTIONS = 50;
	const MAX_SUB     = 10;

	const FORM_CLASS   = '\Rtcl\Models\Form\Form';
	const FIELDS_CLASS = '\Rtcl\Services\FormBuilder\AvailableFields';
	const HELPER_CLASS = '\Rtcl\Services\FormBuilder\FBHelper';

	/** Option: slugs of stock forms this step set to draft (never touched again). */
	const OPTION_DRAFTED = 'spd_setup_drafted_forms';

	/** @var array|null CL field defaults, keyed by element. */
	private $available = null;

	/**
	 * @return string
	 */
	public function id() {
		return 'forms';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Listing forms (form builder)', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		if ( ! class_exists( self::FORM_CLASS ) || ! class_exists( self::FIELDS_CLASS ) || ! class_exists( self::HELPER_CLASS )
			|| ! method_exists( self::FIELDS_CLASS, 'get' ) || ! method_exists( self::HELPER_CLASS, 'isEnabled' ) ) {
			return __( 'Activate Classified Listing (with the form builder) first.', 'slimming-plus' );
		}
		if ( ! call_user_func( [ self::HELPER_CLASS, 'isEnabled' ] ) ) {
			return __( 'Turn on the Classified Listing form builder first.', 'slimming-plus' );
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
	 * @param bool $write Create (true) or dry run (false).
	 *
	 * @return array
	 */
	private function process( $write ) {
		$rows = [];
		foreach ( $this->data( 'forms' ) as $def ) {
			if ( ! is_array( $def ) || empty( $def['slug'] ) || empty( $def['title'] ) ) {
				continue;
			}
			$slug  = sanitize_title( (string) $def['slug'] );
			$title = $this->text( $def['title'] );
			if ( '' === $slug || '' === $title ) {
				continue;
			}
			$label = sprintf( /* translators: %s: form title */ __( 'Form: %s', 'slimming-plus' ), $title );

			$form_class = self::FORM_CLASS;
			$existing   = $form_class::query()->where( 'slug', $slug )->first();
			if ( $existing ) {
				$rows[] = $this->row( self::OK, $label, __( 'Exists; left as it is (edit it in the form builder).', 'slimming-plus' ) );
				continue;
			}

			list( $fields, $sections, $skipped ) = $this->build( $slug, isset( $def['sections'] ) ? (array) $def['sections'] : [] );
			foreach ( $skipped as $what ) {
				$rows[] = $this->row( self::SKIP, $label . ' › ' . $what, __( 'Field type not available on this site.', 'slimming-plus' ) );
			}
			if ( ! $fields ) {
				$rows[] = $this->row( self::SKIP, $label, __( 'No usable fields.', 'slimming-plus' ) );
				continue;
			}

			$make_default = ! empty( $def['make_default'] ) && $this->may_take_default( isset( $def['replace_default'] ) ? (array) $def['replace_default'] : [] );
			$detail       = sprintf(
				/* translators: 1: field count, 2: section count */
				__( '%1$d fields in %2$d sections', 'slimming-plus' ),
				count( $fields ),
				count( $sections )
			);
			if ( ! empty( $def['make_default'] ) ) {
				$detail .= $make_default
					? ' · ' . __( 'becomes the default form', 'slimming-plus' )
					: ' · ' . __( 'not made default: an admin chose another default form', 'slimming-plus' );
			}

			if ( $write ) {
				$form = $form_class::query()->insert(
					[
						'title'      => $title,
						'slug'       => $slug,
						'status'     => 'publish',
						'default'    => 0,
						'settings'   => $this->settings( isset( $def['settings'] ) ? (array) $def['settings'] : [] ),
						'fields'     => $fields,
						'sections'   => $sections,
						'created_by' => get_current_user_id(),
					]
				);
				// Read the id into a variable: the model's magic properties have no __isset(), so empty( $form->id ) is always true.
				$form_id = is_object( $form ) ? absint( $form->id ) : 0;
				if ( ! $form_id ) {
					$rows[] = $this->row( self::ERROR, $label, __( 'The form could not be saved.', 'slimming-plus' ) );
					continue;
				}
				if ( $make_default ) {
					// Same as CL's "Mark as default" action.
					$form_class::query()->where( 'default', '=', 1 )->where( 'id', '!=', $form_id )->update( [ 'default' => 0 ] );
					$form->default = 1;
					$form->update();
				}
			}
			$rows[] = $this->row( self::CREATE, $label, $detail );
		}

		// After our forms exist: set the stock forms they replace to draft.
		foreach ( $this->data( 'forms' ) as $def ) {
			if ( is_array( $def ) && ! empty( $def['slug'] ) && ! empty( $def['draft_forms'] ) ) {
				$rows = array_merge( $rows, $this->draft_forms( $def, $write ) );
			}
		}

		return $rows;
	}

	/**
	 * Set stock forms (e.g. CL's "sample-form") to draft, so the listing form shows no form picker.
	 * Only a published form that is not the default and no listing uses; done once per form,
	 * so a form an admin publishes again is left alone.
	 *
	 * @param array $def   Our form definition (with draft_forms).
	 * @param bool  $write Write (true) or dry run (false).
	 *
	 * @return array
	 */
	private function draft_forms( array $def, $write ) {
		$rows       = [];
		$form_class = self::FORM_CLASS;
		$own_slug   = sanitize_title( (string) $def['slug'] );
		$own        = $form_class::query()->where( 'slug', $own_slug )->first();
		$own_new    = ! $own && ! $write; // Dry run: our form is created in the same run.
		$replace    = array_map( 'sanitize_title', array_map( 'strval', isset( $def['replace_default'] ) ? (array) $def['replace_default'] : [] ) );
		$done       = get_option( self::OPTION_DRAFTED, [] );
		$done       = is_array( $done ) ? array_map( 'strval', $done ) : [];

		foreach ( array_slice( (array) $def['draft_forms'], 0, 10 ) as $slug ) {
			$slug = sanitize_title( (string) $slug );
			if ( '' === $slug || $slug === $own_slug ) {
				continue;
			}
			$form = $form_class::query()->where( 'slug', $slug )->first();
			if ( ! $form ) {
				continue;
			}
			// Read model properties into variables (no __isset() on CL models).
			$form_id    = absint( $form->id );
			$status     = (string) $form->status;
			$is_default = 1 === (int) $form->default;
			/* translators: %s: form title */
			$label = sprintf( __( 'Form: %s', 'slimming-plus' ), $this->text( (string) $form->title ) ) . ' (' . $slug . ')';

			if ( in_array( $slug, $done, true ) ) {
				$rows[] = 'publish' === $status
					? $this->row( self::KEEP, $label, __( 'Published again by an admin; left as it is.', 'slimming-plus' ) )
					: $this->row( self::OK, $label, __( 'Draft.', 'slimming-plus' ) );
				continue;
			}
			if ( 'publish' !== $status ) {
				$rows[] = $this->row( self::OK, $label, __( 'Not published.', 'slimming-plus' ) );
				continue;
			}
			if ( ! $own && ! $own_new ) {
				$rows[] = $this->row( self::SKIP, $label, __( 'Our listing form is missing; left published.', 'slimming-plus' ) );
				continue;
			}
			$loses_default = $own_new && ! empty( $def['make_default'] ) && in_array( $slug, $replace, true );
			if ( $is_default && ! $loses_default ) {
				$rows[] = $this->row( self::KEEP, $label, __( 'It is the default form; left published.', 'slimming-plus' ) );
				continue;
			}
			if ( $this->form_in_use( $form_id ) ) {
				$rows[] = $this->row( self::KEEP, $label, __( 'Used by listings; left published.', 'slimming-plus' ) );
				continue;
			}

			if ( $write ) {
				$form->status = 'draft';
				$form->update();
				$check = $form_class::query()->find( $form_id );
				if ( ! $check || 'draft' !== (string) $check->status ) {
					$rows[] = $this->row( self::ERROR, $label, __( 'The form could not be set to draft.', 'slimming-plus' ) );
					continue;
				}
				$done[] = $slug;
				update_option( self::OPTION_DRAFTED, array_values( array_unique( $done ) ), false );
			}
			$rows[] = $this->row( self::UPDATE, $label, __( 'Published → draft (no listing uses it).', 'slimming-plus' ) );
		}

		return $rows;
	}

	/**
	 * Does any listing (any status, trash included) use this form?
	 *
	 * @param int $form_id Form id.
	 *
	 * @return bool
	 */
	private function form_in_use( $form_id ) {
		if ( ! $form_id ) {
			return true;
		}
		$ids = get_posts(
			[
				'post_type'        => 'rtcl_listing',
				'post_status'      => array_values( array_diff( get_post_stati(), [ 'auto-draft', 'inherit' ] ) ),
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					[
						'key'   => '_rtcl_form_id',
						'value' => (string) $form_id,
					],
				],
			]
		);

		return ! empty( $ids );
	}

	/**
	 * Build fields + sections in CL's saved format.
	 *
	 * @param string $slug     Form slug (seeds stable field uuids).
	 * @param array  $sections Section definitions.
	 *
	 * @return array{0:array, 1:array, 2:string[]} Fields by uuid, sections, skipped field names.
	 */
	private function build( $slug, array $sections ) {
		$fields   = [];
		$out      = [];
		$skipped  = [];
		$names    = [];
		$section_class = self::FIELDS_CLASS;
		$section_tpl   = method_exists( $section_class, 'getSectionField' ) ? (array) $section_class::getSectionField() : [];

		foreach ( $sections as $i => $section ) {
			if ( ! is_array( $section ) || empty( $section['fields'] ) || ! is_array( $section['fields'] ) ) {
				continue;
			}
			$uuids = [];
			foreach ( $section['fields'] as $def ) {
				$field = is_array( $def ) ? $this->field( $slug, $def ) : null;
				if ( ! $field ) {
					$skipped[] = is_array( $def ) && isset( $def['element'] ) ? sanitize_key( (string) $def['element'] ) : '?';
					continue;
				}
				if ( isset( $names[ $field['name'] ] ) ) {
					continue; // One field per meta name.
				}
				$names[ $field['name'] ]  = true;
				$fields[ $field['uuid'] ] = $field;
				$uuids[]                  = $field['uuid'];
			}
			if ( ! $uuids ) {
				continue;
			}
			$out[] = array_merge(
				$section_tpl,
				[
					'uuid'       => $this->uuid( $slug, 'section-' . $i ),
					'element'    => 'section',
					'title'      => $this->text( isset( $section['title'] ) ? $section['title'] : '' ),
					'id'         => '',
					'icon'       => '',
					'css_class'  => '',
					'logics'     => '',
					'containers' => [ [ 'fields' => $uuids ] ],
				]
			);
		}

		return [ $fields, $out, $skipped ];
	}

	/**
	 * One field: CL default for the element + allowed overrides.
	 *
	 * @param string $slug Form slug.
	 * @param array  $def  Field definition.
	 *
	 * @return array|null
	 */
	private function field( $slug, array $def ) {
		$element   = isset( $def['element'] ) ? sanitize_key( (string) $def['element'] ) : '';
		$available = $this->available();
		if ( '' === $element || 'section' === $element || ! isset( $available[ $element ] ) || ! is_array( $available[ $element ] ) ) {
			return null;
		}
		$field = $available[ $element ];

		if ( empty( $field['preset'] ) ) {
			// Custom field: needs its own meta name.
			$name = isset( $def['name'] ) ? sanitize_key( (string) $def['name'] ) : '';
			if ( '' === $name ) {
				return null;
			}
			$field['name'] = $name;
		} elseif ( empty( $field['name'] ) ) {
			$field['name'] = $element;
		}
		$field['uuid'] = $this->uuid( $slug, $field['name'] );

		$this->apply_overrides( $field, $def );

		if ( 'repeater' === $element ) {
			$sub = [];
			foreach ( array_slice( isset( $def['fields'] ) ? (array) $def['fields'] : [], 0, self::MAX_SUB ) as $sub_def ) {
				$sub_field = is_array( $sub_def ) ? $this->sub_field( $slug, $field['name'], $sub_def ) : null;
				if ( $sub_field ) {
					$sub[] = $sub_field;
				}
			}
			if ( ! $sub ) {
				return null;
			}
			$field['fields'] = $sub;
		}

		return $field;
	}

	/**
	 * A repeater sub-field (simple inputs only).
	 *
	 * @param string $slug   Form slug.
	 * @param string $parent Repeater name.
	 * @param array  $def    Sub-field definition.
	 *
	 * @return array|null
	 */
	private function sub_field( $slug, $parent, array $def ) {
		$element   = isset( $def['element'] ) ? sanitize_key( (string) $def['element'] ) : '';
		$name      = isset( $def['name'] ) ? sanitize_key( (string) $def['name'] ) : '';
		$available = $this->available();
		if ( ! in_array( $element, [ 'text', 'textarea', 'number', 'url', 'date' ], true ) || '' === $name || empty( $available[ $element ] ) ) {
			return null;
		}
		$field = $available[ $element ];
		unset( $field['editor'] );
		$field['name'] = $name;
		$field['uuid'] = $this->uuid( $slug, $parent . '.' . $name );
		$this->apply_overrides( $field, $def );

		return $field;
	}

	/**
	 * @param array $field Field (by reference).
	 * @param array $def   Definition.
	 *
	 * @return void
	 */
	private function apply_overrides( array &$field, array $def ) {
		foreach ( self::TEXT_KEYS as $key ) {
			if ( isset( $def[ $key ] ) ) {
				$field[ $key ] = $this->text( $def[ $key ] );
			}
		}
		if ( isset( $def['required'] ) ) {
			$message = isset( $field['validation']['required']['message'] ) ? $field['validation']['required']['message'] : __( 'This field is required', 'slimming-plus' );
			$field['validation'] = isset( $field['validation'] ) && is_array( $field['validation'] ) ? $field['validation'] : [];
			$field['validation']['required'] = [
				'value'   => (bool) $def['required'],
				'message' => $message,
			];
		}
		if ( isset( $def['rows'] ) ) {
			$field['rows'] = max( 1, min( 20, absint( $def['rows'] ) ) );
		}
		if ( isset( $def['phone_default_country'] ) && array_key_exists( 'phone_default_country', $field ) ) {
			$country = strtolower( (string) $def['phone_default_country'] );
			if ( preg_match( '/^[a-z]{2}$/', $country ) ) {
				$field['phone_default_country'] = $country;
			}
		}
		if ( isset( $def['options'] ) && is_array( $def['options'] ) && array_key_exists( 'options', $field ) ) {
			$options = [];
			foreach ( array_slice( $def['options'], 0, self::MAX_OPTIONS ) as $opt ) {
				if ( ! is_array( $opt ) || empty( $opt['label'] ) ) {
					continue;
				}
				$value = sanitize_key( isset( $opt['value'] ) ? (string) $opt['value'] : (string) $opt['label'] );
				if ( '' === $value ) {
					continue;
				}
				$options[] = [
					'label'      => $this->text( $opt['label'] ),
					'value'      => $value,
					'icon_class' => '',
				];
			}
			if ( $options ) {
				$field['options'] = $options;
			}
		}
	}

	/**
	 * Form settings: CL's two button texts only.
	 *
	 * @param array $settings Data settings.
	 *
	 * @return array
	 */
	private function settings( array $settings ) {
		return [
			'submit_btn_text' => isset( $settings['submit_btn_text'] ) ? $this->text( $settings['submit_btn_text'] ) : __( 'Submit', 'slimming-plus' ),
			'update_btn_text' => isset( $settings['update_btn_text'] ) ? $this->text( $settings['update_btn_text'] ) : __( 'Update', 'slimming-plus' ),
		];
	}

	/**
	 * The new form may become the default only when there is no default form
	 * or the default is one of CL's stock forms (not one an admin made).
	 *
	 * @param string[] $replaceable Default-form slugs we may take over.
	 *
	 * @return bool
	 */
	private function may_take_default( array $replaceable ) {
		$form_class = self::FORM_CLASS;
		$current    = $form_class::query()->where( 'default', '=', 1 )->first();
		if ( ! $current ) {
			return true;
		}
		$replaceable = array_map( 'sanitize_title', array_map( 'strval', $replaceable ) );

		return in_array( (string) $current->slug, $replaceable, true );
	}

	/**
	 * CL field defaults for this site (respects location type and active add-ons).
	 *
	 * @return array
	 */
	private function available() {
		if ( null === $this->available ) {
			$class           = self::FIELDS_CLASS;
			$this->available = (array) $class::get();
		}

		return $this->available;
	}

	/**
	 * Stable 8-character id, like the ones the form builder makes.
	 *
	 * @param string $slug Form slug.
	 * @param string $key  Field key.
	 *
	 * @return string
	 */
	private function uuid( $slug, $key ) {
		return substr( md5( 'spd|' . $slug . '|' . $key ), 0, 8 );
	}

	/**
	 * @param mixed $value Raw text.
	 *
	 * @return string
	 */
	private function text( $value ) {
		$value = sanitize_text_field( (string) $value );

		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::MAX_LEN ) : substr( $value, 0, self::MAX_LEN );
	}
}
