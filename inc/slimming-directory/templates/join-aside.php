<?php
/**
 * Side panel of the joining form (community-join.php, view "form"): title and what happens next.
 * Loaded with load_template(), reads $args: professional (bool, can people choose that profile?).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_steps = [
	[
		'title' => __( 'Fill in the form', 'slimming-plus' ),
		'text'  => __( 'Just your name, e-mail and a password.', 'slimming-plus' ),
	],
	[
		'title' => __( 'Confirm your e-mail', 'slimming-plus' ),
		'text'  => __( 'Click the link we send you. Nobody has to approve your membership.', 'slimming-plus' ),
	],
	! empty( $args['professional'] ) ? [
		'title' => __( 'Choose your profile', 'slimming-plus' ),
		'text'  => __( 'Community member, or health and wellbeing professional with a directory listing.', 'slimming-plus' ),
	] : [
		'title' => __( 'Say hello', 'slimming-plus' ),
		'text'  => __( 'Join the community and see what other members are talking about.', 'slimming-plus' ),
	],
];
?>
<div class="spd-signup__aside">
	<h1 class="spd-signup__title"><?php esc_html_e( 'Join Slimming Plus for free', 'slimming-plus' ); ?></h1>
	<p class="spd-signup__lead"><?php esc_html_e( 'One account and one login for everyone, community members and professionals.', 'slimming-plus' ); ?></p>
	<ol class="spd-signup__steps">
		<?php foreach ( $spd_steps as $spd_index => $spd_step ) : ?>
			<li>
				<span class="spd-signup__number" aria-hidden="true"><?php echo esc_html( (string) ( $spd_index + 1 ) ); ?></span>
				<div>
					<strong><?php echo esc_html( $spd_step['title'] ); ?></strong>
					<span><?php echo esc_html( $spd_step['text'] ); ?></span>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
	<svg class="spd-signup__art" viewBox="50 24 304 134" aria-hidden="true" focusable="false">
		<circle cx="70" cy="54" r="19" fill="#0078c8"/>
		<circle cx="70" cy="48" r="7" fill="#fff"/><path d="M57 65c2-7 7-10 13-10s11 3 13 10" fill="#fff"/>
		<path d="M112 28h150a14 14 0 0 1 14 14v24a14 14 0 0 1-14 14H116l-14 9V42a14 14 0 0 1 10-14z" fill="#fff"/>
		<rect x="120" y="43" width="128" height="7" rx="3.5" fill="#a9c9e4"/><rect x="120" y="58" width="84" height="7" rx="3.5" fill="#d3e4f2"/>
		<circle cx="330" cy="118" r="19" fill="#00a9e8"/>
		<circle cx="330" cy="112" r="7" fill="#fff"/><path d="M317 129c2-7 7-10 13-10s11 3 13 10" fill="#fff"/>
		<path d="M288 94H152a14 14 0 0 0-14 14v22a14 14 0 0 0 14 14h132l14 9v-45a14 14 0 0 0-10-14z" fill="#0078c8"/>
		<rect x="156" y="108" width="112" height="7" rx="3.5" fill="#d9ecf9"/><rect x="156" y="123" width="70" height="7" rx="3.5" fill="#7dbde8"/>
		<circle cx="268" cy="80" r="14" fill="#fff" stroke="#001058" stroke-width="3"/>
		<path d="M268 87c-5-3.4-7.5-6-7.5-9a3.9 3.9 0 0 1 7.5-1.6 3.9 3.9 0 0 1 7.5 1.6c0 3-2.5 5.6-7.5 9z" fill="#e0436a"/>
	</svg>
</div>
