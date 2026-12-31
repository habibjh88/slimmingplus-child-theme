<?php
/**
 * Tools → Slimming Plus setup: shows the dry run and the "Run setup" button.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup;

use SlimmingPlus\Directory\Cl\CsvImport;
use SlimmingPlus\Directory\Plugin;
use SlimmingPlus\Directory\Setup\Steps\Step;

defined( 'ABSPATH' ) || exit;

final class AdminPage {

	const SLUG       = 'spd-setup';
	const CAPABILITY = 'manage_options';
	const ACTION     = 'spd_run_setup';
	const NONCE      = 'spd_run_setup_nonce';
	const RESULT_TTL = 600;

	/** Setup asks for at least this much memory (see raise_limits()). */
	const MEMORY_LIMIT = '512M';

	/** A step with more "Already OK" rows than this shows them as one summary row. */
	const MAX_OK_ROWS = 20;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'handle_run' ] );
		add_action( 'admin_notices', [ __CLASS__, 'pending_notice' ] );
		DemoContent::init();
		DemoSponsors::init();
	}

	/**
	 * @return void
	 */
	public static function menu() {
		$hook = add_management_page(
			__( 'Slimming Plus setup', 'slimming-plus' ),
			__( 'Slimming Plus setup', 'slimming-plus' ),
			self::CAPABILITY,
			self::SLUG,
			[ __CLASS__, 'render' ]
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, [ __CLASS__, 'raise_limits' ] ); // The dry run on this screen is heavy too.
		}
	}

	/**
	 * Remind admins (only) on other admin screens that setup has not been run for this version.
	 *
	 * @return void
	 */
	public static function pending_notice() {
		if ( ! current_user_can( self::CAPABILITY ) || Migration::is_current() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'tools_page_' . self::SLUG === $screen->id ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Slimming Plus directory setup has pending changes.', 'slimming-plus' ),
			esc_url( self::page_url() ),
			esc_html__( 'Review and run setup', 'slimming-plus' )
		);
	}

	/**
	 * admin-post handler for the Run setup button.
	 *
	 * @return void
	 */
	public static function handle_run() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'slimming-plus' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::ACTION, self::NONCE );

		self::raise_limits();
		$result = Migration::run();
		set_transient( self::result_key(), $result, self::RESULT_TTL );

		wp_safe_redirect( add_query_arg( 'spd_ran', '1', self::page_url() ) );
		exit;
	}

	/**
	 * More memory and time for a setup request or its screen. admin-post.php stays at the host's own limit;
	 * on a host without OPcache, setup needs a little more than 256 MB and died halfway (about 50 MB with it).
	 *
	 * @return void
	 */
	public static function raise_limits() {
		$at_least = static function ( $limit ) {
			$bytes = wp_convert_hr_to_bytes( $limit );

			return ( $bytes < 0 || $bytes >= wp_convert_hr_to_bytes( self::MEMORY_LIMIT ) ) ? $limit : self::MEMORY_LIMIT;
		};
		add_filter( 'spd_setup_memory_limit', $at_least );
		wp_raise_memory_limit( 'spd_setup' );
		remove_filter( 'spd_setup_memory_limit', $at_least );

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- may be disabled on the host.
		}
	}

	/**
	 * Render the setup screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'slimming-plus' ), '', [ 'response' => 403 ] );
		}

		$result = null;
		// Read-only flag set by our own redirect; the data comes from a per-user transient.
		if ( isset( $_GET['spd_ran'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$result = get_transient( self::result_key() );
			delete_transient( self::result_key() );
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Slimming Plus directory setup', 'slimming-plus' ) . '</h1>';
		echo '<p>' . esc_html__( 'This creates the directory configuration on this site: Classified Listing settings, categories, locations and more. It only adds what is missing and never overwrites a value that was changed by an admin. It is safe to run more than once.', 'slimming-plus' ) . '</p>';
		printf(
			'<p>%1$s <code>%2$s</code> &middot; %3$s <code>%4$s</code></p>',
			esc_html__( 'Setup version:', 'slimming-plus' ),
			esc_html( Migration::SETUP_VERSION ),
			esc_html__( 'Last run on this site:', 'slimming-plus' ),
			esc_html( get_option( Migration::OPTION_VERSION, '' ) ? get_option( Migration::OPTION_VERSION ) : __( 'never', 'slimming-plus' ) )
		);

		if ( is_array( $result ) ) {
			printf(
				'<div class="notice %1$s"><p>%2$s</p></div>',
				esc_attr( ! empty( $result['ok'] ) ? 'notice-success' : 'notice-error' ),
				esc_html( isset( $result['message'] ) ? $result['message'] : '' )
			);
			echo '<h2>' . esc_html__( 'Result of the last run', 'slimming-plus' ) . '</h2>';
			self::render_steps( isset( $result['steps'] ) && is_array( $result['steps'] ) ? $result['steps'] : [], true );
		}

		$plan    = Migration::plan();
		$pending = self::count_pending( $plan );

		echo '<h2>' . esc_html__( 'What setup will do now (dry run)', 'slimming-plus' ) . '</h2>';
		self::render_steps( $plan, false );

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		wp_nonce_field( self::ACTION, self::NONCE );
		if ( $pending > 0 ) {
			/* translators: %d: number of changes. */
			echo '<p>' . esc_html( sprintf( _n( '%d change will be made.', '%d changes will be made.', $pending, 'slimming-plus' ), $pending ) ) . '</p>';
			submit_button( __( 'Run setup', 'slimming-plus' ), 'primary', 'submit', false );
		} else {
			echo '<p>' . esc_html__( 'Nothing to change.', 'slimming-plus' ) . '</p>';
			submit_button( __( 'Run setup again', 'slimming-plus' ), 'secondary', 'submit', false );
		}
		echo '</form>';

		if ( Plugin::cl_active() ) {
			CsvImport::render_help();
			DemoContent::render_box();
			DemoSponsors::render_box();
		}

		self::render_log();
		echo '</div>';
	}

	/**
	 * @param array $steps Plan or result, keyed by step id.
	 * @param bool  $done  True for a run result, false for the dry run.
	 *
	 * @return void
	 */
	private static function render_steps( array $steps, $done ) {
		$labels = self::status_labels( $done );
		foreach ( $steps as $step ) {
			echo '<h3>' . esc_html( isset( $step['label'] ) ? $step['label'] : '' ) . '</h3>';
			if ( ! empty( $step['unavailable'] ) ) {
				echo '<p><em>' . esc_html( $step['unavailable'] ) . '</em></p>';
				continue;
			}
			$rows = isset( $step['rows'] ) && is_array( $step['rows'] ) ? $step['rows'] : [];
			if ( ! $rows ) {
				echo '<p><em>' . esc_html__( 'Nothing to do.', 'slimming-plus' ) . '</em></p>';
				continue;
			}
			echo '<table class="widefat striped"><thead><tr>';
			echo '<th>' . esc_html__( 'Status', 'slimming-plus' ) . '</th>';
			echo '<th>' . esc_html__( 'Item', 'slimming-plus' ) . '</th>';
			echo '<th>' . esc_html__( 'Detail', 'slimming-plus' ) . '</th>';
			echo '</tr></thead><tbody>';
			// Long steps (e.g. 700 locations): fold the "Already OK" rows into one summary row.
			$ok_rows = array_filter(
				$rows,
				static function ( $row ) {
					return isset( $row['status'] ) && Step::OK === $row['status'];
				}
			);
			if ( count( $ok_rows ) > self::MAX_OK_ROWS ) {
				$rows   = array_diff_key( $rows, $ok_rows );
				$rows[] = [
					'status' => Step::OK,
					/* translators: %d: number of items. */
					'target' => sprintf( _n( '%d item', '%d items', count( $ok_rows ), 'slimming-plus' ), count( $ok_rows ) ),
					'detail' => __( 'Not listed one by one.', 'slimming-plus' ),
				];
			}
			foreach ( $rows as $row ) {
				$status = isset( $row['status'] ) ? (string) $row['status'] : '';
				printf(
					'<tr><td><strong>%1$s</strong></td><td>%2$s</td><td>%3$s</td></tr>',
					esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status ),
					esc_html( isset( $row['target'] ) ? $row['target'] : '' ),
					esc_html( isset( $row['detail'] ) ? $row['detail'] : '' )
				);
			}
			echo '</tbody></table>';
		}
	}

	/**
	 * @return void
	 */
	private static function render_log() {
		$log = get_option( Migration::OPTION_LOG, [] );
		if ( ! is_array( $log ) || ! $log ) {
			return;
		}
		echo '<h2>' . esc_html__( 'Run history', 'slimming-plus' ) . '</h2>';
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Date', 'slimming-plus' ) . '</th><th>' . esc_html__( 'User', 'slimming-plus' ) . '</th>';
		echo '<th>' . esc_html__( 'Version', 'slimming-plus' ) . '</th><th>' . esc_html__( 'Changes', 'slimming-plus' ) . '</th><th>' . esc_html__( 'Errors', 'slimming-plus' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $log as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$user = isset( $entry['user'] ) ? get_userdata( (int) $entry['user'] ) : false;
			printf(
				'<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td><td>%4$d</td><td>%5$d</td></tr>',
				esc_html( wp_date( 'Y-m-d H:i', isset( $entry['time'] ) ? (int) $entry['time'] : 0 ) ),
				esc_html( $user ? $user->display_name : '-' ),
				esc_html( isset( $entry['version'] ) ? $entry['version'] : '' ),
				isset( $entry['changes'] ) ? (int) $entry['changes'] : 0,
				isset( $entry['errors'] ) ? (int) $entry['errors'] : 0
			);
		}
		echo '</tbody></table>';
	}

	/**
	 * @param array $plan Dry run.
	 *
	 * @return int
	 */
	private static function count_pending( array $plan ) {
		$n = 0;
		foreach ( $plan as $step ) {
			foreach ( $step['rows'] as $row ) {
				if ( in_array( $row['status'], [ Step::CREATE, Step::UPDATE ], true ) ) {
					++$n;
				}
			}
		}

		return $n;
	}

	/**
	 * @param bool $done True for a run result.
	 *
	 * @return array<string, string>
	 */
	private static function status_labels( $done ) {
		return [
			Step::CREATE => $done ? __( 'Created', 'slimming-plus' ) : __( 'Will create', 'slimming-plus' ),
			Step::UPDATE => $done ? __( 'Updated', 'slimming-plus' ) : __( 'Will update', 'slimming-plus' ),
			Step::OK     => __( 'Already OK', 'slimming-plus' ),
			Step::KEEP   => __( 'Kept (changed by admin)', 'slimming-plus' ),
			Step::SKIP   => __( 'Skipped', 'slimming-plus' ),
			Step::ERROR  => __( 'Error', 'slimming-plus' ),
		];
	}

	/**
	 * @return string
	 */
	private static function result_key() {
		return 'spd_setup_result_' . get_current_user_id();
	}

	/**
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'tools.php?page=' . self::SLUG );
	}
}
