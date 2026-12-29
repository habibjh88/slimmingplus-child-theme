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
		<div class="spd-join__card">
			<h2 class="spd-join__title">
				<?php
				/* translators: %s: first name */
				echo esc_html( '' !== $spd_name ? sprintf( __( 'Welcome, %s! Choose your profile', 'slimming-plus' ), $spd_name ) : __( 'Welcome! Choose your profile', 'slimming-plus' ) );
				?>
			</h2>
			<p><?php esc_html_e( 'Your account is open. How would you like to use Slimming Plus?', 'slimming-plus' ); ?></p>
			<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form">
				<input type="hidden" name="spd_join_action" value="choose">
				<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
				<div class="spd-join__choices">
					<div class="spd-join__choice">
						<h3 class="spd-join__choice-title"><?php esc_html_e( 'Community member', 'slimming-plus' ); ?></h3>
						<p><?php esc_html_e( 'Get support, join groups and find trusted professionals.', 'slimming-plus' ); ?></p>
						<button type="submit" name="spd_profile" value="member" class="spd-join__button"><?php esc_html_e( 'Continue as a member', 'slimming-plus' ); ?></button>
					</div>
					<div class="spd-join__choice">
						<h3 class="spd-join__choice-title"><?php esc_html_e( 'Professional', 'slimming-plus' ); ?></h3>
						<p><?php esc_html_e( 'List your services in the directory, and use the community too.', 'slimming-plus' ); ?></p>
						<button type="submit" name="spd_profile" value="professional" class="spd-join__button"><?php esc_html_e( 'Continue as a professional', 'slimming-plus' ); ?></button>
					</div>
				</div>
				<p class="spd-join__muted"><?php esc_html_e( 'Not sure? Continue as a member. You can become a professional later with the same account.', 'slimming-plus' ); ?></p>
			</form>
		</div>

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
				],
			]
		);
		?>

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
				<a class="button spd-join__button" href="<?php echo esc_url( $spd_action ); ?>"><?php esc_html_e( 'Join Slimming Plus', 'slimming-plus' ); ?></a>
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
			<p><?php esc_html_e( 'One form and one login for everyone, community members and professionals.', 'slimming-plus' ); ?></p>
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
				<p class="spd-join__muted"><?php esc_html_e( 'Health or wellbeing professional? Use this form too. Once your account is open, choose "Professional" to add or claim your directory listing.', 'slimming-plus' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
