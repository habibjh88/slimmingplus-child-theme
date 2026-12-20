<?php
/**
 * Base class for one setup step.
 *
 * A step must be idempotent: plan() only reads, run() only adds what is missing
 * and never overwrites a value an admin has changed.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

abstract class Step {

	/** A change that will be made. */
	const CREATE = 'create';
	/** A value that will be updated (it still has the plugin default). */
	const UPDATE = 'update';
	/** Already as wanted: nothing to do. */
	const OK = 'ok';
	/** Changed by an admin: kept as it is. */
	const KEEP = 'keep';
	/** Cannot be done now (missing plugin, invalid data…). */
	const SKIP = 'skip';
	/** run() result: failed. */
	const ERROR = 'error';

	/**
	 * Unique step id, e.g. "cl-settings".
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Human label.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Dry run: what run() would do. Must not write anything.
	 *
	 * @return array<int, array{status:string, target:string, detail:string}>
	 */
	abstract public function plan();

	/**
	 * Apply the pending changes.
	 *
	 * @return array<int, array{status:string, target:string, detail:string}>
	 */
	abstract public function run();

	/**
	 * Can this step run (required plugins loaded)? Return '' when it can, or the reason it can't.
	 *
	 * @return string
	 */
	public function unavailable_reason() {
		return '';
	}

	/**
	 * Load a data file from inc/slimming-directory/data/. Only plain file names are accepted.
	 *
	 * @param string $name File name without extension.
	 *
	 * @return array
	 */
	protected function data( $name ) {
		if ( ! preg_match( '/^[a-z0-9-]+$/', $name ) ) {
			return [];
		}
		$file = SPD_PATH . 'data/' . $name . '.php';
		if ( ! is_readable( $file ) ) {
			return [];
		}
		$data = include $file;

		return is_array( $data ) ? $data : [];
	}

	/**
	 * Build one result row.
	 *
	 * @param string $status One of the class constants.
	 * @param string $target What is changed.
	 * @param string $detail Extra info.
	 *
	 * @return array{status:string, target:string, detail:string}
	 */
	protected function row( $status, $target, $detail = '' ) {
		return [
			'status' => (string) $status,
			'target' => (string) $target,
			'detail' => (string) $detail,
		];
	}
}
