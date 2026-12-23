<?php
/**
 * Listing form: a section whose fields are all locked for this user (paid-plan fields, CL
 * `rtcl_fb_field_locked`) no longer shows an empty heading.
 *
 * CL's frontend form hides locked fields but still prints the section title ("Full profile" for a
 * free professional). Here the copy of the form sent to the browser (`rtcl_localize_fb_params`)
 * gets a display-only note in such a section: "Upgrade your listing to add: …" with the plan link
 * from UpgradeCta. When no upgrade is on offer (UpgradeCta::data() false: staff, payments off…),
 * the empty section is left out instead.
 *
 * Display only: the stored form is not changed and saving still uses the stored form, so the
 * note field is never validated or saved. Text is escaped here and run through DOMPurify by CL.
 *
 * Needs: Classified Listing 6.3.3.1+ (locked flag on fields; without it nothing changes).
 * Off switch: add_filter( 'spd_locked_section_note', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class LockedSectionNote {

	/** Prefix of the display-only note field id. */
	const NOTE_PREFIX = 'spd_locked_note_';

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'rtcl_localize_fb_params', [ __CLASS__, 'filter_params' ], 20 );
	}

	/**
	 * @param mixed $params Frontend form builder params.
	 *
	 * @return mixed
	 */
	public static function filter_params( $params ) {
		if ( ! is_array( $params ) || is_admin() || ! is_user_logged_in() || ! apply_filters( 'spd_locked_section_note', true ) ) {
			return $params;
		}
		$cta = UpgradeCta::data( get_current_user_id() );
		$url = is_array( $cta ) && ! empty( $cta['url'] ) ? (string) $cta['url'] : '';

		if ( ! empty( $params['form'] ) && is_array( $params['form'] ) ) {
			$params['form'] = self::filter_form( $params['form'], $url );
		}
		if ( ! empty( $params['forms'] ) && is_array( $params['forms'] ) ) {
			foreach ( $params['forms'] as $i => $form ) {
				if ( is_array( $form ) ) {
					$params['forms'][ $i ] = self::filter_form( $form, $url );
				}
			}
		}

		return $params;
	}

	/**
	 * @param array  $form Form array (Form::toArray() shape: fields by uuid, sections → containers → field uuids).
	 * @param string $url  Upgrade link, '' when no upgrade is on offer.
	 *
	 * @return array
	 */
	private static function filter_form( array $form, $url ) {
		if ( empty( $form['sections'] ) || ! is_array( $form['sections'] ) || empty( $form['fields'] ) || ! is_array( $form['fields'] ) ) {
			return $form;
		}
		$sections = [];
		foreach ( $form['sections'] as $section ) {
			$labels = is_array( $section ) ? self::locked_labels( $section, $form['fields'] ) : null;
			if ( null === $labels ) {
				$sections[] = $section; // Not fully locked: as it was.
				continue;
			}
			if ( '' === $url ) {
				continue; // Nothing the user can do: leave the empty section out.
			}
			$uuid                     = self::NOTE_PREFIX . sanitize_key( (string) ( $section['uuid'] ?? count( $sections ) ) );
			$form['fields'][ $uuid ]  = [
				'element'    => 'custom_html',
				'uuid'       => $uuid,
				'id'         => $uuid,
				'html_codes' => self::note_html( $labels, $url ),
				'logics'     => '',
				'css_class'  => 'spd-locked-note',
			];
			$section['containers'][0]['fields'][] = $uuid;
			$sections[]                           = $section;
		}
		$form['sections'] = $sections;
		if ( '' !== $url ) {
			if ( ! wp_style_is( 'spd-upgrade-cta', 'registered' ) ) {
				UpgradeCta::register_assets();
			}
			wp_enqueue_style( 'spd-upgrade-cta' );
		}

		return $form;
	}

	/**
	 * Labels of a section's fields when every one of them is locked, else null.
	 *
	 * @param array $section Section.
	 * @param array $fields  Form fields by uuid.
	 *
	 * @return string[]|null
	 */
	private static function locked_labels( array $section, array $fields ) {
		if ( empty( $section['containers'] ) || ! is_array( $section['containers'] ) ) {
			return null;
		}
		$labels = [];
		$count  = 0;
		foreach ( $section['containers'] as $container ) {
			foreach ( (array) ( $container['fields'] ?? [] ) as $uuid ) {
				$field = is_scalar( $uuid ) && isset( $fields[ $uuid ] ) && is_array( $fields[ $uuid ] ) ? $fields[ $uuid ] : null;
				if ( ! $field ) {
					continue;
				}
				++$count;
				if ( empty( $field['locked'] ) ) {
					return null;
				}
				$label = trim( wp_strip_all_tags( (string) ( $field['label'] ?? '' ) ) );
				if ( '' !== $label ) {
					$labels[] = $label;
				}
			}
		}

		return $count ? array_values( array_unique( $labels ) ) : null;
	}

	/**
	 * @param string[] $labels Locked field labels.
	 * @param string   $url    Upgrade link.
	 *
	 * @return string
	 */
	private static function note_html( array $labels, $url ) {
		$items = '';
		foreach ( $labels as $label ) {
			$items .= '<li>' . esc_html( $label ) . '</li>';
		}

		return '<div class="spd-upgrade"><div class="spd-upgrade__body">'
			. '<p class="spd-upgrade__text">' . esc_html__( 'Upgrade your listing to add these details:', 'slimming-plus' ) . '</p>'
			. ( $items ? '<ul class="spd-upgrade__list">' . $items . '</ul>' : '' )
			. '</div><p class="spd-upgrade__action"><a class="button spd-upgrade__button" href="' . esc_url( $url ) . '">'
			. esc_html__( 'See plans', 'slimming-plus' ) . '</a></p></div>';
	}
}
