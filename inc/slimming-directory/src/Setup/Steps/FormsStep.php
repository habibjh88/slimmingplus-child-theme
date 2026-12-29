<?php
/**
 * Setup step: form builder forms (data/forms.php).
 *
 * A form is matched by slug. A missing form is built from CL's own field defaults
 * (AvailableFields) plus the overrides in the data file, and saved like CL's form import.
 * An existing form is never rebuilt: the admin owns it once it exists. Only the plan-gating marks
 * (membership_only, plans, max_images), the Ajax filter mark (filterable) and replacements for CL's stock example
 * text (replace_placeholder) are added to it, once per field
 * (upgrade_existing()).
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

	/** Option: "form-slug|field-uuid|mark" entries already applied to an existing form (never applied again). */
	const OPTION_MARKS = 'spd_setup_form_marks';

	/** CL Store class that reads the "Paid membership only" mark (classified-listing-store 3.2.4.1+). */
	const GATE_CLASS = '\RtclStore\Controllers\Hooks\MembershipFieldGate';

	/** Option: form slugs whose details page layout this step wrote (never written again). */
	const OPTION_LAYOUTS = 'spd_setup_form_layouts';

	/** CL's sanitizer for Single Listing Layout rows (Classified Listing 6.0+). */
	const LAYOUT_SANITIZER = '\Rtcl\Services\FormBuilder\Components\SingleLayoutRowSanitization';

	/** Shortcodes the data file may place in the layout (child theme, src/Cl/ProfilePage.php). */
	const LAYOUT_SHORTCODES = [ 'spd_profile_hero', 'spd_profile_gallery', 'spd_profile_claim' ];

	/** CL layout-only elements the data file may place (no settings needed). */
	const LAYOUT_ELEMENTS = [ 'listing_contact', 'contact_to_seller', 'author_info', 'listing_actions' ];

	/** Option: "form-slug|section-key" layout sections added to a layout written earlier (never added again). */
	const OPTION_LAYOUT_ADDS = 'spd_setup_form_layout_adds';

	/** CL default image limit: max_images is applied to an existing form only while the field still has it. */
	const CL_DEFAULT_MAX_IMAGES = 5;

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
				$marks  = $this->upgrade_existing( $existing, $slug, $label, isset( $def['sections'] ) ? (array) $def['sections'] : [], $write );
				$rows[] = $this->row( self::OK, $label, __( 'Exists; left as it is (edit it in the form builder).', 'slimming-plus' ) );
				$rows   = array_merge( $rows, $marks );
				$rows   = array_merge( $rows, $this->apply_layout( $existing, $slug, $label, isset( $def['single_layout'] ) ? (array) $def['single_layout'] : [], $write ) );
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
			if ( ! empty( $def['single_layout'] ) ) {
				// The new form exists only after a real run; a dry run just says the layout comes with it.
				$rows = array_merge(
					$rows,
					$write
						? $this->apply_layout( $form, $slug, $label, (array) $def['single_layout'], true )
						: [ $this->row( self::CREATE, $label . ' › ' . __( 'Details page layout', 'slimming-plus' ), __( 'Added with the new form.', 'slimming-plus' ) ) ]
				);
			}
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
		if ( ! empty( $def['membership_only'] ) && $this->gate_available() ) {
			$field['membership_only'] = true;
		}
		if ( ! empty( $def['membership_only'] ) && ! empty( $def['plans'] ) && $this->plans_available() ) {
			$plan_ids = $this->plan_ids( (array) $def['plans'] );
			if ( $plan_ids ) {
				$field['membership_pricing_ids'] = $plan_ids;
			}
		}
		if ( 'repeater' === ( $field['element'] ?? '' ) ) {
			if ( isset( $def['max_repeat'] ) ) {
				$field['max_repeat_field'] = max( 1, min( 50, absint( $def['max_repeat'] ) ) );
			}
			if ( ! empty( $def['collapsable'] ) ) {
				$field['collapsable'] = 'yes';
			}
		}
		if ( ! empty( $def['filterable'] ) && array_key_exists( 'filterable', $field ) ) {
			$field['filterable'] = true;
		}
		if ( isset( $def['max_images'] ) && 'images' === ( $field['element'] ?? '' ) ) {
			$field['validation']                             = isset( $field['validation'] ) && is_array( $field['validation'] ) ? $field['validation'] : [];
			$field['validation']['max_file_count']           = isset( $field['validation']['max_file_count'] ) && is_array( $field['validation']['max_file_count'] ) ? $field['validation']['max_file_count'] : [];
			$field['validation']['max_file_count']['value']  = max( 1, min( 50, absint( $def['max_images'] ) ) );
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
	 * Add the plan-gating marks from the data file to a form that already exists: "Paid membership only"
	 * (CL Store) and the free image limit. Each mark is applied once per field and remembered, so an admin
	 * who changes it later in the form builder keeps the change. Fields are found by their stable uuid.
	 * Fields marked add_to_existing that the form lacks are added once, at the end of their section
	 * (found by its stable uuid); one an admin removes later is not added again.
	 *
	 * @param object $form     Existing CL form model.
	 * @param string $slug     Form slug.
	 * @param string $label    Row label.
	 * @param array  $sections Section definitions from the data file.
	 * @param bool   $write    Save (true) or dry run (false).
	 *
	 * @return array Rows.
	 */
	private function upgrade_existing( $form, $slug, $label, array $sections, $write ) {
		$rows   = [];
		$fields = $form->fields;
		if ( empty( $fields ) || ! is_array( $fields ) ) {
			return $rows;
		}
		$done    = get_option( self::OPTION_MARKS, [] );
		$done    = is_array( $done ) ? array_map( 'strval', $done ) : [];
		$changed = false;
		$new     = [];
		$form_sections = is_array( $form->sections ) ? $form->sections : [];

		foreach ( $sections as $section_index => $section ) {
			foreach ( ( is_array( $section ) && isset( $section['fields'] ) ? (array) $section['fields'] : [] ) as $def ) {
				if ( ! is_array( $def ) || empty( $def['element'] ) ) {
					continue;
				}
				$element = sanitize_key( (string) $def['element'] );
				$name    = isset( $def['name'] ) ? sanitize_key( (string) $def['name'] ) : $element;
				$field   = $this->field( $slug, $def );
				$uuid    = $field ? $field['uuid'] : '';
				if ( '' !== $uuid && ! empty( $def['add_to_existing'] ) && ! isset( $fields[ $uuid ] ) ) {
					$rows = array_merge( $rows, $this->add_missing_field( $field, $slug, $label, $section_index, $done, $fields, $form_sections, $new, $changed ) );
					continue;
				}
				if ( '' === $uuid || ! isset( $fields[ $uuid ] ) || ! is_array( $fields[ $uuid ] ) ) {
					continue;
				}
				if ( ! empty( $def['add_to_existing'] ) && ! in_array( $slug . '|' . $uuid . '|added', $done, true ) ) {
					$new[] = $slug . '|' . $uuid . '|added'; // In the form already: never add it back once removed.
				}
				$field_label = $label . ' › ' . ( isset( $fields[ $uuid ]['label'] ) && '' !== $fields[ $uuid ]['label'] ? $this->text( $fields[ $uuid ]['label'] ) : $name );

				if ( ! empty( $def['membership_only'] ) ) {
					$key = $slug . '|' . $uuid . '|membership_only';
					if ( ! $this->gate_available() ) {
						$rows[] = $this->row( self::SKIP, $field_label, __( 'Paid membership only: needs Classified Listing Store 3.2.4.1+ and Classified Listing 6.3.3.1+.', 'slimming-plus' ) );
					} elseif ( in_array( $key, $done, true ) ) {
						$rows[] = ! empty( $fields[ $uuid ]['membership_only'] ) && in_array( $fields[ $uuid ]['membership_only'], [ true, 'true', 1, '1', 'yes' ], true )
							? $this->row( self::OK, $field_label, __( 'Paid membership only.', 'slimming-plus' ) )
							: $this->row( self::KEEP, $field_label, __( 'Paid membership only turned off by an admin; kept.', 'slimming-plus' ) );
					} elseif ( array_key_exists( 'membership_only', $fields[ $uuid ] ) ) {
						$new[]  = $key; // An admin already chose a value: remember it, change nothing.
						$rows[] = $this->row( self::KEEP, $field_label, __( 'Paid membership only already set in the form builder; kept.', 'slimming-plus' ) );
					} else {
						$fields[ $uuid ]['membership_only'] = true;
						$new[]   = $key;
						$changed = true;
						$rows[]  = $this->row( self::UPDATE, $field_label, __( 'Mark as Paid membership only.', 'slimming-plus' ) );
					}
				}

				if ( ! empty( $def['membership_only'] ) && ! empty( $def['plans'] ) ) {
					$rows[] = $this->mark_plans( $fields[ $uuid ], (array) $def['plans'], $slug . '|' . $uuid . '|plans', $field_label, $done, $new, $changed );
				}

				// Ajax filter (CL Pro "Custom fields" item lists only fields marked filterable).
				if ( ! empty( $def['filterable'] ) && array_key_exists( 'filterable', $fields[ $uuid ] ) ) {
					$key = $slug . '|' . $uuid . '|filterable';
					$on  = in_array( $fields[ $uuid ]['filterable'], [ true, 'true', 1, '1', 'yes' ], true );
					if ( $on ) {
						$new[]  = $key;
						$rows[] = $this->row( self::OK, $field_label, __( 'Shown in the Ajax filter.', 'slimming-plus' ) );
					} elseif ( in_array( $key, $done, true ) ) {
						$rows[] = $this->row( self::KEEP, $field_label, __( 'Filterable turned off by an admin; kept.', 'slimming-plus' ) );
					} else {
						$fields[ $uuid ]['filterable'] = true;
						$new[]   = $key;
						$changed = true;
						$rows[]  = $this->row( self::UPDATE, $field_label, __( 'Mark as filterable (Ajax filter).', 'slimming-plus' ) );
					}
				}

				// Example text: replaced only while it is still CL's own default.
				if ( ! empty( $def['replace_placeholder'] ) && isset( $def['placeholder'] ) ) {
					$key       = $slug . '|' . $uuid . '|placeholder';
					$want      = $this->text( $def['placeholder'] );
					$value     = isset( $fields[ $uuid ]['placeholder'] ) ? (string) $fields[ $uuid ]['placeholder'] : '';
					$available = $this->available();
					$stock     = isset( $available[ $element ]['placeholder'] ) ? (string) $available[ $element ]['placeholder'] : '';
					if ( $want === $value ) {
						$new[]  = $key;
						$rows[] = $this->row( self::OK, $field_label, sprintf( /* translators: %s: example text */ __( 'Example text: %s', 'slimming-plus' ), $want ) );
					} elseif ( in_array( $key, $done, true ) || $stock !== $value ) {
						$new[]  = $key;
						$rows[] = $this->row( self::KEEP, $field_label, __( 'Example text changed by an admin; kept.', 'slimming-plus' ) );
					} else {
						$fields[ $uuid ]['placeholder'] = $want;
						$new[]   = $key;
						$changed = true;
						$rows[]  = $this->row( self::UPDATE, $field_label, sprintf( /* translators: %s: example text */ __( 'New example text: %s', 'slimming-plus' ), $want ) );
					}
				}

				if ( isset( $def['max_images'] ) && 'images' === $element ) {
					$key   = $slug . '|' . $uuid . '|max_images';
					$want  = max( 1, min( 50, absint( $def['max_images'] ) ) );
					$value = isset( $fields[ $uuid ]['validation']['max_file_count']['value'] ) ? (string) $fields[ $uuid ]['validation']['max_file_count']['value'] : '';
					if ( (string) $want === $value ) {
						$new[]  = $key;
						$rows[] = $this->row( self::OK, $field_label, sprintf( /* translators: %d: image count */ __( 'Free listings: %d image(s).', 'slimming-plus' ), $want ) );
					} elseif ( in_array( $key, $done, true ) || (string) self::CL_DEFAULT_MAX_IMAGES !== $value ) {
						$new[]  = $key;
						$rows[] = $this->row( self::KEEP, $field_label, __( 'Image limit changed by an admin; kept.', 'slimming-plus' ) );
					} else {
						$fields[ $uuid ]['validation']['max_file_count']['value'] = $want;
						$new[]   = $key;
						$changed = true;
						$rows[]  = $this->row( self::UPDATE, $field_label, sprintf( /* translators: 1: old count, 2: new count */ __( 'Free listings: %1$s → %2$d image(s); members get their package count.', 'slimming-plus' ), $value, $want ) );
					}
				}
			}
		}

		if ( ! $write && $changed ) {
			// Dry run: only this copy in memory, so apply_layout() can plan sections for the new fields. Never saved.
			$form->fields   = $fields;
			$form->sections = $form_sections;
		}
		if ( $write ) {
			if ( $changed ) {
				$form_id        = absint( $form->id );
				$form->fields   = $fields;
				$form->sections = $form_sections;
				$form->update();
				$form_class = self::FORM_CLASS;
				$check      = $form_class::query()->find( $form_id );
				$saved      = $check ? $check->fields : null;
				$ok         = is_array( $saved );
				foreach ( $new as $entry ) {
					list( , $uuid, $mark ) = explode( '|', $entry );
					if ( ! $ok ) {
						break;
					}
					if ( 'added' === $mark ) {
						$ok = isset( $saved[ $uuid ] );
					} elseif ( 'membership_only' === $mark ) {
						$ok = ! empty( $saved[ $uuid ]['membership_only'] ) === ! empty( $fields[ $uuid ]['membership_only'] );
					} elseif ( 'plans' === $mark ) {
						$ok = $this->field_plans( $saved[ $uuid ] ?? [] ) === $this->field_plans( $fields[ $uuid ] ?? [] );
					} elseif ( 'filterable' === $mark ) {
						$ok = ! empty( $saved[ $uuid ]['filterable'] ) === ! empty( $fields[ $uuid ]['filterable'] );
					} elseif ( 'placeholder' === $mark ) {
						$ok = ( $saved[ $uuid ]['placeholder'] ?? '' ) === ( $fields[ $uuid ]['placeholder'] ?? '' );
					} else {
						$ok = (string) ( $saved[ $uuid ]['validation']['max_file_count']['value'] ?? '' ) === (string) ( $fields[ $uuid ]['validation']['max_file_count']['value'] ?? '' );
					}
				}
				if ( ! $ok ) {
					return [ $this->row( self::ERROR, $label, __( 'The form field marks could not be saved.', 'slimming-plus' ) ) ];
				}
			}
			if ( $new ) {
				update_option( self::OPTION_MARKS, array_values( array_unique( array_merge( $done, $new ) ) ), false );
			}
		}

		return $rows;
	}

	/**
	 * Limit a paid-only field of an existing form to some packages ("Only these plans"), once.
	 * Not remembered while a package is missing, so a later run can still do it.
	 *
	 * @param array    $field   Form field (by reference).
	 * @param array    $plans   Package keys (data/pricing.php).
	 * @param string   $key     Mark key.
	 * @param string   $label   Row label.
	 * @param string[] $done    Marks already applied.
	 * @param string[] $new     Marks to remember (by reference).
	 * @param bool     $changed Form changed (by reference).
	 *
	 * @return array Row.
	 */
	private function mark_plans( array &$field, array $plans, $key, $label, array $done, array &$new, &$changed ) {
		if ( ! $this->plans_available() ) {
			return $this->row( self::SKIP, $label, __( 'Only these plans: needs Classified Listing Store 3.2.4.1+.', 'slimming-plus' ) );
		}
		$names   = implode( ', ', array_map( 'sanitize_key', array_filter( $plans, 'is_string' ) ) );
		$want    = $this->plan_ids( $plans );
		$current = $this->field_plans( $field );
		if ( $want && $current === $want ) {
			$new[] = $key;

			/* translators: %s: package keys */
			return $this->row( self::OK, $label, sprintf( __( 'Only for: %s.', 'slimming-plus' ), $names ) );
		}
		if ( in_array( $key, $done, true ) || $current ) {
			$new[] = $key;

			return $this->row( self::KEEP, $label, __( 'Plans chosen by an admin; kept.', 'slimming-plus' ) );
		}
		if ( ! in_array( $field['membership_only'] ?? false, [ true, 'true', 1, '1', 'yes' ], true ) ) {
			return $this->row( self::KEEP, $label, __( 'Not limited to a plan: the field is not marked Paid membership only.', 'slimming-plus' ) );
		}
		if ( ! $want ) {
			/* translators: %s: package keys */
			return $this->row( self::SKIP, $label, sprintf( __( 'Package not found (%s): open to every paid plan until it exists.', 'slimming-plus' ), $names ) );
		}
		$field['membership_pricing_ids'] = $want;
		$new[]                           = $key;
		$changed                         = true;

		/* translators: %s: package keys */
		return $this->row( self::UPDATE, $label, sprintf( __( 'Limit to: %s.', 'slimming-plus' ), $names ) );
	}

	/**
	 * Package ids for setup keys (sorted); empty when any of them is missing, so a field is never
	 * limited to only part of its plans.
	 *
	 * @param array $keys Package keys (data/pricing.php).
	 *
	 * @return int[]
	 */
	private function plan_ids( array $keys ) {
		$ids = [];
		foreach ( $keys as $key ) {
			$id = is_string( $key ) ? PricingStep::find( sanitize_key( $key ) ) : 0;
			if ( ! $id ) {
				return [];
			}
			$ids[] = $id;
		}
		$ids = array_values( array_unique( $ids ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Package ids a form field is limited to (sorted), empty = any paid plan.
	 *
	 * @param mixed $field Form field.
	 *
	 * @return int[]
	 */
	private function field_plans( $field ) {
		if ( ! is_array( $field ) || ! $this->plans_available() ) {
			return [];
		}
		$ids = array_map( 'intval', (array) call_user_func( [ self::GATE_CLASS, 'field_plan_ids' ], $field ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Does Store's gate know "Only these plans"?
	 *
	 * @return bool
	 */
	private function plans_available() {
		return $this->gate_available() && method_exists( self::GATE_CLASS, 'field_plan_ids' );
	}

	/**
	 * Add a field (add_to_existing) to an existing form once: at the end of its section's first
	 * container. Remembered in OPTION_MARKS, so a field an admin deletes is not added back.
	 *
	 * @param array $field         Built field (uuid, name…).
	 * @param string $slug         Form slug.
	 * @param string $label        Row label.
	 * @param int    $section_index Index of the field's section in the data file.
	 * @param array  $done          Marks already applied.
	 * @param array  $fields        Form fields (by reference).
	 * @param array  $form_sections Form sections (by reference).
	 * @param array  $new           Marks to remember (by reference).
	 * @param bool   $changed       Form changed (by reference).
	 *
	 * @return array Rows.
	 */
	private function add_missing_field( array $field, $slug, $label, $section_index, array $done, array &$fields, array &$form_sections, array &$new, &$changed ) {
		$uuid        = $field['uuid'];
		$key         = $slug . '|' . $uuid . '|added';
		$field_label = $label . ' › ' . ( isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $field['name'] );
		if ( in_array( $key, $done, true ) ) {
			return [ $this->row( self::KEEP, $field_label, __( 'Removed by an admin; not added again.', 'slimming-plus' ) ) ];
		}
		foreach ( $fields as $existing ) {
			if ( is_array( $existing ) && isset( $existing['name'] ) && $existing['name'] === $field['name'] ) {
				$new[] = $key; // An admin added the same field already: keep theirs.
				return [ $this->row( self::KEEP, $field_label, __( 'Already in the form; kept.', 'slimming-plus' ) ) ];
			}
		}
		$section_uuid = $this->uuid( $slug, 'section-' . absint( $section_index ) );
		foreach ( $form_sections as $i => $section ) {
			if ( ! is_array( $section ) || ( $section['uuid'] ?? '' ) !== $section_uuid || empty( $section['containers'][0] ) || ! is_array( $section['containers'][0] ) ) {
				continue;
			}
			$list   = isset( $section['containers'][0]['fields'] ) && is_array( $section['containers'][0]['fields'] ) ? $section['containers'][0]['fields'] : [];
			$list[] = $uuid;
			$form_sections[ $i ]['containers'][0]['fields'] = $list;
			$fields[ $uuid ] = $field;
			$new[]           = $key;
			if ( ! empty( $field['membership_only'] ) ) {
				$new[] = $slug . '|' . $uuid . '|membership_only';
			}
			if ( $this->field_plans( $field ) ) {
				$new[] = $slug . '|' . $uuid . '|plans';
			}
			$changed = true;

			return [ $this->row( self::UPDATE, $field_label, __( 'Add the field to the form.', 'slimming-plus' ) ) ];
		}

		return [ $this->row( self::SKIP, $field_label, __( 'Its section is no longer in the form: add the field in the form builder if needed.', 'slimming-plus' ) ) ];
	}

	/**
	 * Write the listing details page layout (CL Single Listing Layout) from the data file to a form,
	 * once. A form that already has a layout (built by an admin) is left alone, and after the first
	 * write the layout belongs to the admin: turning it off or changing it is kept.
	 *
	 * @param object $form   CL form model.
	 * @param string $slug   Form slug.
	 * @param string $label  Row label.
	 * @param array  $layout Layout definition from the data file.
	 * @param bool   $write  Save (true) or dry run (false).
	 *
	 * @return array Rows.
	 */
	private function apply_layout( $form, $slug, $label, array $layout, $write ) {
		if ( ! $layout || ! is_object( $form ) ) {
			return [];
		}
		$label = $label . ' › ' . __( 'Details page layout', 'slimming-plus' );
		if ( ! class_exists( self::LAYOUT_SANITIZER ) || ! method_exists( self::FIELDS_CLASS, 'singleLayoutFields' ) || ! method_exists( $form, 'getSingleLayoutRows' ) ) {
			return [ $this->row( self::SKIP, $label, __( 'Needs Classified Listing 6.0+ (Single Listing Layout builder).', 'slimming-plus' ) ) ];
		}

		$done    = get_option( self::OPTION_LAYOUTS, [] );
		$done    = is_array( $done ) ? array_map( 'strval', $done ) : [];
		$current = $form->single_layout;
		$active  = is_array( $current ) && ! empty( $current['settings']['active'] ) && $form->getSingleLayoutRows();
		if ( in_array( $slug, $done, true ) ) {
			if ( ! $active ) {
				return [ $this->row( self::KEEP, $label, __( 'Turned off or cleared by an admin; kept.', 'slimming-plus' ) ) ];
			}

			return array_merge(
				[ $this->row( self::OK, $label, __( 'Set (edit it in the form builder, Single Listing Layout).', 'slimming-plus' ) ) ],
				$this->layout_additions( $form, $slug, $label, $layout, $write )
			);
		}
		if ( $form->getSingleLayoutRows() ) {
			if ( $write ) {
				update_option( self::OPTION_LAYOUTS, array_values( array_unique( array_merge( $done, [ $slug ] ) ) ), false );
			}

			return [ $this->row( self::KEEP, $label, __( 'The form already has a layout built in the form builder; kept.', 'slimming-plus' ) ) ];
		}

		list( $single_layout, $missing ) = $this->build_layout( $slug, is_array( $form->fields ) ? $form->fields : [], $layout );
		if ( ! $single_layout ) {
			return [ $this->row( self::SKIP, $label, __( 'No usable layout fields.', 'slimming-plus' ) ) ];
		}
		$detail = __( 'Hero, about, services, credentials, gallery, coverage; actions, claim and contact at the side.', 'slimming-plus' );
		if ( $missing ) {
			/* translators: %s: comma-separated field names */
			$detail .= ' ' . sprintf( __( 'Not in the form (left out): %s.', 'slimming-plus' ), implode( ', ', $missing ) );
		}

		if ( $write ) {
			$form_id             = absint( $form->id );
			$form->single_layout = $single_layout;
			$form->update();
			$form_class = self::FORM_CLASS;
			$check      = $form_class::query()->find( $form_id );
			if ( ! $check || ! is_array( $check->single_layout ) || empty( $check->single_layout['rows'] ) ) {
				return [ $this->row( self::ERROR, $label, __( 'The layout could not be saved.', 'slimming-plus' ) ) ];
			}
			update_option( self::OPTION_LAYOUTS, array_values( array_unique( array_merge( $done, [ $slug ] ) ) ), false );
			// Sections that came later are part of this first write: never add them again.
			$this->mark_additions( $slug, array_keys( $this->addition_defs( $slug, $layout ) ) );
		}

		return [ $this->row( self::UPDATE, $label, $detail ) ];
	}

	/**
	 * Build a CL single_layout array from the data definition: field names → the form's field uuids,
	 * layout elements (allowlisted shortcodes / elements) get stable uuids. Rows go through CL's own
	 * sanitizer, like a save in the form builder.
	 *
	 * @param string $slug   Form slug.
	 * @param array  $fields The form's fields by uuid.
	 * @param array  $layout Layout definition.
	 *
	 * @return array{0:array, 1:string[]} single_layout (empty when nothing usable), missing field names.
	 */
	private function build_layout( $slug, array $fields, array $layout ) {
		$by_name = [];
		foreach ( $fields as $uuid => $field ) {
			if ( is_array( $field ) && ! empty( $field['name'] ) && ! isset( $by_name[ $field['name'] ] ) ) {
				$by_name[ (string) $field['name'] ] = (string) $uuid;
			}
		}
		$fields_class = self::FIELDS_CLASS;
		$sl_defaults  = (array) $fields_class::singleLayoutFields();
		$sl_fields    = [];
		$missing      = [];
		$used         = false;

		// One field reference → uuid (or '' when not usable).
		// Item lists for layout elements (e.g. listing_actions without Print), by element.
		$element_items = isset( $layout['element_items'] ) && is_array( $layout['element_items'] ) ? $layout['element_items'] : [];

		$resolve = function ( $ref ) use ( $slug, $by_name, $sl_defaults, $element_items, &$sl_fields, &$missing ) {
			$ref = is_string( $ref ) ? trim( $ref ) : '';
			if ( 0 === strpos( $ref, 'shortcode:' ) ) {
				$tag = sanitize_key( substr( $ref, 10 ) );
				if ( ! in_array( $tag, self::LAYOUT_SHORTCODES, true ) || empty( $sl_defaults['shortcode'] ) ) {
					return '';
				}
				$uuid               = $this->uuid( $slug, 'sl-' . $tag );
				$sl_fields[ $uuid ] = [
					'uuid'    => $uuid,
					'element' => 'shortcode',
					'value'   => '[' . $tag . ']',
				];

				return $uuid;
			}
			if ( 0 === strpos( $ref, 'element:' ) ) {
				$element = sanitize_key( substr( $ref, 8 ) );
				if ( ! in_array( $element, self::LAYOUT_ELEMENTS, true ) || empty( $sl_defaults[ $element ] ) || ! is_array( $sl_defaults[ $element ] ) ) {
					return '';
				}
				$uuid  = $this->uuid( $slug, 'sl-' . $element );
				$field = $sl_defaults[ $element ];
				unset( $field['editor'] );
				if ( isset( $element_items[ $element ] ) && isset( $field['items'] ) && is_array( $field['items'] ) ) {
					$field['items'] = $this->pick_items( $field['items'], (array) $element_items[ $element ] );
					if ( ! $field['items'] ) {
						return '';
					}
				}
				$field['uuid']      = $uuid;
				$field['element']   = $element;
				$sl_fields[ $uuid ] = $field;

				return $uuid;
			}
			$name = sanitize_key( $ref );
			if ( '' === $name ) {
				return '';
			}
			if ( ! isset( $by_name[ $name ] ) ) {
				$missing[] = $name;

				return '';
			}

			return $by_name[ $name ];
		};

		// A list of references → uuids.
		$uuids = static function ( $refs ) use ( $resolve ) {
			$out = [];
			foreach ( is_array( $refs ) ? $refs : [] as $ref ) {
				$uuid = $resolve( $ref );
				if ( '' !== $uuid && ! in_array( $uuid, $out, true ) ) {
					$out[] = $uuid;
				}
			}

			return $out;
		};

		$rows = [];
		foreach ( isset( $layout['rows'] ) ? (array) $layout['rows'] : [] as $r => $row_def ) {
			if ( ! is_array( $row_def ) ) {
				continue;
			}
			$row_key = isset( $row_def['key'] ) ? sanitize_key( (string) $row_def['key'] ) : 'row' . $r;
			// A row with 'sections' and no 'columns' is one full-width column.
			$columns = isset( $row_def['columns'] ) ? (array) $row_def['columns'] : [ [ 'key' => 'col', 'sections' => isset( $row_def['sections'] ) ? $row_def['sections'] : [] ] ];
			$row     = array_merge(
				$this->layout_props( $row_def, [ 'direction', 'direction_md', 'direction_sm', 'row_gap', 'column_gap', 'css_class' ] ),
				[
					'uuid'    => $this->uuid( $slug, 'sl-row-' . $row_key ),
					'columns' => [],
				]
			);
			foreach ( $columns as $c => $col_def ) {
				if ( ! is_array( $col_def ) ) {
					continue;
				}
				$col_key = $row_key . '-' . ( isset( $col_def['key'] ) ? sanitize_key( (string) $col_def['key'] ) : 'col' . $c );
				$column  = array_merge(
					$this->layout_props( $col_def, [ 'width', 'width_md', 'width_sm', 'row_gap', 'column_gap', 'css_class' ] ),
					[
						'uuid'      => $this->uuid( $slug, 'sl-col-' . $col_key ),
						'direction' => 'column',
						'sections'  => [],
					]
				);
				foreach ( isset( $col_def['sections'] ) ? (array) $col_def['sections'] : [] as $s => $sec_def ) {
					if ( ! is_array( $sec_def ) ) {
						continue;
					}
					$containers = [];
					$ctn_defs   = isset( $sec_def['containers'] ) ? (array) $sec_def['containers'] : [ [ 'fields' => isset( $sec_def['fields'] ) ? $sec_def['fields'] : [] ] ];
					foreach ( $ctn_defs as $ctn_def ) {
						$ids = is_array( $ctn_def ) ? $uuids( isset( $ctn_def['fields'] ) ? $ctn_def['fields'] : [] ) : [];
						if ( ! $ids ) {
							continue;
						}
						$containers[] = array_merge(
							$this->layout_props( $ctn_def, [ 'title', 'css_class' ] ),
							[ 'fields' => $ids ]
						);
					}
					if ( ! $containers ) {
						continue;
					}
					$sec_key               = $col_key . '-' . ( isset( $sec_def['key'] ) ? sanitize_key( (string) $sec_def['key'] ) : 's' . $s );
					$column['sections'][] = array_merge(
						[
							'uuid'      => $this->uuid( $slug, 'sl-sec-' . $sec_key ),
							'element'   => 'section',
							'title'     => '',
							'id'        => '',
							'icon'      => '',
							'css_class' => '',
						],
						$this->layout_props( $sec_def, [ 'title', 'id', 'css_class' ] ),
						[ 'containers' => $containers ]
					);
					$used = true;
				}
				if ( $column['sections'] ) {
					$row['columns'][] = $column;
				}
			}
			if ( $row['columns'] ) {
				$rows[] = $row;
			}
		}
		if ( ! $used ) {
			return [ [], array_values( array_unique( $missing ) ) ];
		}

		$sanitizer = self::LAYOUT_SANITIZER;
		$rows      = ( new $sanitizer( $rows, $fields ) )->get();

		return [
			[
				'rows'     => array_values( $rows ),
				'fields'   => $sl_fields ? $sl_fields : null,
				'settings' => [ 'active' => 1 ],
			],
			array_values( array_unique( $missing ) ),
		];
	}

	/**
	 * Keep only the listed item types of a CL layout element, in the listed order.
	 * Items are CL's defaults ([ 'type' => …, 'icon' => … ]) or plain keys (author_info).
	 * A list entry is a type ('share') or type => icon class ('report_abuse' => 'rtcl-icon-flag-empty').
	 *
	 * @param array $defaults CL default items.
	 * @param array $want     Wanted types.
	 *
	 * @return array
	 */
	private function pick_items( array $defaults, array $want ) {
		$out = [];
		foreach ( $want as $key => $value ) {
			$type = sanitize_key( (string) ( is_string( $key ) ? $key : $value ) );
			$icon = is_string( $key ) ? sanitize_html_class( (string) $value ) : '';
			foreach ( $defaults as $item ) {
				$item_type = is_array( $item ) ? ( isset( $item['type'] ) ? (string) $item['type'] : '' ) : (string) $item;
				if ( '' !== $type && $item_type === $type ) {
					if ( '' !== $icon && is_array( $item ) ) {
						$item['icon'] = [ 'class' => $icon ];
					}
					$out[] = $item;
					break;
				}
			}
		}

		return $out;
	}

	/**
	 * Sections marked 'since' in the data file (added after a layout may already have been written),
	 * keyed "form-slug|section-key", each with the one-section layout that builds it.
	 *
	 * @param string $slug   Form slug.
	 * @param array  $layout Layout definition.
	 *
	 * @return array<string, array{col_uuid:string, sec_uuid:string, position:int, layout:array}>
	 */
	private function addition_defs( $slug, array $layout ) {
		$out = [];
		foreach ( isset( $layout['rows'] ) ? (array) $layout['rows'] : [] as $r => $row_def ) {
			if ( ! is_array( $row_def ) ) {
				continue;
			}
			$row_key = isset( $row_def['key'] ) ? sanitize_key( (string) $row_def['key'] ) : 'row' . $r;
			$columns = isset( $row_def['columns'] ) ? (array) $row_def['columns'] : [ [ 'key' => 'col', 'sections' => isset( $row_def['sections'] ) ? $row_def['sections'] : [] ] ];
			foreach ( $columns as $c => $col_def ) {
				if ( ! is_array( $col_def ) ) {
					continue;
				}
				$col_key  = $row_key . '-' . ( isset( $col_def['key'] ) ? sanitize_key( (string) $col_def['key'] ) : 'col' . $c );
				$sections = isset( $col_def['sections'] ) ? array_values( (array) $col_def['sections'] ) : [];
				foreach ( $sections as $s => $sec_def ) {
					if ( ! is_array( $sec_def ) || empty( $sec_def['since'] ) || empty( $sec_def['key'] ) ) {
						continue;
					}
					$sec_key = sanitize_key( (string) $sec_def['key'] );
					// Same keys as the full layout, so the uuids match build_layout().
					$one_col             = array_merge( $col_def, [ 'sections' => [ $sec_def ] ] );
					$one_row             = array_merge( $row_def, [ 'columns' => [ $one_col ] ] );
					unset( $one_row['sections'] );
					$out[ $slug . '|' . $sec_key ] = [
						'col_uuid' => $this->uuid( $slug, 'sl-col-' . $col_key ),
						'sec_uuid' => $this->uuid( $slug, 'sl-sec-' . $col_key . '-' . $sec_key ),
						'position' => (int) $s,
						'layout'   => [
							'rows'          => [ $one_row ],
							'element_items' => isset( $layout['element_items'] ) ? $layout['element_items'] : [],
						],
					];
				}
			}
		}

		return $out;
	}

	/**
	 * @param string   $slug Form slug (unused; keys carry it).
	 * @param string[] $keys "form-slug|section-key" entries.
	 *
	 * @return void
	 */
	private function mark_additions( $slug, array $keys ) {
		if ( ! $keys ) {
			return;
		}
		$adds = get_option( self::OPTION_LAYOUT_ADDS, [] );
		$adds = is_array( $adds ) ? array_map( 'strval', $adds ) : [];
		update_option( self::OPTION_LAYOUT_ADDS, array_values( array_unique( array_merge( $adds, $keys ) ) ), false );
	}

	/**
	 * Add sections that came after the first write (marked 'since' in the data file) to a layout
	 * this step wrote earlier, once each. Goes into the same column at the data file's position;
	 * a column the admin removed, or a section already there, is left alone. After that the
	 * section belongs to the admin like the rest of the layout (removed → stays removed).
	 *
	 * @param object $form   CL form model.
	 * @param string $slug   Form slug.
	 * @param string $label  Row label (with the layout part).
	 * @param array  $layout Layout definition.
	 * @param bool   $write  Save (true) or dry run (false).
	 *
	 * @return array Rows.
	 */
	private function layout_additions( $form, $slug, $label, array $layout, $write ) {
		$defs = $this->addition_defs( $slug, $layout );
		if ( ! $defs ) {
			return [];
		}
		$adds    = get_option( self::OPTION_LAYOUT_ADDS, [] );
		$adds    = is_array( $adds ) ? array_map( 'strval', $adds ) : [];
		$current = is_array( $form->single_layout ) ? $form->single_layout : [];
		$rows    = isset( $current['rows'] ) && is_array( $current['rows'] ) ? $current['rows'] : [];
		$fields  = is_array( $form->fields ) ? $form->fields : [];
		$out     = [];
		$changed = false;
		$marks   = [];

		foreach ( $defs as $key => $def ) {
			$sec_label = $label . ' › ' . substr( $key, strlen( $slug ) + 1 );
			if ( in_array( $key, $adds, true ) ) {
				continue;
			}
			// Where is the column, and is the section already in the layout?
			$at    = null;
			$there = false;
			foreach ( $rows as $ri => $row ) {
				foreach ( isset( $row['columns'] ) && is_array( $row['columns'] ) ? $row['columns'] : [] as $ci => $col ) {
					if ( isset( $col['uuid'] ) && $col['uuid'] === $def['col_uuid'] ) {
						$at = [ $ri, $ci ];
					}
					foreach ( isset( $col['sections'] ) && is_array( $col['sections'] ) ? $col['sections'] : [] as $sec ) {
						if ( isset( $sec['uuid'] ) && $sec['uuid'] === $def['sec_uuid'] ) {
							$there = true;
						}
					}
				}
			}
			if ( $there ) {
				$marks[] = $key;
				$out[]   = $this->row( self::OK, $sec_label, __( 'Already in the layout.', 'slimming-plus' ) );
				continue;
			}
			if ( null === $at ) {
				$out[] = $this->row( self::SKIP, $sec_label, __( 'Its column is no longer in the layout: add it in the form builder if needed.', 'slimming-plus' ) );
				continue;
			}
			list( $built ) = $this->build_layout( $slug, $fields, $def['layout'] );
			$new_sec       = isset( $built['rows'][0]['columns'][0]['sections'][0] ) ? $built['rows'][0]['columns'][0]['sections'][0] : null;
			if ( ! is_array( $new_sec ) ) {
				$out[] = $this->row( self::SKIP, $sec_label, __( 'No usable layout fields.', 'slimming-plus' ) );
				continue;
			}
			list( $ri, $ci ) = $at;
			$sections        = isset( $rows[ $ri ]['columns'][ $ci ]['sections'] ) && is_array( $rows[ $ri ]['columns'][ $ci ]['sections'] ) ? array_values( $rows[ $ri ]['columns'][ $ci ]['sections'] ) : [];
			array_splice( $sections, min( $def['position'], count( $sections ) ), 0, [ $new_sec ] );
			$rows[ $ri ]['columns'][ $ci ]['sections'] = $sections;
			$sl_fields = isset( $current['fields'] ) && is_array( $current['fields'] ) ? $current['fields'] : [];
			foreach ( isset( $built['fields'] ) && is_array( $built['fields'] ) ? $built['fields'] : [] as $uuid => $field ) {
				if ( ! isset( $sl_fields[ $uuid ] ) ) {
					$sl_fields[ $uuid ] = $field;
				}
			}
			$current['fields'] = $sl_fields;
			$changed           = true;
			$marks[]           = $key;
			$out[]             = $this->row( self::UPDATE, $sec_label, __( 'Add the section to the layout.', 'slimming-plus' ) );
		}

		if ( $write ) {
			if ( $changed ) {
				$sanitizer       = self::LAYOUT_SANITIZER;
				$current['rows'] = array_values( ( new $sanitizer( $rows, $fields ) )->get() );
				$form_id         = absint( $form->id );
				$form->single_layout = $current;
				$form->update();
				$form_class = self::FORM_CLASS;
				$check      = $form_class::query()->find( $form_id );
				if ( ! $check || ! is_array( $check->single_layout ) || empty( $check->single_layout['rows'] ) ) {
					return [ $this->row( self::ERROR, $label, __( 'The layout could not be saved.', 'slimming-plus' ) ) ];
				}
			}
			$this->mark_additions( $slug, $marks );
		}

		return $out;
	}

	/**
	 * Allowed layout properties of a row/column/section/container from the data file (CL's sanitizer re-checks them).
	 *
	 * @param array    $def  Definition.
	 * @param string[] $keys Allowed keys.
	 *
	 * @return array
	 */
	private function layout_props( array $def, array $keys ) {
		$out = [];
		foreach ( $keys as $key ) {
			if ( ! isset( $def[ $key ] ) || '' === $def[ $key ] ) {
				continue;
			}
			if ( in_array( $key, [ 'width', 'width_md', 'width_sm', 'row_gap', 'column_gap' ], true ) ) {
				$out[ $key ] = max( 0, min( 'row_gap' === $key || 'column_gap' === $key ? 200 : 100, absint( $def[ $key ] ) ) );
			} elseif ( in_array( $key, [ 'direction', 'direction_md', 'direction_sm' ], true ) ) {
				$value = sanitize_key( (string) $def[ $key ] );
				if ( in_array( $value, [ 'row', 'column' ], true ) ) {
					$out[ $key ] = $value;
				}
			} elseif ( 'css_class' === $key ) {
				$out[ $key ] = implode( ' ', array_filter( array_map( 'sanitize_html_class', explode( ' ', (string) $def[ $key ] ) ) ) );
			} elseif ( 'id' === $key ) {
				$out[ $key ] = sanitize_html_class( (string) $def[ $key ] );
			} else {
				$out[ $key ] = $this->text( $def[ $key ] );
			}
		}

		return $out;
	}

	/**
	 * Is CL Store's "Paid membership only" field gate loaded (with the CL free lock filter)?
	 *
	 * @return bool
	 */
	private function gate_available() {
		return class_exists( self::GATE_CLASS ) && method_exists( self::HELPER_CLASS, 'isFieldLocked' );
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
