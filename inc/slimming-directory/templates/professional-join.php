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
				<li>
					<strong><?php esc_html_e( 'Community', 'slimming-plus' ); ?></strong>
					<?php esc_html_e( 'Your account also opens the community, with the same login.', 'slimming-plus' ); ?>
					<a class="spd-join__link" href="<?php echo esc_url( $spd_link( 'home' ) ); ?>"><?php esc_html_e( 'Go to the community', 'slimming-plus' ); ?></a>
				</li>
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
			<p><?php esc_html_e( 'Create your account, then claim your listing or add a new one. The same account and login also open the Slimming Plus community.', 'slimming-plus' ); ?></p>
			<p class="spd-join__muted">
				<?php esc_html_e( 'Already have an account?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_link( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'slimming-plus' ); ?></a>
				<?php esc_html_e( 'and choose "Become a professional". You do not need a second account.', 'slimming-plus' ); ?>
			</p>
			<?php if ( $spd_link( 'community' ) ) : ?>
				<p class="spd-join__muted">
					<?php esc_html_e( 'Not a professional?', 'slimming-plus' ); ?>
					<a href="<?php echo esc_url( $spd_link( 'community' ) ); ?>"><?php esc_html_e( 'Join the community', 'slimming-plus' ); ?></a>
				</p>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-join__form" novalidate>
				<input type="hidden" name="spd_join_action" value="join">
				<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
				<input type="hidden" name="spd_t" value="<?php echo esc_attr( $spd_started ); ?>">

				<?php
				include SPD_PATH . 'templates/join-person-fields.php';
				include SPD_PATH . 'templates/join-terms-field.php';
				?>

				<button type="submit" class="spd-join__button"><?php esc_html_e( 'Create my account', 'slimming-plus' ); ?></button>
				<p class="spd-join__muted"><?php esc_html_e( 'We will e-mail you a link to choose your password.', 'slimming-plus' ); ?></p>
			</form>
		</div>
	<?php endif; ?>
</div>
