<?php
/**
 * "Choose your profile" screen after joining (community-join.php, view "choose").
 * Loaded with load_template(), reads everything from $args: name, action, nonce.
 *
 * Two plain submit buttons, so it works without JavaScript.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_name   = isset( $args['name'] ) ? trim( (string) $args['name'] ) : '';
$spd_action = isset( $args['action'] ) ? (string) $args['action'] : '';
$spd_nonce  = isset( $args['nonce'] ) ? (string) $args['nonce'] : '';

$spd_profiles = [
	'member'       => [
		'title'  => __( 'Community member', 'slimming-plus' ),
		'text'   => __( 'For anyone looking for support and advice.', 'slimming-plus' ),
		'points' => [
			__( 'Join groups and conversations', 'slimming-plus' ),
			__( 'Share your progress and get support', 'slimming-plus' ),
			__( 'Find professionals and save your favourites', 'slimming-plus' ),
		],
		'button' => __( 'Continue as a member', 'slimming-plus' ),
	],
	'professional' => [
		'title'  => __( 'Professional', 'slimming-plus' ),
		'text'   => __( 'For people who offer health or wellbeing services.', 'slimming-plus' ),
		'points' => [
			__( 'Get your own page in the directory', 'slimming-plus' ),
			__( 'Add a free listing or claim an existing one', 'slimming-plus' ),
			__( 'Use everything in the community too', 'slimming-plus' ),
		],
		'button' => __( 'Continue as a professional', 'slimming-plus' ),
	],
];
?>
<section class="spd-choose">
	<header class="spd-choose__head">
		<h1 class="spd-choose__title">
			<?php
			/* translators: %s: first name */
			echo esc_html( '' !== $spd_name ? sprintf( __( 'Welcome, %s!', 'slimming-plus' ), $spd_name ) : __( 'Welcome!', 'slimming-plus' ) );
			?>
		</h1>
		<p class="spd-choose__lead"><?php esc_html_e( 'Your account is open. How would you like to use Slimming Plus?', 'slimming-plus' ); ?></p>
	</header>

	<form method="post" action="<?php echo esc_url( $spd_action ); ?>" class="spd-choose__form">
		<input type="hidden" name="spd_join_action" value="choose">
		<input type="hidden" name="spd_join_nonce" value="<?php echo esc_attr( $spd_nonce ); ?>">

		<?php foreach ( $spd_profiles as $spd_key => $spd_profile ) : ?>
			<div class="spd-choose__option spd-choose__option--<?php echo esc_attr( $spd_key ); ?>">
				<div class="spd-choose__art" aria-hidden="true">
					<?php if ( 'member' === $spd_key ) : ?>
						<svg viewBox="0 0 400 168" focusable="false">
							<circle cx="70" cy="54" r="21" fill="#0078c8"/>
							<circle cx="70" cy="48" r="7" fill="#fff"/><path d="M57 65c2-7 7-10 13-10s11 3 13 10" fill="#fff"/>
							<path d="M112 28h150a14 14 0 0 1 14 14v24a14 14 0 0 1-14 14H116l-14 9V42a14 14 0 0 1 10-14z" fill="#fff"/>
							<rect x="120" y="43" width="128" height="7" rx="3.5" fill="#a9c9e4"/><rect x="120" y="58" width="84" height="7" rx="3.5" fill="#d3e4f2"/>
							<circle cx="330" cy="118" r="21" fill="#00a9e8"/>
							<circle cx="330" cy="112" r="7" fill="#fff"/><path d="M317 129c2-7 7-10 13-10s11 3 13 10" fill="#fff"/>
							<path d="M288 94H152a14 14 0 0 0-14 14v22a14 14 0 0 0 14 14h132l14 9v-45a14 14 0 0 0-10-14z" fill="#0b3f86"/>
							<rect x="156" y="108" width="112" height="7" rx="3.5" fill="#8fc6ee"/><rect x="156" y="123" width="70" height="7" rx="3.5" fill="#4b86bf"/>
							<circle cx="268" cy="80" r="14" fill="#fff" stroke="#d9ecf9" stroke-width="3"/>
							<path d="M268 87c-5-3.4-7.5-6-7.5-9a3.9 3.9 0 0 1 7.5-1.6 3.9 3.9 0 0 1 7.5 1.6c0 3-2.5 5.6-7.5 9z" fill="#e0436a"/>
						</svg>
					<?php else : ?>
						<svg viewBox="0 0 400 168" preserveAspectRatio="xMidYMax meet" focusable="false">
							<rect x="78" y="28" width="244" height="150" rx="12" fill="#fff"/>
							<rect x="96" y="46" width="66" height="76" rx="8" fill="#cfe6f7"/>
							<circle cx="129" cy="76" r="13" fill="#0078c8"/><path d="M104 122c2-18 12-27 25-27s23 9 25 27z" fill="#0078c8"/>
							<rect x="178" y="50" width="88" height="10" rx="5" fill="#0b2a66"/>
							<circle cx="284" cy="55" r="10" fill="#1f8a4c"/><path d="M279.5 55.2l3.2 3.2 5.8-6.2" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
							<rect x="178" y="70" width="60" height="7" rx="3.5" fill="#a9c9e4"/>
							<path d="M184 89a6 6 0 0 1 6 6c0 4-6 10-6 10s-6-6-6-10a6 6 0 0 1 6-6z" fill="#00a9e8"/><circle cx="184" cy="95" r="2.2" fill="#fff"/>
							<rect x="197" y="92" width="74" height="7" rx="3.5" fill="#d3e4f2"/>
							<rect x="96" y="136" width="208" height="22" rx="6" fill="#0078c8"/><rect x="168" y="144" width="64" height="6" rx="3" fill="#fff"/>
						</svg>
					<?php endif; ?>
				</div>
				<div class="spd-choose__body">
					<h2 class="spd-choose__name"><?php echo esc_html( $spd_profile['title'] ); ?></h2>
					<p class="spd-choose__text"><?php echo esc_html( $spd_profile['text'] ); ?></p>
					<ul class="spd-choose__points">
						<?php foreach ( $spd_profile['points'] as $spd_point ) : ?>
							<li>
								<svg viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4.5 10.5l3.5 3.5 7.5-8"/></svg>
								<span><?php echo esc_html( $spd_point ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<button type="submit" name="spd_profile" value="<?php echo esc_attr( $spd_key ); ?>" class="spd-choose__button"><?php echo esc_html( $spd_profile['button'] ); ?></button>
				</div>
			</div>
		<?php endforeach; ?>
	</form>

	<p class="spd-choose__note"><?php esc_html_e( 'Not sure? Continue as a member. You can become a professional later with the same account.', 'slimming-plus' ); ?></p>
</section>
