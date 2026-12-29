<?php
/**
 * Honeypot and terms tick box, shared by both sign-up forms (professional-join.php,
 * community-join.php). Reads errors and links from $args.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_errors = isset( $args['errors'] ) && is_array( $args['errors'] ) ? $args['errors'] : [];
$spd_links  = isset( $args['links'] ) && is_array( $args['links'] ) ? $args['links'] : [];
$spd_link   = static function ( $key ) use ( $spd_links ) {
	return isset( $spd_links[ $key ] ) ? (string) $spd_links[ $key ] : '';
};
?>
<div class="spd-join__hp" aria-hidden="true">
	<label for="spd_website"><?php esc_html_e( 'Leave this field empty', 'slimming-plus' ); ?></label>
	<input type="text" id="spd_website" name="spd_website" value="" tabindex="-1" autocomplete="off">
</div>

<div class="spd-join__field spd-join__field--check">
	<label>
		<input type="checkbox" name="spd_terms" value="1" required <?php echo ! empty( $spd_errors['terms'] ) ? 'aria-invalid="true" aria-describedby="spd_terms_error"' : ''; ?>>
		<span>
		<?php if ( $spd_link( 'terms' ) ) : ?>
			<?php
			printf(
				/* translators: %s: link to the terms page */
				esc_html__( 'I accept the %s.', 'slimming-plus' ),
				'<a href="' . esc_url( $spd_link( 'terms' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Terms and Conditions', 'slimming-plus' ) . '</a>'
			);
			?>
		<?php else : ?>
			<?php esc_html_e( 'I accept the Terms and Conditions.', 'slimming-plus' ); ?>
		<?php endif; ?>
		<?php if ( $spd_link( 'privacy' ) ) : ?>
			<a href="<?php echo esc_url( $spd_link( 'privacy' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'slimming-plus' ); ?></a>
		<?php endif; ?>
		</span>
	</label>
	<?php if ( ! empty( $spd_errors['terms'] ) ) : ?>
		<span class="spd-join__error" id="spd_terms_error"><?php echo esc_html( $spd_errors['terms'] ); ?></span>
	<?php endif; ?>
</div>
