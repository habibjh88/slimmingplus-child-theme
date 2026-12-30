<?php
/**
 * "Become a professional" panel on a community member's empty Listings page (src/Cl/EmptyListings.php).
 *
 * Reads $args only: action (URL of the join page, which handles the form), nonce, listings (URL of
 * the directory, or '').
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_action   = isset( $args['action'] ) && is_string( $args['action'] ) ? $args['action'] : '';
$spd_nonce    = isset( $args['nonce'] ) && is_string( $args['nonce'] ) ? $args['nonce'] : '';
$spd_listings = isset( $args['listings'] ) && is_string( $args['listings'] ) ? $args['listings'] : '';

if ( '' === $spd_action || '' === $spd_nonce ) {
	return;
}

$spd_steps = [
	[
		'title' => __( 'Switch your account', 'slimming-plus' ),
		'text'  => __( 'Your login and community profile stay the same.', 'slimming-plus' ),
	],
	[
		'title' => __( 'Create or claim a listing', 'slimming-plus' ),
		'text'  => __( 'Add your services and the areas you cover.', 'slimming-plus' ),
	],
	[
		'title' => __( 'We check it', 'slimming-plus' ),
		'text'  => __( 'Once approved, people can find you in the directory.', 'slimming-plus' ),
	],
];
?>
<section class="spd-become" aria-labelledby="spd-become-title">
	<header class="spd-become__head">
		<span class="spd-become__icon">
			<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M8.5 7.5V6a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v1.5M3.5 12.5h17"/></svg>
		</span>
		<div class="spd-become__intro">
			<h3 class="spd-become__title" id="spd-become-title"><?php esc_html_e( 'Do you offer professional services?', 'slimming-plus' ); ?></h3>
			<p class="spd-become__text"><?php esc_html_e( 'You have a community account. To appear in the directory, switch to a professional account and create your free listing.', 'slimming-plus' ); ?></p>
		</div>
	</header>

	<ol class="spd-become__steps">
		<?php foreach ( $spd_steps as $spd_index => $spd_step ) : ?>
			<li class="spd-become__step">
				<span class="spd-become__number" aria-hidden="true"><?php echo absint( $spd_index + 1 ); ?></span>
				<div>
					<h4 class="spd-become__name"><?php echo esc_html( $spd_step['title'] ); ?></h4>
					<p class="spd-become__desc"><?php echo esc_html( $spd_step['text'] ); ?></p>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>

	<div class="spd-become__actions">
		<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-become__form">
			<input type="hidden" name="spd_join_action" value="become">
			<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">
			<button type="submit" class="spd-become__button"><?php esc_html_e( 'Become a professional', 'slimming-plus' ); ?></button>
		</form>
		<?php if ( '' !== $spd_listings ) : ?>
			<p class="spd-become__other">
				<?php esc_html_e( 'Looking for help instead?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_listings ); ?>"><?php esc_html_e( 'Find a professional', 'slimming-plus' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</section>
