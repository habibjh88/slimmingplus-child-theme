<?php
/**
 * Slimming Plus branding and limits for Classified Listing e-mails (R13).
 *
 * - Header logo: when CL's own "Header Image" setting is empty, use the logo set in the
 *   BuddyBoss Customizer, so the e-mails follow the site logo without a stored copy.
 * - Enquiry form: length limits on top of CL's own required-field checks.
 *
 * Colours, footer text, subject and heading are setup data (data/cl-settings.php);
 * the layout is in the child theme templates `classified-listing/emails/`. Code only.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class Emails {

	/** Longest values the enquiry form accepts (characters). */
	const MAX_NAME    = 100;
	const MAX_PHONE   = 30;
	const MAX_MESSAGE = 5000;

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'rtcl_email_header_image_url', [ __CLASS__, 'header_image_url' ], 10, 1 );
		add_action( 'rtcl_listing_seller_contact_form_validation', [ __CLASS__, 'validate_enquiry' ], 20, 2 );
	}

	/**
	 * BuddyBoss logo as the e-mail header image when CL has none.
	 *
	 * @param mixed $url Image URL from CL settings, or empty.
	 *
	 * @return mixed
	 */
	public static function header_image_url( $url ) {
		if ( ! empty( $url ) ) {
			return $url;
		}

		/**
		 * Use the BuddyBoss Customizer logo in e-mails when CL has no header image. Default true.
		 *
		 * @param bool $use Use it.
		 */
		if ( ! apply_filters( 'spd_email_use_site_logo', true ) ) {
			return $url;
		}

		$options = get_option( 'buddyboss_theme_options', [] );
		$logo_id = is_array( $options ) && isset( $options['logo']['id'] ) ? absint( $options['logo']['id'] ) : 0;
		if ( ! $logo_id || ! wp_attachment_is_image( $logo_id ) ) {
			return $url;
		}

		// Medium size: the template shows it at 200 px wide; the full file is 1000+ px.
		$logo = wp_get_attachment_image_url( $logo_id, 'medium' );

		return $logo ? $logo : $url;
	}

	/**
	 * Length limits for the listing enquiry form. CL already requires name, a valid
	 * e-mail and a message (ActionHooks::seller_form_validation).
	 *
	 * @param \WP_Error $error Errors so far.
	 * @param array     $data  Sanitised form data.
	 *
	 * @return void
	 */
	public static function validate_enquiry( $error, $data ) {
		if ( ! is_wp_error( $error ) || ! is_array( $data ) ) {
			return;
		}

		$too_long = self::length( $data, 'name' ) > self::MAX_NAME
			|| self::length( $data, 'phone' ) > self::MAX_PHONE
			|| self::length( $data, 'message' ) > self::MAX_MESSAGE;

		if ( $too_long ) {
			/* translators: %d: maximum message length. */
			$error->add( 'spd_enquiry_too_long', sprintf( esc_html__( 'Please keep your name short and your message under %d characters.', 'slimming-plus' ), self::MAX_MESSAGE ) );
		}
	}

	/**
	 * Visible length of one form value (tags from CL's nl2br/kses not counted).
	 *
	 * @param array  $data Form data.
	 * @param string $key  Field.
	 *
	 * @return int
	 */
	private static function length( array $data, $key ) {
		if ( ! isset( $data[ $key ] ) || ! is_scalar( $data[ $key ] ) ) {
			return 0;
		}
		$value = wp_strip_all_tags( (string) $data[ $key ] );

		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	}
}
