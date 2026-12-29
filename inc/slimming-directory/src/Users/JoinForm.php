<?php
/**
 * Shared parts of the two public sign-up forms (ProfessionalJoin, CommunityJoin): attempt limits,
 * bot checks, clean input, a safe login name and a safe role.
 *
 * The class that uses it defines: RATE_PREFIX (transient prefix), RATE_FILTER (filter name for the
 * limits), MIN_SECONDS and LOGIN_FALLBACK.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

trait JoinForm {

	/**
	 * Count one attempt; false when the limit is reached.
	 *
	 * @param string $bucket Bucket name.
	 * @param string $id     Value counted (IP, e-mail); stored only as a keyed hash.
	 * @param int    $limit  Attempts allowed.
	 * @param int    $window Seconds.
	 *
	 * @return bool
	 */
	private static function rate_ok( $bucket, $id, $limit, $window ) {
		/**
		 * Attempts allowed per bucket: "spd_professional_join_rate_limit" (ip: per hour, email: per
		 * day) and "spd_community_join_rate_limit" (ip and confirm: per hour, email: per day).
		 *
		 * @param int    $limit  Default limit.
		 * @param string $bucket Bucket.
		 */
		$limit = absint( apply_filters( self::RATE_FILTER, $limit, $bucket ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- class constant, prefixed.
		$key   = self::RATE_PREFIX . $bucket . '_' . substr( hash_hmac( 'sha256', (string) $id, wp_salt( 'nonce' ) ), 0, 32 );
		$count = absint( get_transient( $key ) );
		if ( $limit && $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, $window );

		return true;
	}

	/**
	 * @return string
	 */
	private static function too_many_message() {
		return __( 'Too many attempts. Please try again later.', 'slimming-plus' );
	}

	/**
	 * Visitor IP (REMOTE_ADDR only: forwarded headers can be faked).
	 *
	 * @return string
	 */
	private static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Visitor IP used for the rate limits of our public forms (for a trusted proxy setup).
		 *
		 * @param string $ip REMOTE_ADDR.
		 */
		$ip = (string) apply_filters( 'spd_professional_join_client_ip', $ip );

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
	}

	/**
	 * Signed "form shown at" time.
	 *
	 * @param int $time Timestamp.
	 *
	 * @return string
	 */
	private static function sign_started( $time ) {
		return $time . '.' . substr( hash_hmac( 'sha256', 'spd_join_t|' . $time, wp_salt( 'nonce' ) ), 0, 16 );
	}

	/**
	 * Was the form shown long enough ago (and not older than a day)?
	 *
	 * @param string $value Signed time.
	 *
	 * @return bool
	 */
	private static function started_ok( $value ) {
		if ( ! preg_match( '/^(\d{9,11})\.([a-f0-9]{16})$/', $value, $m ) ) {
			return false;
		}
		if ( ! hash_equals( self::sign_started( (int) $m[1] ), $value ) ) {
			return false;
		}
		$age = time() - (int) $m[1];

		return $age >= self::MIN_SECONDS && $age <= DAY_IN_SECONDS;
	}

	/**
	 * Bot check: honeypot filled, or the form came back too fast (or without its signed time).
	 *
	 * @return bool
	 */
	private static function is_bot_post() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
		$honeypot = isset( $_POST['spd_website'] ) ? ( is_string( $_POST['spd_website'] ) ? sanitize_text_field( wp_unslash( $_POST['spd_website'] ) ) : 'x' ) : '';
		$started  = isset( $_POST['spd_t'] ) && is_string( $_POST['spd_t'] ) ? sanitize_text_field( wp_unslash( $_POST['spd_t'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return '' !== $honeypot || ! self::started_ok( $started );
	}

	/**
	 * One-line text field from the POST.
	 *
	 * @param string $name Field.
	 * @param int    $max  Max characters.
	 *
	 * @return string
	 */
	private static function clean_text( $name, $max ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
		$value = isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';

		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * First name, last name and e-mail from the POST.
	 *
	 * @return array{first_name:string, last_name:string, email:string}
	 */
	private static function person_values() {
		return [
			'first_name' => self::clean_text( 'spd_first_name', self::MAX_NAME ),
			'last_name'  => self::clean_text( 'spd_last_name', self::MAX_NAME ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
			'email'      => isset( $_POST['spd_email'] ) && is_string( $_POST['spd_email'] ) ? sanitize_email( wp_unslash( $_POST['spd_email'] ) ) : '',
		];
	}

	/**
	 * Errors for person_values() and the terms tick box.
	 *
	 * @param array $values Clean values.
	 *
	 * @return array<string,string>
	 */
	private static function person_errors( array $values ) {
		$errors = [];
		if ( '' === $values['first_name'] ) {
			$errors['first_name'] = __( 'Please enter your first name.', 'slimming-plus' );
		}
		if ( '' === $values['last_name'] ) {
			$errors['last_name'] = __( 'Please enter your last name.', 'slimming-plus' );
		}
		if ( '' === $values['email'] || strlen( $values['email'] ) > self::MAX_EMAIL || ! is_email( $values['email'] ) ) {
			$errors['email'] = __( 'Please enter a valid e-mail address.', 'slimming-plus' );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
		if ( empty( $_POST['spd_terms'] ) ) {
			$errors['terms'] = __( 'Please accept the terms to continue.', 'slimming-plus' );
		}

		return $errors;
	}

	/**
	 * A login made from the name (never the e-mail, which BuddyBoss could show in profile URLs).
	 *
	 * @param string $first First name.
	 * @param string $last  Last name.
	 *
	 * @return string
	 */
	private static function unique_login( $first, $last ) {
		$base = sanitize_user( remove_accents( strtolower( $first . '-' . $last ) ), true );
		$base = trim( preg_replace( '/[^a-z0-9-]+/', '-', $base ), '-' );
		$base = '' !== $base ? substr( $base, 0, 40 ) : self::LOGIN_FALLBACK;

		$login = $base;
		for ( $i = 2; username_exists( $login ) && $i < 50; $i++ ) {
			$login = $base . '-' . $i;
		}
		if ( username_exists( $login ) ) {
			$login = $base . '-' . strtolower( wp_generate_password( 6, false ) );
		}

		return $login;
	}

	/**
	 * The site's default role, or subscriber when that role could publish, manage or edit others.
	 *
	 * @return string
	 */
	private static function safe_role() {
		$role = (string) get_option( 'default_role', 'subscriber' );
		$obj  = get_role( $role );
		if ( ! $obj || $obj->has_cap( 'edit_posts' ) || $obj->has_cap( 'manage_options' ) || $obj->has_cap( 'edit_users' ) || $obj->has_cap( 'unfiltered_html' ) ) {
			return 'subscriber';
		}

		return $role;
	}

	/**
	 * First name, last name and nickname in the BuddyBoss profile.
	 *
	 * @param int   $user_id User.
	 * @param array $values  first_name and last_name.
	 *
	 * @return void
	 */
	private static function fill_profile( $user_id, array $values ) {
		if ( ! function_exists( 'xprofile_set_field_data' ) ) {
			return;
		}
		$user   = get_userdata( $user_id );
		$fields = [
			'bp_xprofile_firstname_field_id' => $values['first_name'],
			'bp_xprofile_lastname_field_id'  => $values['last_name'],
			'bp_xprofile_nickname_field_id'  => $user ? $user->user_login : '',
		];
		foreach ( $fields as $id_function => $value ) {
			$field_id = function_exists( $id_function ) ? absint( $id_function() ) : 0;
			if ( $field_id && '' !== $value ) {
				xprofile_set_field_data( $field_id, $user_id, $value );
			}
		}
	}

	/**
	 * Terms and Privacy Policy links ('' when the page is missing).
	 *
	 * @return array{terms:string, privacy:string}
	 */
	private static function legal_links() {
		$links    = [
			'terms'   => '',
			'privacy' => (string) get_privacy_policy_url(),
		];
		$bp_pages = get_option( 'bp-pages', [] );
		if ( is_array( $bp_pages ) && ! empty( $bp_pages['terms'] ) && 'publish' === get_post_status( absint( $bp_pages['terms'] ) ) ) {
			$links['terms'] = (string) get_permalink( absint( $bp_pages['terms'] ) );
		}

		return $links;
	}
}
