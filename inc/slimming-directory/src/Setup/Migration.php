<?php
/**
 * Setup migration: creates the directory's configuration (settings, terms, packages…)
 * on any site, so nothing depends on the local database.
 *
 * Runs only when an admin clicks "Run setup" (see AdminPage).
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup;

use SlimmingPlus\Directory\Setup\Steps\Step;

defined( 'ABSPATH' ) || exit;

final class Migration {

	/**
	 * Bump when steps or their data change, so admins see "setup has pending changes".
	 */
	const SETUP_VERSION = '1.46.0';

	const OPTION_VERSION = 'spd_setup_version';
	const OPTION_LOG     = 'spd_setup_log';
	const OPTION_LOCK    = 'spd_setup_lock';
	const LOCK_TTL       = 300;
	const LOG_MAX        = 20;

	/**
	 * All registered steps, in run order.
	 *
	 * @return Step[]
	 */
	public static function steps() {
		$steps = [
			new Steps\ClSettingsStep(),
			new Steps\AccountTypesStep(),
			new Steps\TermsStep(),
			new Steps\PricingStep(), // Before FormsStep: fields limited to a plan need its package.
			new Steps\FormsStep(),
			new Steps\PagesStep(),
			new Steps\ElementorTemplatesStep(),
			new Steps\AjaxFilterStep(), // After FormsStep: the coverage field must be filterable first.
			new Steps\LegalPagesStep(),
			new Steps\FooterMenusStep(), // After PagesStep and LegalPagesStep: links to their pages.
			new Steps\PrivateRestApiStep(),
			new Steps\ProfileDirectoryStep(),
			new Steps\PromotionsStep(), // After ProfileDirectoryStep: goes around its widget.
		];

		/**
		 * Filter the setup steps.
		 *
		 * @param Step[] $steps
		 */
		$steps = apply_filters( 'spd_setup_steps', $steps );

		return array_values(
			array_filter(
				(array) $steps,
				static function ( $step ) {
					return $step instanceof Step;
				}
			)
		);
	}

	/**
	 * Has the current setup version been run on this site?
	 *
	 * @return bool
	 */
	public static function is_current() {
		return self::SETUP_VERSION === get_option( self::OPTION_VERSION, '' );
	}

	/**
	 * Dry run of every step.
	 *
	 * @return array<string, array{label:string, unavailable:string, rows:array}>
	 */
	public static function plan() {
		$out = [];
		foreach ( self::steps() as $step ) {
			$reason              = $step->unavailable_reason();
			$out[ $step->id() ] = [
				'label'       => $step->label(),
				'unavailable' => $reason,
				'rows'        => '' === $reason ? $step->plan() : [],
			];
		}

		return $out;
	}

	/**
	 * Run every available step. Protected by a lock against double submits.
	 *
	 * @return array{ok:bool, message:string, steps:array}
	 */
	public static function run() {
		if ( ! self::acquire_lock() ) {
			return [
				'ok'      => false,
				'message' => __( 'Setup is already running. Try again in a few minutes.', 'slimming-plus' ),
				'steps'   => [],
			];
		}

		// A fatal error (e.g. out of memory) skips "finally": free the lock, so setup can be run again at once.
		$finished = false;
		register_shutdown_function(
			static function () use ( &$finished ) {
				if ( ! $finished ) {
					self::release_lock();
				}
			}
		);

		$results = [];
		$errors  = 0;
		try {
			foreach ( self::steps() as $step ) {
				$reason = $step->unavailable_reason();
				if ( '' !== $reason ) {
					$results[ $step->id() ] = [
						'label'       => $step->label(),
						'unavailable' => $reason,
						'rows'        => [],
					];
					continue;
				}
				try {
					$rows = $step->run();
				} catch ( \Throwable $e ) {
					// Detail goes to the log only; the admin sees a generic message.
					error_log( sprintf( '[slimming-plus setup] step %s failed: %s', $step->id(), $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					$rows = [
						[
							'status' => Step::ERROR,
							'target' => $step->label(),
							'detail' => __( 'This step failed. See the PHP error log.', 'slimming-plus' ),
						],
					];
				}
				foreach ( $rows as $row ) {
					if ( Step::ERROR === $row['status'] ) {
						++$errors;
					}
				}
				$results[ $step->id() ] = [
					'label'       => $step->label(),
					'unavailable' => '',
					'rows'        => $rows,
				];
			}

			$all_available = ! array_filter(
				$results,
				static function ( $r ) {
					return '' !== $r['unavailable'];
				}
			);
			if ( 0 === $errors && $all_available ) {
				update_option( self::OPTION_VERSION, self::SETUP_VERSION, false );
			}
			self::log( $results, $errors );
		} finally {
			self::release_lock();
			$finished = true;
		}

		return [
			'ok'      => 0 === $errors,
			'message' => 0 === $errors
				? __( 'Setup finished.', 'slimming-plus' )
				: __( 'Setup finished with errors. See the list below.', 'slimming-plus' ),
			'steps'   => $results,
		];
	}

	/**
	 * Keep a short history of runs (who, when, how many changes).
	 *
	 * @param array $results Step results.
	 * @param int   $errors  Error count.
	 *
	 * @return void
	 */
	private static function log( array $results, $errors ) {
		$changes = 0;
		foreach ( $results as $r ) {
			foreach ( $r['rows'] as $row ) {
				if ( in_array( $row['status'], [ Step::CREATE, Step::UPDATE ], true ) ) {
					++$changes;
				}
			}
		}
		$log = get_option( self::OPTION_LOG, [] );
		$log = is_array( $log ) ? $log : [];
		array_unshift(
			$log,
			[
				'time'    => time(),
				'user'    => get_current_user_id(),
				'version' => self::SETUP_VERSION,
				'changes' => $changes,
				'errors'  => (int) $errors,
			]
		);
		update_option( self::OPTION_LOG, array_slice( $log, 0, self::LOG_MAX ), false );
	}

	/**
	 * Atomic lock: add_option() fails when the row exists.
	 *
	 * @return bool
	 */
	private static function acquire_lock() {
		if ( add_option( self::OPTION_LOCK, time(), '', false ) ) {
			return true;
		}
		$since = (int) get_option( self::OPTION_LOCK, 0 );
		if ( $since && ( time() - $since ) > self::LOCK_TTL ) {
			delete_option( self::OPTION_LOCK );

			return (bool) add_option( self::OPTION_LOCK, time(), '', false );
		}

		return false;
	}

	/**
	 * @return void
	 */
	private static function release_lock() {
		delete_option( self::OPTION_LOCK );
	}
}
