<?php
/**
 * Setup step: CL Ajax filter form + its widget in the Listing archive sidebar (data/ajax-filter.php).
 *
 * The filter form is matched by its id in rtcl_filter_settings and created only when missing; an
 * existing form only gets the one-time `changes` of the data file, each applied once and only while the
 * setting still has the value this step gave it. The widget is added only to an empty sidebar. What this step
 * created is remembered (option spd_setup_ajax_filter), so a form or widget an admin removed is
 * not added again.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class AjaxFilterStep extends Step {

	/** Option: [ 'filter' => filter id, 'widget' => widget instance id, 'changes' => ids of handled changes ]. */
	const OPTION_DONE = 'spd_setup_ajax_filter';

	const OPTIONS_CLASS = '\Rtcl\Resources\Options';
	const WIDGET_BASE   = 'rtcl-widget-ajax-filter';
	const MAX_ITEMS     = 20;
	const MAX_LEN       = 190;

	/**
	 * @return string
	 */
	public function id() {
		return 'ajax-filter';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Archive filter (Ajax filter + sidebar widget)', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		$class = self::OPTIONS_CLASS;
		if ( ! class_exists( $class ) || ! method_exists( $class, 'filterFormItems' ) || ! class_exists( '\Rtcl\Widgets\AjaxFilter' ) ) {
			return __( 'Needs Classified Listing (Ajax filter).', 'slimming-plus' );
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
	 * @param bool $write Save (true) or dry run (false).
	 *
	 * @return array Rows.
	 */
	private function process( $write ) {
		$data = $this->data( 'ajax-filter' );
		$def  = $this->validate( $data );
		if ( is_string( $def ) ) {
			return [ $this->row( self::SKIP, $this->label(), $def ) ];
		}

		$rows = $def['skipped'];
		$done = get_option( self::OPTION_DONE, [] );
		$done = is_array( $done ) ? $done : [];

		/* translators: %s: filter form name */
		$filter_label = sprintf( __( 'Filter form: %s', 'slimming-plus' ), $def['name'] );
		$filters      = get_option( 'rtcl_filter_settings', [] );
		$filters      = is_array( $filters ) ? $filters : [];
		$have_filter  = false;

		if ( isset( $filters[ $def['id'] ] ) ) {
			$have_filter = true;
			if ( $write && ( $done['filter'] ?? '' ) !== $def['id'] ) {
				$done['filter'] = $def['id'];
				update_option( self::OPTION_DONE, $done, false );
			}
			$rows[] = $this->row( self::OK, $filter_label, __( 'Exists; left as it is (edit it in Settings › Ajax Filter).', 'slimming-plus' ) );
			$rows   = array_merge( $rows, $this->changes( $def, $filters, $done, $write ) );
		} elseif ( ( $done['filter'] ?? '' ) === $def['id'] ) {
			$rows[] = $this->row( self::KEEP, $filter_label, __( 'Deleted by an admin; not created again.', 'slimming-plus' ) );
		} elseif ( ! $def['items'] ) {
			$rows[] = $this->row( self::SKIP, $filter_label, __( 'No usable filter items.', 'slimming-plus' ) );
		} else {
			if ( $write ) {
				$filters[ $def['id'] ] = [
					'name'  => $def['name'],
					'items' => $def['items'],
				];
				update_option( 'rtcl_filter_settings', $filters );
				$check = get_option( 'rtcl_filter_settings', [] );
				if ( ! is_array( $check ) || ! isset( $check[ $def['id'] ] ) ) {
					return [ $this->row( self::ERROR, $filter_label, __( 'The filter form could not be saved.', 'slimming-plus' ) ) ];
				}
				$done['filter']  = $def['id'];
				$done['changes'] = array_keys( $def['changes'] ); // A new form already has them.
				update_option( self::OPTION_DONE, $done, false );
			}
			$have_filter = true;
			$rows[]      = $this->row(
				self::CREATE,
				$filter_label,
				implode( ', ', array_column( $def['items'], 'title' ) )
			);
		}

		$rows[] = $this->widget( $def, $done, $have_filter, $write );

		return $rows;
	}

	/**
	 * One-time changes to the existing form. A setting an admin changed, before or after, is kept.
	 *
	 * @param array $def     Clean definition.
	 * @param array $filters Saved filter forms.
	 * @param array $done    Tracking option value, updated.
	 * @param bool  $write   Save (true) or dry run (false).
	 *
	 * @return array Rows.
	 */
	private function changes( array $def, array $filters, array &$done, $write ) {
		$handled = isset( $done['changes'] ) && is_array( $done['changes'] ) ? $done['changes'] : [];
		$items   = isset( $filters[ $def['id'] ]['items'] ) && is_array( $filters[ $def['id'] ]['items'] ) ? $filters[ $def['id'] ]['items'] : [];
		$rows    = [];
		$dirty   = false;

		foreach ( $def['changes'] as $change_id => $change ) {
			if ( in_array( $change_id, $handled, true ) ) {
				continue;
			}
			$handled[] = $change_id;
			/* translators: %s: filter item id */
			$label = sprintf( __( 'Filter item: %s', 'slimming-plus' ), $change['item'] );
			$row   = $this->row( self::KEEP, $label, __( 'Changed by an admin; left as it is.', 'slimming-plus' ) );
			foreach ( $items as $index => $item ) {
				if ( ! is_array( $item ) || ( $item['id'] ?? '' ) !== $change['item'] ) {
					continue;
				}
				if ( ( $item[ $change['key'] ] ?? '' ) === $change['from'] ) {
					$items[ $index ][ $change['key'] ] = $change['to'];
					$dirty                             = true;
					$row                               = $this->row( self::UPDATE, $label, $change['key'] . ': ' . $change['from'] . ' → ' . $change['to'] );
				}
				break;
			}
			$rows[] = $row;
		}

		if ( $write && $rows ) {
			if ( $dirty ) {
				$filters[ $def['id'] ]['items'] = $items;
				update_option( 'rtcl_filter_settings', $filters );
				$check = get_option( 'rtcl_filter_settings', [] );
				if ( ! is_array( $check ) || ( $check[ $def['id'] ]['items'] ?? null ) !== $items ) {
					return [ $this->row( self::ERROR, $def['name'], __( 'The filter form could not be saved.', 'slimming-plus' ) ) ];
				}
			}
			$done['changes'] = $handled;
			update_option( self::OPTION_DONE, $done, false );
		}

		return $rows;
	}

	/**
	 * Add the Ajax filter widget to the archive sidebar, once, and only when that sidebar is empty.
	 *
	 * @param array $def         Clean definition.
	 * @param array $done        Tracking option value.
	 * @param bool  $have_filter The filter form exists (or is created in this run).
	 * @param bool  $write       Save (true) or dry run (false).
	 *
	 * @return array Row.
	 */
	private function widget( array $def, array $done, $have_filter, $write ) {
		/* translators: %s: sidebar id */
		$label    = sprintf( __( 'Widget in sidebar: %s', 'slimming-plus' ), $def['sidebar'] );
		$sidebars = get_option( 'sidebars_widgets', [] );
		$sidebars = is_array( $sidebars ) ? $sidebars : [];

		if ( ! empty( $done['widget'] ) ) {
			foreach ( $sidebars as $sidebar_id => $widgets ) {
				if ( 'wp_inactive_widgets' !== $sidebar_id && is_array( $widgets ) && in_array( $done['widget'], $widgets, true ) ) {
					return $this->row( self::OK, $label, __( 'Placed; left as it is (Appearance › Widgets).', 'slimming-plus' ) );
				}
			}

			return $this->row( self::KEEP, $label, __( 'Removed by an admin; not added again.', 'slimming-plus' ) );
		}
		if ( ! empty( $sidebars[ $def['sidebar'] ] ) ) {
			return $this->row( self::KEEP, $label, __( 'The sidebar already has widgets; not changed.', 'slimming-plus' ) );
		}
		if ( ! $have_filter ) {
			return $this->row( self::SKIP, $label, __( 'No filter form to show.', 'slimming-plus' ) );
		}

		if ( $write ) {
			$option    = 'widget_' . self::WIDGET_BASE;
			$instances = get_option( $option, [] );
			$instances = is_array( $instances ) ? $instances : [];
			$numbers   = array_filter( array_keys( $instances ), 'is_int' );
			$number    = max( 1, $numbers ? max( $numbers ) : 0 ) + 1; // WordPress numbers multi-widgets from 2.

			$instances[ $number ]       = [
				'title'     => $def['title'],
				'filter_id' => $def['id'],
			];
			$instances['_multiwidget'] = 1;
			update_option( $option, $instances );

			$widget_id                   = self::WIDGET_BASE . '-' . $number;
			$sidebars[ $def['sidebar'] ] = [ $widget_id ];
			update_option( 'sidebars_widgets', $sidebars );

			$done['widget'] = $widget_id;
			update_option( self::OPTION_DONE, $done, false );
		}

		/* translators: %s: widget title */
		return $this->row( self::CREATE, $label, sprintf( __( '"%s" Ajax filter widget', 'slimming-plus' ), $def['title'] ) );
	}

	/**
	 * Check the data file and keep only what CL accepts.
	 *
	 * @param array $data Raw data.
	 *
	 * @return array|string Clean definition, or an error message.
	 */
	private function validate( array $data ) {
		$filter = isset( $data['filter'] ) && is_array( $data['filter'] ) ? $data['filter'] : [];
		$widget = isset( $data['widget'] ) && is_array( $data['widget'] ) ? $data['widget'] : [];
		$id     = isset( $filter['id'] ) ? sanitize_key( (string) $filter['id'] ) : '';
		$name   = isset( $filter['name'] ) ? $this->text( $filter['name'] ) : '';
		$side   = isset( $widget['sidebar'] ) ? sanitize_key( (string) $widget['sidebar'] ) : '';
		if ( '' === $id || '' === $name || '' === $side ) {
			return __( 'The data file needs a filter id, a filter name and a sidebar.', 'slimming-plus' );
		}

		$options_class = self::OPTIONS_CLASS;
		$catalogue     = $options_class::filterFormItems();
		$catalogue     = is_array( $catalogue ) ? $catalogue : [];
		$items         = [];
		$skipped       = [];
		$seen          = [];

		foreach ( array_slice( isset( $filter['items'] ) ? (array) $filter['items'] : [], 0, self::MAX_ITEMS ) as $raw ) {
			$item_id = is_array( $raw ) && isset( $raw['id'] ) ? sanitize_key( (string) $raw['id'] ) : '';
			if ( '' === $item_id || isset( $seen[ $item_id ] ) ) {
				continue;
			}
			$seen[ $item_id ] = true;
			if ( empty( $catalogue[ $item_id ] ) || ! is_array( $catalogue[ $item_id ] ) ) {
				/* translators: %s: filter item id */
				$skipped[] = $this->row( self::SKIP, sprintf( __( 'Filter item: %s', 'slimming-plus' ), $item_id ), __( 'Not available on this site (CL Pro needed for custom fields).', 'slimming-plus' ) );
				continue;
			}
			$item = [ 'id' => $item_id ];
			foreach ( ( isset( $catalogue[ $item_id ]['fields'] ) ? (array) $catalogue[ $item_id ]['fields'] : [] ) as $field ) {
				$key = is_array( $field ) && isset( $field['id'] ) ? (string) $field['id'] : '';
				if ( '' === $key || ! array_key_exists( $key, $raw ) ) {
					continue;
				}
				$value = $this->field_value( $raw[ $key ], $field );
				if ( null !== $value ) {
					$item[ $key ] = $value;
				}
			}
			if ( empty( $item['title'] ) ) {
				$item['title'] = $this->text( $catalogue[ $item_id ]['label'] ?? $item_id );
			}
			$items[] = $item;
		}

		$changes = [];
		foreach ( isset( $data['changes'] ) ? (array) $data['changes'] : [] as $change_id => $raw ) {
			$item_id = is_array( $raw ) && isset( $raw['item'] ) ? sanitize_key( (string) $raw['item'] ) : '';
			foreach ( ( isset( $catalogue[ $item_id ]['fields'] ) ? (array) $catalogue[ $item_id ]['fields'] : [] ) as $field ) {
				if ( ! is_array( $field ) || ! isset( $field['id'], $raw['key'], $raw['from'], $raw['to'] ) || $field['id'] !== $raw['key'] ) {
					continue;
				}
				$from = $this->field_value( $raw['from'], $field );
				$to   = $this->field_value( $raw['to'], $field );
				if ( null !== $from && null !== $to ) {
					$changes[ sanitize_key( (string) $change_id ) ] = [
						'item' => $item_id,
						'key'  => (string) $field['id'],
						'from' => $from,
						'to'   => $to,
					];
				}
			}
		}

		return [
			'id'      => $id,
			'name'    => $name,
			'items'   => $items,
			'changes' => $changes,
			'skipped' => $skipped,
			'sidebar' => $side,
			'title'   => isset( $widget['title'] ) ? $this->text( wp_strip_all_tags( (string) $widget['title'] ) ) : '',
		];
	}

	/**
	 * One item setting, typed like CL's filter builder saves it. Unsupported types → null (left out).
	 *
	 * @param mixed $value Raw value.
	 * @param array $field CL field definition.
	 *
	 * @return mixed|null
	 */
	private function field_value( $value, array $field ) {
		$type = isset( $field['type'] ) ? (string) $field['type'] : 'text';
		switch ( $type ) {
			case 'text':
				$text = $this->text( $value );
				return '' === $text ? null : $text;
			case 'switch':
				return empty( $value ) ? null : 1;
			case 'number':
				return is_numeric( $value ) ? (int) $value : null;
			case 'select':
				$value   = is_scalar( $value ) ? (string) $value : '';
				$options = isset( $field['options'] ) && is_array( $field['options'] ) ? array_map( 'strval', array_keys( $field['options'] ) ) : [];
				return in_array( $value, $options, true ) ? $value : null;
			default:
				return null; // terms_select, checkbox, cf_fields_order: set them in the builder.
		}
	}

	/**
	 * @param mixed $value Raw text.
	 *
	 * @return string
	 */
	private function text( $value ) {
		$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';

		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::MAX_LEN ) : substr( $value, 0, self::MAX_LEN );
	}
}
