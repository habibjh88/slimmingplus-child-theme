<?php
/**
 * The registration form: account type, name, e-mail, password, terms. Used by the home page widget
 * (Elementor\LoginRegisterWidget) and, as a fallback, by community-join.php.
 *
 * Reads everything from $args (CommunityJoin::form_args()): errors, values, types, action, links,
 * nonce, started, min_password; optional texts legend, button, note; optional placeholders (bool).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_errors  = isset( $args['errors'] ) && is_array( $args['errors'] ) ? $args['errors'] : [];
$spd_values  = isset( $args['values'] ) && is_array( $args['values'] ) ? $args['values'] : [];
$spd_types   = isset( $args['types'] ) && is_array( $args['types'] ) ? $args['types'] : [];
$spd_action  = isset( $args['action'] ) ? (string) $args['action'] : '';
$spd_nonce   = isset( $args['nonce'] ) ? (string) $args['nonce'] : '';
$spd_started = isset( $args['started'] ) ? (string) $args['started'] : '';
$spd_min     = isset( $args['min_password'] ) ? absint( $args['min_password'] ) : 8;
$spd_legend  = isset( $args['legend'] ) ? (string) $args['legend'] : __( 'I would like to join as', 'slimming-plus' );
$spd_button  = isset( $args['button'] ) ? (string) $args['button'] : __( 'Create account', 'slimming-plus' );
$spd_note    = isset( $args['note'] ) ? (string) $args['note'] : __( 'We will e-mail you a link to confirm your address.', 'slimming-plus' );

$spd_type       = isset( $spd_values['type'] ) ? (string) $spd_values['type'] : '';
$spd_type_error = isset( $spd_errors['type'] ) ? (string) $spd_errors['type'] : '';
$spd_pw_error   = isset( $spd_errors['password'] ) ? (string) $spd_errors['password'] : '';
?>
<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form" novalidate>
	<input type="hidden" name="spd_join_action" value="community">
	<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
	<input type="hidden" name="spd_t" value="<?php echo esc_attr( $spd_started ); ?>">

	<?php if ( ! empty( $spd_errors['form'] ) ) : ?>
		<div class="spd-join__notice spd-join__notice--error" role="alert"><?php echo esc_html( $spd_errors['form'] ); ?></div>
	<?php endif; ?>

	<?php if ( count( $spd_types ) > 1 ) : ?>
		<fieldset class="spd-join__types" <?php echo '' !== $spd_type_error ? 'aria-invalid="true" aria-describedby="spd_type_error"' : ''; ?>>
			<legend><?php echo esc_html( $spd_legend ); ?></legend>
			<?php foreach ( $spd_types as $spd_slug => $spd_item ) : ?>
				<label class="spd-join__type">
					<input type="radio" name="spd_account_type" value="<?php echo esc_attr( $spd_slug ); ?>" required <?php checked( $spd_type, $spd_slug ); ?>>
					<span>
						<strong><?php echo esc_html( $spd_item['label'] ); ?></strong>
						<?php if ( '' !== $spd_item['text'] ) : ?>
							<small><?php echo esc_html( $spd_item['text'] ); ?></small>
						<?php endif; ?>
					</span>
				</label>
			<?php endforeach; ?>
			<?php if ( '' !== $spd_type_error ) : ?>
				<span class="spd-join__error" id="spd_type_error"><?php echo esc_html( $spd_type_error ); ?></span>
			<?php endif; ?>
		</fieldset>
	<?php elseif ( $spd_types ) : ?>
		<input type="hidden" name="spd_account_type" value="<?php echo esc_attr( (string) key( $spd_types ) ); ?>">
	<?php endif; ?>

	<?php include SPD_PATH . 'templates/join-person-fields.php'; ?>

	<div class="spd-join__field">
		<label for="spd_password"><?php esc_html_e( 'Password', 'slimming-plus' ); ?></label>
		<div class="spd-join__password">
			<input type="password" id="spd_password" name="spd_password" minlength="<?php echo esc_attr( (string) $spd_min ); ?>" maxlength="128" autocomplete="new-password" required
				<?php echo ! empty( $args['placeholders'] ) ? 'placeholder="' . esc_attr__( 'Password', 'slimming-plus' ) . '"' : ''; ?>
				aria-describedby="spd_password_hint<?php echo '' !== $spd_pw_error ? ' spd_password_error' : ''; ?>" <?php echo '' !== $spd_pw_error ? 'aria-invalid="true"' : ''; ?>>
			<button type="button" class="spd-join__toggle" data-spd-toggle="spd_password" data-show="<?php esc_attr_e( 'Show', 'slimming-plus' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'slimming-plus' ); ?>" aria-label="<?php esc_attr_e( 'Show password', 'slimming-plus' ); ?>" aria-pressed="false" hidden><?php esc_html_e( 'Show', 'slimming-plus' ); ?></button>
		</div>
		<?php if ( '' !== $spd_pw_error ) : ?>
			<span class="spd-join__error" id="spd_password_error"><?php echo esc_html( $spd_pw_error ); ?></span>
		<?php endif; ?>
		<span class="spd-join__hint" id="spd_password_hint" data-spd-min="<?php echo esc_attr( (string) $spd_min ); ?>">
			<?php
			/* translators: %d: number of characters */
			echo esc_html( sprintf( __( 'At least %d characters.', 'slimming-plus' ), $spd_min ) );
			?>
		</span>
	</div>

	<?php include SPD_PATH . 'templates/join-terms-field.php'; ?>

	<button type="submit" class="spd-join__button"><?php echo esc_html( $spd_button ); ?></button>
	<?php if ( '' !== $spd_note ) : ?>
		<p class="spd-join__muted"><?php echo esc_html( $spd_note ); ?></p>
	<?php endif; ?>
</form>
