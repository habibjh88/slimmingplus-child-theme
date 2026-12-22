<?php
/**
 * Server-side limits for our Elementor Pro Forms: the Partnerships page enquiry form (R17,
 * elementor-templates/partnerships.json) and the landing page's "Request to join" form
 * (Phase 9, elementor-templates/landing.json).
 *
 * The forms are found by their Form ID setting (FORM_ID, FORM_JOIN), so other Elementor forms
 * on the site are not touched. Elementor Pro already
 * checks required fields, the e-mail format and the honeypot field; this adds:
 * - a rate limit per visitor IP (every attempt counts, also invalid ones);
 * - a maximum length per field.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Elementor;

defined( 'ABSPATH' ) || exit;

final class EnquiryForm {

	/** Form ID setting of the enquiry form (Elementor → Form → Additional options). */
	const FORM_ID = 'spd-partnership-enquiry';

	/** Form ID setting of the landing page's community "Request to join" form. */
	const FORM_JOIN = 'spd-join-request';

	/** Attempts per IP per hour. */
	const RATE_LIMIT = 5;

	/** Longest value accepted per field type (characters); other types: MAX_DEFAULT. */
	const MAX_LENGTH = [
		'textarea' => 3000,
		'email'    => 254,
		'tel'      => 40,
	];

	const MAX_DEFAULT = 200;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'elementor_pro/forms/validation', [ __CLASS__, 'validate' ], 10, 2 );
	}

	/**
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       Submitted form.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Response handler.
	 *
	 * @return void
	 */
	public static function validate( $record, $ajax_handler ) {
		if ( ! is_object( $record ) || ! method_exists( $record, 'get_form_settings' ) || ! is_object( $ajax_handler )
			|| ! method_exists( $ajax_handler, 'add_error_message' ) ) {
			return;
		}
		$form = (string) $record->get_form_settings( 'form_id' );
		if ( self::FORM_ID !== $form && self::FORM_JOIN !== $form ) {
			return;
		}

		if ( ! self::rate_ok( $form ) ) {
			$ajax_handler->add_error_message(
				self::FORM_JOIN === $form
					? __( 'Too many requests from your connection. Please try again later.', 'slimming-plus' )
					: __( 'Too many enquiries from your connection. Please try again later.', 'slimming-plus' )
			);

			return;
		}

		$fields = method_exists( $record, 'get' ) ? $record->get( 'fields' ) : [];
		foreach ( is_array( $fields ) ? $fields : [] as $id => $field ) {
			$type  = isset( $field['type'] ) ? (string) $field['type'] : '';
			$value = isset( $field['value'] ) && is_scalar( $field['value'] ) ? (string) $field['value'] : '';
			$max   = isset( self::MAX_LENGTH[ $type ] ) ? self::MAX_LENGTH[ $type ] : self::MAX_DEFAULT;
			if ( mb_strlen( $value ) > $max ) {
				/* translators: %d: maximum number of characters */
				$ajax_handler->add_error( $id, sprintf( __( 'Please keep this to %d characters or fewer.', 'slimming-plus' ), $max ) );
			}
		}
	}

	/**
	 * Count this attempt; false when the IP is over the limit (counted per form).
	 *
	 * @param string $form Form ID setting (FORM_ID or FORM_JOIN).
	 *
	 * @return bool
	 */
	private static function rate_ok( $form ) {
		if ( self::FORM_JOIN === $form ) {
			/**
			 * Community "Request to join" submissions allowed per visitor IP per hour (0 = no limit).
			 *
			 * @param int $limit Default 5.
			 */
			$limit  = absint( apply_filters( 'spd_join_request_rate_limit', self::RATE_LIMIT ) );
			$prefix = 'spd_joinreq_ip_';
		} else {
			/**
			 * Partnership enquiries allowed per visitor IP per hour (0 = no limit).
			 *
			 * @param int $limit Default 5.
			 */
			$limit  = absint( apply_filters( 'spd_partnership_enquiry_rate_limit', self::RATE_LIMIT ) );
			$prefix = 'spd_enquiry_ip_';
		}
		$key   = $prefix . substr( hash_hmac( 'sha256', self::client_ip(), wp_salt( 'nonce' ) ), 0, 32 );
		$count = absint( get_transient( $key ) );
		if ( $limit && $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Visitor IP (REMOTE_ADDR only: forwarded headers can be faked).
	 *
	 * @return string
	 */
	private static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/** This filter is documented in src/Users/ProfessionalJoin.php */
		$ip = (string) apply_filters( 'spd_professional_join_client_ip', $ip );

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
	}
}
