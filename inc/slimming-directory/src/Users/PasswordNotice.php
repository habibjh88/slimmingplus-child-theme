<?php
/**
 * The site admin's "Password Changed" e-mail only for staff accounts.
 *
 * WordPress e-mails the site admin each time any user resets a password
 * (`wp_password_change_notification` on `after_password_reset`). Every new professional sets
 * a password through the join link, so the admin inbox fills with one mail per sign-up. The
 * admin copy is kept for accounts that can manage the site; the user's own e-mails are not
 * touched.
 *
 * Off switch: add_filter( 'spd_admin_password_notice_staff_only', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

final class PasswordNotice {

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'init', [ __CLASS__, 'swap' ] );
	}

	/**
	 * Replace the core action with the staff-only wrapper (same hook, same priority).
	 *
	 * @return void
	 */
	public static function swap() {
		/**
		 * Whether the admin "Password Changed" e-mail is sent for staff accounts only.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_admin_password_notice_staff_only', true ) ) {
			return;
		}
		// Only when core (or another plugin) has not removed or moved it already.
		if ( 10 !== has_action( 'after_password_reset', 'wp_password_change_notification' ) ) {
			return;
		}
		remove_action( 'after_password_reset', 'wp_password_change_notification' );
		add_action( 'after_password_reset', [ __CLASS__, 'notify' ] );
	}

	/**
	 * Send the core admin notice for staff accounts only.
	 *
	 * @param mixed $user User whose password was reset.
	 *
	 * @return void
	 */
	public static function notify( $user ) {
		if ( ! $user instanceof \WP_User || ! function_exists( 'wp_password_change_notification' ) ) {
			return;
		}
		if ( user_can( $user, 'manage_options' ) || user_can( $user, 'edit_others_posts' ) ) {
			wp_password_change_notification( $user );
		}
	}
}
