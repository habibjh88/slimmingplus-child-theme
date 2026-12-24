<?php
/**
 * Professional registration page ([spd_professional_join]).
 *
 * Reads everything from $args (set by ProfessionalJoin::render()):
 * view (form|sent|member|professional|staff), flag, errors, values, action, links, nonce, started.
 *
 * Copy is placeholder until the client sends theirs.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_view    = isset( $args['view'] ) ? (string) $args['view'] : 'form';
$spd_flag    = isset( $args['flag'] ) ? (string) $args['flag'] : '';
$spd_errors  = isset( $args['errors'] ) && is_array( $args['errors'] ) ? $args['errors'] : [];
$spd_values  = isset( $args['values'] ) && is_array( $args['values'] ) ? $args['values'] : [];
$spd_links   = isset( $args['links'] ) && is_array( $args['links'] ) ? $args['links'] : [];
$spd_action  = isset( $args['action'] ) ? (string) $args['action'] : '';
$spd_nonce   = isset( $args['nonce'] ) ? (string) $args['nonce'] : '';
$spd_started = isset( $args['started'] ) ? (string) $args['started'] : '';

$spd_link = static function ( $key ) use ( $spd_links ) {
	return isset( $spd_links[ $key ] ) ? (string) $spd_links[ $key ] : '';
};
?>
<div class="spd-join">
	<?php if ( ! empty( $spd_errors['form'] ) ) : ?>
		<div class="spd-join__notice spd-join__notice--error" role="alert"><?php echo esc_html( $spd_errors['form'] ); ?></div>
	<?php endif; ?>

	<?php if ( 'sent' === $spd_view ) : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'Check your inbox', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'If this address can be used, we have sent you an e-mail with the next step. The link works for 24 hours.', 'slimming-plus' ); ?></p>
			<p class="spd-join__muted"><?php esc_html_e( 'No e-mail after a few minutes? Check your spam folder.', 'slimming-plus' ); ?></p>
		</div>

	<?php elseif ( 'professional' === $spd_view || 'staff' === $spd_view ) : ?>
		<div class="spd-join__card">
			<?php if ( 'welcome' === $spd_flag ) : ?>
				<div class="spd-join__notice spd-join__notice--success" role="status"><?php esc_html_e( 'Welcome! Your account is set up as a professional.', 'slimming-plus' ); ?></div>
			<?php endif; ?>
			<h2 class="spd-join__title"><?php esc_html_e( 'Your next steps', 'slimming-plus' ); ?></h2>
			<?php if ( 'staff' === $spd_view ) : ?>
				<p class="spd-join__muted"><?php esc_html_e( 'You are signed in as staff: you can always manage listings.', 'slimming-plus' ); ?></p>
			<?php endif; ?>
			<ol class="spd-join__steps">
				<?php if ( $spd_link( 'listings' ) ) : ?>
					<li>
						<strong><?php esc_html_e( 'Already listed?', 'slimming-plus' ); ?></strong>
						<?php esc_html_e( 'Find your listing in the directory and claim it.', 'slimming-plus' ); ?>
						<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'listings' ) ); ?>"><?php esc_html_e( 'Search the directory', 'slimming-plus' ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( $spd_link( 'form' ) ) : ?>
					<li>
						<strong><?php esc_html_e( 'Not listed yet?', 'slimming-plus' ); ?></strong>
						<?php esc_html_e( 'Create your free listing. We check every listing before it goes live.', 'slimming-plus' ); ?>
						<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'form' ) ); ?>"><?php esc_html_e( 'Create your listing', 'slimming-plus' ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( $spd_link( 'my_account' ) ) : ?>
					<li>
						<strong><?php esc_html_e( 'Manage', 'slimming-plus' ); ?></strong>
						<?php esc_html_e( 'Your listings and upgrades are in your account.', 'slimming-plus' ); ?>
						<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'my_account' ) ); ?>"><?php esc_html_e( 'My account', 'slimming-plus' ); ?></a>
					</li>
				<?php endif; ?>
			</ol>
		</div>

	<?php elseif ( 'member' === $spd_view ) : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'Become a professional', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'Use the same account to list your services in the directory. Your community profile stays as it is.', 'slimming-plus' ); ?></p>
			<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form">
				<input type="hidden" name="spd_join_action" value="become">
				<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
				<button type="submit" class="spd-join__button"><?php esc_html_e( 'Become a professional', 'slimming-plus' ); ?></button>
			</form>
		</div>

	<?php else : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'Join the directory as a professional', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'Create your account, then claim your listing or add a new one.', 'slimming-plus' ); ?></p>
			<p class="spd-join__muted">
				<?php esc_html_e( 'Already have an account?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_link( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'slimming-plus' ); ?></a>
			</p>

			<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form" novalidate>
				<input type="hidden" name="spd_join_action" value="join">
				<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
				<input type="hidden" name="spd_t" value="<?php echo esc_attr( $spd_started ); ?>">

				<div class="spd-join__row">
					<div class="spd-join__field">
						<label for="spd_first_name"><?php esc_html_e( 'First name', 'slimming-plus' ); ?></label>
						<input type="text" id="spd_first_name" name="spd_first_name" maxlength="50" autocomplete="given-name" required
							value="<?php echo esc_attr( isset( $spd_values['first_name'] ) ? $spd_values['first_name'] : '' ); ?>"
							<?php echo ! empty( $spd_errors['first_name'] ) ? 'aria-invalid="true" aria-describedby="spd_first_name_error"' : ''; ?>>
						<?php if ( ! empty( $spd_errors['first_name'] ) ) : ?>
							<span class="spd-join__error" id="spd_first_name_error"><?php echo esc_html( $spd_errors['first_name'] ); ?></span>
						<?php endif; ?>
					</div>
					<div class="spd-join__field">
						<label for="spd_last_name"><?php esc_html_e( 'Last name', 'slimming-plus' ); ?></label>
						<input type="text" id="spd_last_name" name="spd_last_name" maxlength="50" autocomplete="family-name" required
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
						value="<?php echo esc_attr( isset( $spd_values['email'] ) ? $spd_values['email'] : '' ); ?>"
						<?php echo ! empty( $spd_errors['email'] ) ? 'aria-invalid="true" aria-describedby="spd_email_error"' : ''; ?>>
					<?php if ( ! empty( $spd_errors['email'] ) ) : ?>
						<span class="spd-join__error" id="spd_email_error"><?php echo esc_html( $spd_errors['email'] ); ?></span>
					<?php endif; ?>
				</div>

				<div class="spd-join__hp" aria-hidden="true">
					<label for="spd_website"><?php esc_html_e( 'Leave this field empty', 'slimming-plus' ); ?></label>
					<input type="text" id="spd_website" name="spd_website" value="" tabindex="-1" autocomplete="off">
				</div>

				<div class="spd-join__field spd-join__field--check">
					<label>
						<input type="checkbox" name="spd_terms" value="1" required <?php echo ! empty( $spd_errors['terms'] ) ? 'aria-invalid="true"' : ''; ?>>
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
					</label>
					<?php if ( ! empty( $spd_errors['terms'] ) ) : ?>
						<span class="spd-join__error"><?php echo esc_html( $spd_errors['terms'] ); ?></span>
					<?php endif; ?>
				</div>

				<button type="submit" class="spd-join__button"><?php esc_html_e( 'Create my account', 'slimming-plus' ); ?></button>
				<p class="spd-join__muted"><?php esc_html_e( 'We will e-mail you a link to choose your password.', 'slimming-plus' ); ?></p>
			</form>
		</div>
	<?php endif; ?>
</div>
