<?php
/**
 * Setup step: accounts with Classified Listing's old types get ours (Users\AccountType).
 *
 * "seller" → "professional", "buyer" → "community_member". Also removes the leftover "choose your
 * profile" marker of earlier versions: the type is now chosen on the registration form.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

use SlimmingPlus\Directory\Users\AccountType;

defined( 'ABSPATH' ) || exit;

final class AccountTypesStep extends Step {

	/** User meta of the former choice screen (child theme 1.0.14 to 1.0.17). */
	const OLD_CHOICE_META = 'spd_choose_profile';

	/**
	 * @return string
	 */
	public function id() {
		return 'account-types';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Account types (Community Member, Professional / Advertiser)', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		return class_exists( '\Rtcl\Helpers\Functions' ) && method_exists( '\Rtcl\Helpers\Functions', 'get_user_types' )
			? ''
			: __( 'Needs the Classified Listing version from the same package (custom account types). Update it, then run setup again.', 'slimming-plus' );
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
		$rows  = [];
		$types = AccountType::types();

		foreach ( AccountType::LEGACY as $old => $new ) {
			$ids = $this->users( AccountType::META_KEY, $old );
			if ( $write ) {
				foreach ( $ids as $id ) {
					update_user_meta( $id, AccountType::META_KEY, $new, $old );
				}
			}
			$rows[] = $ids
				/* translators: %d: number of accounts */
				? $this->row( self::UPDATE, $types[ $new ]['label'], sprintf( __( 'Accounts renamed: %d', 'slimming-plus' ), count( $ids ) ) )
				: $this->row( self::OK, $types[ $new ]['label'] );
		}

		$ids = $this->users( self::OLD_CHOICE_META );
		if ( $ids ) {
			if ( $write ) {
				delete_metadata( 'user', 0, self::OLD_CHOICE_META, '', true );
			}
			/* translators: %d: number of accounts */
			$rows[] = $this->row( self::UPDATE, __( 'Former profile choice', 'slimming-plus' ), sprintf( __( 'Markers removed: %d', 'slimming-plus' ), count( $ids ) ) );
		}

		return $rows;
	}

	/**
	 * @param string $key   Meta key.
	 * @param string $value Meta value, '' for any.
	 *
	 * @return int[]
	 */
	private function users( $key, $value = '' ) {
		$query = [
			'fields'      => 'ID',
			'count_total' => false,
			'meta_key'    => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- setup only.
		];
		if ( '' !== $value ) {
			$query['meta_value'] = $value; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- setup only.
		}

		return array_map( 'absint', get_users( $query ) );
	}
}
