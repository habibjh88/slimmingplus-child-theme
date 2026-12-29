<?php
/**
 * The joining page for everyone ([spd_community_join]).
 *
 * Reads everything from $args (set by CommunityJoin::render()):
 * view (form|sent|confirm|expired|choose|member), flag, errors, values, action, links, nonce, started,
 * min_password, can_list, name.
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
$spd_name     = isset( $args['name'] ) ? trim( (string) $args['name'] ) : '';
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

	<?php if ( 'choose' === $spd_view ) : ?>
		<?php
		load_template(
			SPD_PATH . 'templates/join-choose.php',
			false,
			[
				'name'   => $spd_name,
				'action' => $spd_action,
				'nonce'  => $spd_nonce,
			]
		);
		?>

	<?php elseif ( 'member' === $spd_view ) : ?>
		<?php
		$spd_new = 'welcome' === $spd_flag;
		if ( ! $spd_new ) {
			$spd_heading = __( 'You are already a member', 'slimming-plus' );
		} elseif ( '' !== $spd_name ) {
			/* translators: %s: first name */
			$spd_heading = sprintf( __( 'Welcome, %s!', 'slimming-plus' ), $spd_name );
		} else {
			$spd_heading = __( 'Welcome!', 'slimming-plus' );
		}
		load_template(
			SPD_PATH . 'templates/join-steps.php',
			false,
			[
				'done'  => $spd_new,
				'title' => $spd_heading,
				'text'  => $spd_new ? __( 'You are now a member of the Slimming Plus community.', 'slimming-plus' ) : __( 'You are signed in. Here is what you can do next.', 'slimming-plus' ),
				'steps' => [
					[
						'icon'  => 'chat',
						'title' => __( 'Say hello', 'slimming-plus' ),
						'text'  => __( 'See what other members are talking about.', 'slimming-plus' ),
						'url'   => $spd_link( 'community' ),
						'label' => __( 'Go to the community', 'slimming-plus' ),
					],
					[
						'icon'  => 'user',
						'title' => __( 'Your profile', 'slimming-plus' ),
						'text'  => __( 'Add a photo and a few words about yourself.', 'slimming-plus' ),
						'url'   => $spd_link( 'profile' ),
						'label' => __( 'My profile', 'slimming-plus' ),
					],
					[
						'icon'  => 'briefcase',
						'title' => __( 'Are you a professional too?', 'slimming-plus' ),
						'text'  => __( 'Add or claim a directory listing with this same account.', 'slimming-plus' ),
						'url'   => $spd_can_list ? '' : $spd_link( 'professional' ),
						'label' => __( 'Become a professional', 'slimming-plus' ),
					],
					// Professionals and staff only (CommunityJoin::links()): first listing, or the ones they have.
					[
						'icon'  => 'plus',
						'title' => __( 'Your directory listing', 'slimming-plus' ),
						'text'  => __( 'Create your free listing. We check every listing before it goes live.', 'slimming-plus' ),
						'url'   => $spd_link( 'form' ),
						'label' => __( 'Create your listing', 'slimming-plus' ),
					],
					[
						'icon'  => 'search',
						'title' => __( 'Already listed?', 'slimming-plus' ),
						'text'  => __( 'Find your listing in the directory and claim it.', 'slimming-plus' ),
						'url'   => $spd_link( 'directory' ),
						'label' => __( 'Search the directory', 'slimming-plus' ),
					],
					[
						'icon'  => 'briefcase',
						'title' => __( 'Your directory listing', 'slimming-plus' ),
						'text'  => __( 'Edit your listing and see its status.', 'slimming-plus' ),
						'url'   => $spd_link( 'my_listings' ),
						'label' => __( 'My listings', 'slimming-plus' ),
					],
				],
			]
		);
		?>

	<?php elseif ( 'sent' === $spd_view ) : ?>
		<div class="spd-join__card spd-join__card--solo">
			<span class="spd-join__badge" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7.5l8 6 8-6"/></svg></span>
			<h1 class="spd-join__title"><?php esc_html_e( 'Check your inbox', 'slimming-plus' ); ?></h1>
			<p><?php esc_html_e( 'We have sent you an e-mail. Click the link in it to open your account. The link works for 24 hours.', 'slimming-plus' ); ?></p>
			<p class="spd-join__muted">
				<?php esc_html_e( 'No e-mail after a few minutes? Check your spam folder, or', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_action ); ?>"><?php esc_html_e( 'fill in the form again', 'slimming-plus' ); ?></a>.
			</p>
		</div>

	<?php elseif ( 'expired' === $spd_view ) : ?>
		<div class="spd-join__card spd-join__card--solo">
			<span class="spd-join__badge" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
			<h1 class="spd-join__title"><?php esc_html_e( 'This link no longer works', 'slimming-plus' ); ?></h1>
			<p><?php esc_html_e( 'It was already used, or it is too old. If you have opened your account, sign in. If not, please fill in the form again.', 'slimming-plus' ); ?></p>
			<p>
				<a class="button spd-join__button" href="<?php echo esc_url( $spd_action ); ?>"><?php esc_html_e( 'Join Slimming Plus', 'slimming-plus' ); ?></a>
				<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'slimming-plus' ); ?></a>
			</p>
		</div>

	<?php elseif ( 'confirm' === $spd_view ) : ?>
		<div class="spd-join__card spd-join__card--solo">
			<span class="spd-join__badge" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg></span>
			<h1 class="spd-join__title"><?php esc_html_e( 'Open your account', 'slimming-plus' ); ?></h1>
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
		<div class="spd-signup">
			<?php load_template( SPD_PATH . 'templates/join-aside.php', false, [ 'professional' => '' !== $spd_link( 'professional' ) ] ); ?>
			<div class="spd-signup__main">
				<h2 class="spd-join__title"><?php esc_html_e( 'Create your account', 'slimming-plus' ); ?></h2>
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
						<span class="spd-join__hint" id="spd_password_hint" data-spd-min="<?php echo esc_attr( (string) $spd_min ); ?>">
							<?php
							/* translators: %d: number of characters */
							echo esc_html( sprintf( __( 'At least %d characters.', 'slimming-plus' ), $spd_min ) );
							?>
						</span>
					</div>

					<?php include SPD_PATH . 'templates/join-terms-field.php'; ?>

					<button type="submit" class="spd-join__button"><?php esc_html_e( 'Join now', 'slimming-plus' ); ?></button>
					<p class="spd-join__muted"><?php esc_html_e( 'We will e-mail you a link to confirm your address.', 'slimming-plus' ); ?></p>
				</form>
			</div>
		</div>
	<?php endif; ?>
</div>
