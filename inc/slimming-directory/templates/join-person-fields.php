<?php
/**
 * Name and e-mail fields, shared by both sign-up forms (professional-join.php,
 * community-join.php). Reads errors and values from $args; placeholders (bool) repeats the
 * field names inside the fields.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_errors = isset( $args['errors'] ) && is_array( $args['errors'] ) ? $args['errors'] : [];
$spd_values = isset( $args['values'] ) && is_array( $args['values'] ) ? $args['values'] : [];
?>
<div class="spd-join__row">
	<div class="spd-join__field">
		<label for="spd_first_name"><?php esc_html_e( 'First name', 'slimming-plus' ); ?></label>
		<input type="text" id="spd_first_name" name="spd_first_name" maxlength="50" autocomplete="given-name" required
			<?php echo ! empty( $args['placeholders'] ) ? 'placeholder="' . esc_attr__( 'First name', 'slimming-plus' ) . '"' : ''; ?>
			value="<?php echo esc_attr( isset( $spd_values['first_name'] ) ? $spd_values['first_name'] : '' ); ?>"
			<?php echo ! empty( $spd_errors['first_name'] ) ? 'aria-invalid="true" aria-describedby="spd_first_name_error"' : ''; ?>>
		<?php if ( ! empty( $spd_errors['first_name'] ) ) : ?>
			<span class="spd-join__error" id="spd_first_name_error"><?php echo esc_html( $spd_errors['first_name'] ); ?></span>
		<?php endif; ?>
	</div>
	<div class="spd-join__field">
		<label for="spd_last_name"><?php esc_html_e( 'Last name', 'slimming-plus' ); ?></label>
		<input type="text" id="spd_last_name" name="spd_last_name" maxlength="50" autocomplete="family-name" required
			<?php echo ! empty( $args['placeholders'] ) ? 'placeholder="' . esc_attr__( 'Last name', 'slimming-plus' ) . '"' : ''; ?>
			value="<?php echo esc_attr( isset( $spd_values['last_name'] ) ? $spd_values['last_name'] : '' ); ?>"
			<?php echo ! empty( $spd_errors['last_name'] ) ? 'aria-invalid="true" aria-describedby="spd_last_name_error"' : ''; ?>>
		<?php if ( ! empty( $spd_errors['last_name'] ) ) : ?>
			<span class="spd-join__error" id="spd_last_name_error"><?php echo esc_html( $spd_errors['last_name'] ); ?></span>
		<?php endif; ?>
	</div>
</div>

<div class="spd-join__field">
	<label for="spd_email"><?php esc_html_e( 'E-mail', 'slimming-plus' ); ?></label>
	<input type="email" id="spd_email" name="spd_email" maxlength="100" autocomplete="email" required
		<?php echo ! empty( $args['placeholders'] ) ? 'placeholder="' . esc_attr__( 'Email Address', 'slimming-plus' ) . '"' : ''; ?>
		value="<?php echo esc_attr( isset( $spd_values['email'] ) ? $spd_values['email'] : '' ); ?>"
		<?php echo ! empty( $spd_errors['email'] ) ? 'aria-invalid="true" aria-describedby="spd_email_error"' : ''; ?>>
	<?php if ( ! empty( $spd_errors['email'] ) ) : ?>
		<span class="spd-join__error" id="spd_email_error"><?php echo esc_html( $spd_errors['email'] ); ?></span>
	<?php endif; ?>
</div>
