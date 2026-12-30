<?php
/**
 * Visitors' home page: login and registration (Elementor\LoginRegisterWidget).
 *
 * Reads $args: logo (escaped HTML), text (function: widget text by control name), view
 * ('' | form | sent), register (args of registration-form.php, empty = no registration), signed_in.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_text     = $args['text'];
$spd_register = $args['register'];
$spd_view     = $args['view'];
$spd_open     = $spd_register && '' !== $spd_view ? 'register' : 'login';
$spd_home     = home_url( '/' );
?>
<div class="spd-join spd-home<?php echo $spd_register ? '' : ' spd-home--login-only'; ?>" data-spd-view="<?php echo esc_attr( $spd_open ); ?>">
	<div class="spd-home__inner">
		<div class="spd-home__brand">
			<?php echo $args['logo']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in LoginRegisterWidget::logo_html(). ?>
			<?php if ( '' !== $spd_text( 'tagline' ) ) : ?>
				<h1 class="spd-home__tagline"><?php echo esc_html( $spd_text( 'tagline' ) ); ?></h1>
			<?php endif; ?>
		</div>

		<?php if ( $args['signed_in'] ) : ?>
			<div class="spd-home__login">
				<p><?php esc_html_e( 'You are signed in.', 'slimming-plus' ); ?></p>
				<a class="button spd-join__button" href="<?php echo esc_url( $spd_home ); ?>"><?php esc_html_e( 'Go to the community', 'slimming-plus' ); ?></a>
			</div>
		<?php else : ?>
			<?php if ( $spd_register ) : ?>
				<nav class="spd-home__switch" aria-label="<?php esc_attr_e( 'Log in or create an account', 'slimming-plus' ); ?>">
					<a href="<?php echo esc_url( $spd_home ); ?>" data-spd-open="login" <?php echo 'login' === $spd_open ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $spd_text( 'login_title' ) ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'join', 'now', $spd_home ) ); ?>" data-spd-open="register" <?php echo 'register' === $spd_open ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $spd_text( 'register_title' ) ); ?></a>
				</nav>
			<?php endif; ?>

			<section class="spd-home__login" aria-label="<?php echo esc_attr( $spd_text( 'login_title' ) ); ?>">
				<h2 class="spd-join__title"><?php echo esc_html( $spd_text( 'login_title' ) ); ?></h2>
				<form method="post" action="<?php echo esc_url( site_url( 'wp-login.php', 'login_post' ) ); ?>" class="spd-home__form">
					<input type="hidden" name="redirect_to" value="<?php echo esc_url( $spd_home ); ?>">
					<div class="spd-join__field">
						<label for="spd_login_user"><?php echo esc_html( $spd_text( 'login_user' ) ); ?></label>
						<input type="text" id="spd_login_user" name="log" autocomplete="username" autocapitalize="none" spellcheck="false" required>
					</div>
					<div class="spd-join__field">
						<label for="spd_login_password"><?php echo esc_html( $spd_text( 'login_password' ) ); ?></label>
						<div class="spd-join__password">
							<input type="password" id="spd_login_password" name="pwd" autocomplete="current-password" required>
							<button type="button" class="spd-join__toggle" data-spd-toggle="spd_login_password" data-show="<?php esc_attr_e( 'Show', 'slimming-plus' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'slimming-plus' ); ?>" aria-label="<?php esc_attr_e( 'Show password', 'slimming-plus' ); ?>" aria-pressed="false" hidden><?php esc_html_e( 'Show', 'slimming-plus' ); ?></button>
						</div>
					</div>
					<div class="spd-home__row">
						<label class="spd-home__remember"><input type="checkbox" name="rememberme" value="forever"> <span><?php echo esc_html( $spd_text( 'login_remember' ) ); ?></span></label>
						<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php echo esc_html( $spd_text( 'login_lost' ) ); ?></a>
					</div>
					<button type="submit" class="spd-join__button"><?php echo esc_html( $spd_text( 'login_button' ) ); ?></button>
				</form>
			</section>

			<?php if ( $spd_register ) : ?>
				<section class="spd-home__register" aria-label="<?php echo esc_attr( $spd_text( 'register_title' ) ); ?>">
					<?php if ( 'sent' === $spd_view ) : ?>
						<div class="spd-home__sent" role="status">
							<span class="spd-join__badge" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7.5l8 6 8-6"/></svg></span>
							<h2 class="spd-join__title"><?php esc_html_e( 'Check your inbox', 'slimming-plus' ); ?></h2>
							<p><?php esc_html_e( 'We have sent you an e-mail. Click the link in it to open your account. The link works for 24 hours.', 'slimming-plus' ); ?></p>
							<p class="spd-join__muted">
								<?php esc_html_e( 'No e-mail after a few minutes? Check your spam folder, or', 'slimming-plus' ); ?>
								<a href="<?php echo esc_url( add_query_arg( 'join', 'now', $spd_home ) ); ?>"><?php esc_html_e( 'fill in the form again', 'slimming-plus' ); ?></a>.
							</p>
						</div>
					<?php else : ?>
						<h2 class="spd-join__title"><?php echo esc_html( $spd_text( 'register_title' ) ); ?></h2>
						<?php load_template( SPD_PATH . 'templates/registration-form.php', false, $spd_register ); ?>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
