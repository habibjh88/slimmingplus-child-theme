<?php
/**
 * Setup step: Classified Listing settings (data/cl-settings.php).
 *
 * Each entry names one key inside one CL settings option. A value is written only
 * when the key is missing or still has the plugin default, so a value an admin has
 * changed is kept. Options outside the allowlist are refused.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class ClSettingsStep extends Step {

	/** Value types this step can sanitize. */
	const TYPES = [ 'text', 'key', 'code', 'int', 'choice', 'keys', 'latlng', 'color', 'bool' ];

	/**
	 * Caches a plugin keeps of its own option: cleared after the option is saved.
	 * rtcl-claim-listing reads rtcl_claim_settings through a 1-hour transient.
	 */
	const OPTION_CACHES = [
		'rtcl_claim_settings' => 'rtcl_claim_options',
	];

	/**
	 * @return string
	 */
	public function id() {
		return 'cl-settings';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Classified Listing settings', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		return defined( 'RTCL_VERSION' ) ? '' : __( 'Activate Classified Listing first.', 'slimming-plus' );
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
	 * @return array
	 */
	private function process( $write ) {
		$rows    = [];
		$changed = [];
		$options = [];

		foreach ( $this->data( 'cl-settings' ) as $entry ) {
			$entry = $this->validate_entry( $entry );
			if ( is_string( $entry ) ) {
				$rows[] = $this->row( self::SKIP, __( 'Invalid entry', 'slimming-plus' ), $entry );
				continue;
			}
			$option = $entry['option'];
			$key    = $entry['key'];
			$target = $option . ' › ' . $key;

			if ( ! array_key_exists( $option, $options ) ) {
				$current_option     = get_option( $option, [] );
				$options[ $option ] = is_array( $current_option ) ? $current_option : [];
			}
			$has     = array_key_exists( $key, $options[ $option ] );
			$current = $has ? $options[ $option ][ $key ] : null;

			if ( $has && $this->same( $current, $entry['value'] ) ) {
				$rows[] = $this->row( self::OK, $target, $this->show( $current ) );
				continue;
			}
			if ( $has && ! $this->is_default( $current, $entry['default'] ) ) {
				/* translators: 1: current value, 2: wanted value. */
				$rows[] = $this->row( self::KEEP, $target, sprintf( __( 'Current "%1$s" kept (setup value "%2$s").', 'slimming-plus' ), $this->show( $current ), $this->show( $entry['value'] ) ) );
				continue;
			}

			$options[ $option ][ $key ] = $entry['value'];
			$changed[ $option ]         = true;
			$rows[]                     = $this->row(
				self::UPDATE,
				$target,
				/* translators: 1: old value, 2: new value. */
				sprintf( __( '"%1$s" → "%2$s"', 'slimming-plus' ), $has ? $this->show( $current ) : '—', $this->show( $entry['value'] ) )
			);
		}

		if ( $write ) {
			foreach ( array_keys( $changed ) as $option ) {
				update_option( $option, $options[ $option ] );
				if ( isset( self::OPTION_CACHES[ $option ] ) ) {
					delete_transient( self::OPTION_CACHES[ $option ] );
				}
			}
		}

		return $rows;
	}

	/**
	 * Validate one data entry and sanitize its value by type.
	 *
	 * @param mixed $entry Raw entry.
	 *
	 * @return array|string Clean entry, or an error message.
	 */
	private function validate_entry( $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['option'] ) || empty( $entry['key'] ) || ! array_key_exists( 'value', $entry ) ) {
			return __( 'Entry needs option, key and value.', 'slimming-plus' );
		}
		$option = (string) $entry['option'];
		if ( ! preg_match( '/^rtcl_[a-z0-9_]+_settings$/', $option ) ) {
			/* translators: %s: option name. */
			return sprintf( __( 'Option "%s" is not a Classified Listing settings option.', 'slimming-plus' ), sanitize_key( $option ) );
		}
		// Letters, digits and _ only; case kept (rtcl_claim_settings uses camelCase keys).
		$key  = (string) $entry['key'];
		$type = isset( $entry['type'] ) ? (string) $entry['type'] : 'text';
		if ( ! preg_match( '/^[A-Za-z0-9_]{1,64}$/', $key ) || ! in_array( $type, self::TYPES, true ) ) {
			return __( 'Invalid key or type.', 'slimming-plus' );
		}
		$choices = isset( $entry['choices'] ) && is_array( $entry['choices'] ) ? array_map( 'strval', $entry['choices'] ) : [];

		$value = $this->sanitize( $entry['value'], $type, $choices );
		if ( null === $value ) {
			/* translators: %s: setting key. */
			return sprintf( __( 'Value for "%s" is not allowed.', 'slimming-plus' ), $key );
		}

		return [
			'option'  => $option,
			'key'     => $key,
			'value'   => $value,
			// Defaults: values the plugin ships with. Several allowed (e.g. '' and the shipped default).
			'default' => isset( $entry['default'] ) ? (array) $entry['default'] : [],
		];
	}

	/**
	 * @param mixed  $value   Raw value.
	 * @param string $type    Type.
	 * @param array  $choices Allowed values for choice/keys.
	 *
	 * @return mixed|null Null when invalid.
	 */
	private function sanitize( $value, $type, array $choices ) {
		switch ( $type ) {
			case 'int':
				return is_numeric( $value ) ? (int) $value : null;
			case 'bool':
				// Real booleans, as saved by React settings screens (rtcl_claim_settings › claimEnable).
				return is_bool( $value ) ? $value : null;
			case 'key':
				return sanitize_key( (string) $value );
			case 'code':
				// Upper-case code such as a currency (GBP). sanitize_key() would lower-case it.
				$value = strtoupper( (string) $value );

				return preg_match( '/^[A-Z]{3}$/', $value ) ? $value : null;
			case 'choice':
				$value = (string) $value;

				return in_array( $value, $choices, true ) ? $value : null;
			case 'keys':
				if ( ! is_array( $value ) ) {
					return null;
				}
				$value = array_values( array_unique( array_map( 'sanitize_key', array_map( 'strval', $value ) ) ) );
				if ( $choices && array_diff( $value, $choices ) ) {
					return null;
				}

				return $value;
			case 'color':
				// Hex colour such as rtcl_email_settings › email_base_color (#0078c8).
				$value = sanitize_hex_color( (string) $value );

				return $value ? strtolower( $value ) : null;
			case 'latlng':
				// Map point like rtcl_misc_map_settings › map_center: [ address, lat, lng ].
				if ( ! is_array( $value ) || ! isset( $value['lat'], $value['lng'] ) || ! is_numeric( $value['lat'] ) || ! is_numeric( $value['lng'] ) ) {
					return null;
				}
				$lat = (float) $value['lat'];
				$lng = (float) $value['lng'];
				if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
					return null;
				}

				return [
					'address' => isset( $value['address'] ) ? sanitize_text_field( (string) $value['address'] ) : '',
					'lat'     => $lat,
					'lng'     => $lng,
				];
			case 'text':
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * @param mixed $a Value.
	 * @param mixed $b Value.
	 *
	 * @return bool
	 */
	private function same( $a, $b ) {
		if ( $this->is_assoc( $a ) || $this->is_assoc( $b ) ) {
			if ( ! is_array( $a ) || ! is_array( $b ) || array_diff_key( $a, $b ) || array_diff_key( $b, $a ) ) {
				return false;
			}
			foreach ( $a as $key => $value ) {
				$other = $b[ $key ];
				if ( is_numeric( $value ) && is_numeric( $other ) ) {
					if ( abs( (float) $value - (float) $other ) > 1e-7 ) {
						return false;
					}
				} elseif ( ! $this->same( $value, $other ) ) {
					return false;
				}
			}

			return true;
		}
		if ( is_array( $a ) || is_array( $b ) ) {
			$a = array_map( 'strval', (array) $a );
			$b = array_map( 'strval', (array) $b );
			sort( $a );
			sort( $b );

			return $a === $b;
		}

		return (string) $a === (string) $b;
	}

	/**
	 * Array with at least one string key (a map, not a list).
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	private function is_assoc( $value ) {
		return is_array( $value ) && [] !== $value && count( array_filter( array_keys( $value ), 'is_string' ) ) > 0;
	}

	/**
	 * @param mixed $current  Current value.
	 * @param array $defaults Known plugin defaults.
	 *
	 * @return bool
	 */
	private function is_default( $current, array $defaults ) {
		foreach ( $defaults as $default ) {
			if ( $this->same( $current, $default ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param mixed $value Value.
	 *
	 * @return string
	 */
	private function show( $value ) {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
		if ( $this->is_assoc( $value ) ) {
			$parts = [];
			foreach ( $value as $key => $item ) {
				$parts[] = sanitize_key( (string) $key ) . ': ' . ( is_scalar( $item ) ? (string) $item : '…' );
			}

			return implode( ', ', $parts );
		}

		return is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;
	}
}
