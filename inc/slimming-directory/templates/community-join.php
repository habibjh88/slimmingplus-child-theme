<?php
/**
 * Community registration page ([spd_community_join]).
 *
 * Reads everything from $args (set by CommunityJoin::render()):
 * view (form|sent|confirm|expired|member), flag, errors, values, action, links, nonce, started,
 * min_password, can_list.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_view     = isset( $args['view'] ) ? (string) $args['view'] : 'form';
$spd_flag     = isset( $args['flag'] ) ? (string) $args['flag'] : '';
$spd_errors   = isset( $args['errors'] ) && is_array( $args['errors'] ) ? $args['errors'] : [];
$spd_values   = isset( $args['values'] ) && is_array( $args['values'] ) ? $args['values'] : [];
$spd_links    = isset( $args['links'] ) && is_array( $args['links'] ) ? $args['links'] : [];
$spd_action   = isset( $args['action'] ) ? (string) $args['action'] : '';
$spd_nonce    = isset( $args['nonce'] ) ? (string) $args['nonce'] : '';
$spd_started  = isset( $args['started'] ) ? (string) $args['started'] : '';
$spd_min      = isset( $args['min_password'] ) ? absint( $args['min_password'] ) : 8;
$spd_can_list = ! empty( $args['can_list'] );
$spd_email    = isset( $spd_values['email'] ) ? (string) $spd_values['email'] : '';

$spd_link = static function ( $key ) use ( $spd_links ) {
	return isset( $spd_links[ $key ] ) ? (string) $spd_links[ $key ] : '';
};
$spd_pw_error = isset( $spd_errors['password'] ) ? (string) $spd_errors['password'] : '';
?>
<div class="spd-join">
	<?php if ( ! empty( $spd_errors['form'] ) ) : ?>
		<div class="spd-join__notice spd-join__notice--error" role="alert"><?php echo esc_html( $spd_errors['form'] ); ?></div>
	<?php endif; ?>

	<?php if ( 'member' === $spd_view ) : ?>
		<div class="spd-join__card">
			<?php if ( 'welcome' === $spd_flag ) : ?>
				<div class="spd-join__notice spd-join__notice--success" role="status"><?php esc_html_e( 'Welcome! You are now a member of the Slimming Plus community.', 'slimming-plus' ); ?></div>
				<h2 class="spd-join__title"><?php esc_html_e( 'Your next steps', 'slimming-plus' ); ?></h2>
			<?php else : ?>
				<h2 class="spd-join__title"><?php esc_html_e( 'You are already a member', 'slimming-plus' ); ?></h2>
			<?php endif; ?>
			<ol class="spd-join__steps">
				<li>
					<strong><?php esc_html_e( 'Say hello', 'slimming-plus' ); ?></strong>
					<?php esc_html_e( 'See what other members are talking about.', 'slimming-plus' ); ?>
					<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'community' ) ); ?>"><?php esc_html_e( 'Go to the community', 'slimming-plus' ); ?></a>
				</li>
				<?php if ( $spd_link( 'profile' ) ) : ?>
					<li>
						<strong><?php esc_html_e( 'Your profile', 'slimming-plus' ); ?></strong>
						<?php esc_html_e( 'Add a photo and a few words about yourself.', 'slimming-plus' ); ?>
						<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'profile' ) ); ?>"><?php esc_html_e( 'My profile', 'slimming-plus' ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( $spd_link( 'professional' ) && ! $spd_can_list ) : ?>
					<li>
						<strong><?php esc_html_e( 'Are you a professional too?', 'slimming-plus' ); ?></strong>
						<?php esc_html_e( 'Add or claim a directory listing with this same account.', 'slimming-plus' ); ?>
						<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'professional' ) ); ?>"><?php esc_html_e( 'Become a professional', 'slimming-plus' ); ?></a>
					</li>
				<?php endif; ?>
			</ol>
		</div>

	<?php elseif ( 'sent' === $spd_view ) : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'Check your inbox', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'We have sent you an e-mail. Click the link in it to open your account. The link works for 24 hours.', 'slimming-plus' ); ?></p>
			<p class="spd-join__muted">
				<?php esc_html_e( 'No e-mail after a few minutes? Check your spam folder, or', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_action ); ?>"><?php esc_html_e( 'fill in the form again', 'slimming-plus' ); ?></a>.
			</p>
		</div>

	<?php elseif ( 'expired' === $spd_view ) : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'This link no longer works', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'It was already used, or it is too old. If you have opened your account, sign in. If not, please fill in the form again.', 'slimming-plus' ); ?></p>
			<p>
				<a class="button spd-join__button" href="<?php echo esc_url( $spd_action ); ?>"><?php esc_html_e( 'Join the community', 'slimming-plus' ); ?></a>
				<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'slimming-plus' ); ?></a>
			</p>
		</div>

	<?php elseif ( 'confirm' === $spd_view ) : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'Open your account', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'Enter the password you chose when you joined. You will be signed in straight away.', 'slimming-plus' ); ?></p>
			<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form" novalidate>
				<input type="hidden" name="spd_join_action" value="confirm">
				<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
				<div class="spd-join__field">
					<label for="spd_confirm_email"><?php esc_html_e( 'E-mail', 'slimming-plus' ); ?></label>
					<input type="email" id="spd_confirm_email" value="<?php echo esc_attr( $spd_email ); ?>" autocomplete="username" readonly>
				</div>
				<div class="spd-join__field">
					<label for="spd_password"><?php esc_html_e( 'Password', 'slimming-plus' ); ?></label>
					<div class="spd-join__password">
						<input type="password" id="spd_password" name="spd_password" maxlength="128" autocomplete="current-password" required
							<?php echo '' !== $spd_pw_error ? 'aria-invalid="true" aria-describedby="spd_password_error"' : ''; ?>>
						<button type="button" class="spd-join__toggle" data-spd-toggle="spd_password" data-show="<?php esc_attr_e( 'Show', 'slimming-plus' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'slimming-plus' ); ?>" aria-label="<?php esc_attr_e( 'Show password', 'slimming-plus' ); ?>" aria-pressed="false" hidden><?php esc_html_e( 'Show', 'slimming-plus' ); ?></button>
					</div>
					<?php if ( '' !== $spd_pw_error ) : ?>
						<span class="spd-join__error" id="spd_password_error"><?php echo esc_html( $spd_pw_error ); ?></span>
					<?php endif; ?>
				</div>
				<button type="submit" class="spd-join__button"><?php esc_html_e( 'Confirm and sign in', 'slimming-plus' ); ?></button>
				<p class="spd-join__muted">
					<?php esc_html_e( 'Forgot it already?', 'slimming-plus' ); ?>
					<a href="<?php echo esc_url( remove_query_arg( 'spd_confirm', $spd_action ) ); ?>"><?php esc_html_e( 'Fill in the form again', 'slimming-plus' ); ?></a>
				</p>
			</form>
		</div>

	<?php else : ?>
		<div class="spd-join__card">
			<h2 class="spd-join__title"><?php esc_html_e( 'Join Slimming Plus for free', 'slimming-plus' ); ?></h2>
			<p><?php esc_html_e( 'One account for everything: the community, and the directory if you are a professional.', 'slimming-plus' ); ?></p>
			<p class="spd-join__muted">
				<?php esc_html_e( 'Already have an account?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_link( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'slimming-plus' ); ?></a>
			</p>

			<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form" novalidate>
				<input type="hidden" name="spd_join_action" value="community">
				<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
				<input type="hidden" name="spd_t" value="<?php echo esc_attr( $spd_started ); ?>">

				<?php include SPD_PATH . 'templates/join-person-fields.php'; ?>

				<div class="spd-join__field">
					<label for="spd_password"><?php esc_html_e( 'Password', 'slimming-plus' ); ?></label>
					<div class="spd-join__password">
						<input type="password" id="spd_password" name="spd_password" minlength="<?php echo esc_attr( (string) $spd_min ); ?>" maxlength="128" autocomplete="new-password" required
							aria-describedby="spd_password_hint<?php echo '' !== $spd_pw_error ? ' spd_password_error' : ''; ?>" <?php echo '' !== $spd_pw_error ? 'aria-invalid="true"' : ''; ?>>
						<button type="button" class="spd-join__toggle" data-spd-toggle="spd_password" data-show="<?php esc_attr_e( 'Show', 'slimming-plus' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'slimming-plus' ); ?>" aria-label="<?php esc_attr_e( 'Show password', 'slimming-plus' ); ?>" aria-pressed="false" hidden><?php esc_html_e( 'Show', 'slimming-plus' ); ?></button>
					</div>
					<?php if ( '' !== $spd_pw_error ) : ?>
						<span class="spd-join__error" id="spd_password_error"><?php echo esc_html( $spd_pw_error ); ?></span>
					<?php endif; ?>
					<span class="spd-join__hint" id="spd_password_hint">
						<?php
						/* translators: %d: number of characters */
						echo esc_html( sprintf( __( 'At least %d characters.', 'slimming-plus' ), $spd_min ) );
						?>
					</span>
				</div>

				<?php include SPD_PATH . 'templates/join-terms-field.php'; ?>

				<button type="submit" class="spd-join__button"><?php esc_html_e( 'Join now', 'slimming-plus' ); ?></button>
				<p class="spd-join__muted"><?php esc_html_e( 'We will e-mail you a link to confirm your address. Nobody has to approve your membership.', 'slimming-plus' ); ?></p>
			</form>

			<?php if ( $spd_link( 'professional' ) ) : ?>
				<p class="spd-join__muted">
					<?php esc_html_e( 'Health or wellbeing professional?', 'slimming-plus' ); ?>
					<a href="<?php echo esc_url( $spd_link( 'professional' ) ); ?>"><?php esc_html_e( 'Join as a professional', 'slimming-plus' ); ?></a>
					<?php esc_html_e( 'to be listed in the directory. That account opens the community too.', 'slimming-plus' ); ?>
				</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
