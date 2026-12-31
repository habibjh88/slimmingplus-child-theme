<?php
/**
 * Overview of the business area (src/Cl/BusinessArea.php), at the top of CL's account dashboard.
 *
 * Reads $args only: name, switch_back (URL for an admin viewing this account, '' otherwise), welcome (bool), no_community (bool), note (admin note, limited HTML),
 * listings (list of { title, image (HTML from WordPress), state, edit, view }), more (bool),
 * links { form, directory, listings, packages, payments, account, community } ('' = not available).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_name     = isset( $args['name'] ) ? (string) $args['name'] : '';
$spd_welcome  = ! empty( $args['welcome'] );
$spd_note     = isset( $args['note'] ) ? trim( (string) $args['note'] ) : '';
$spd_listings = isset( $args['listings'] ) && is_array( $args['listings'] ) ? $args['listings'] : [];
$spd_links    = isset( $args['links'] ) && is_array( $args['links'] ) ? $args['links'] : [];
$spd_link     = static function ( $key ) use ( $spd_links ) {
	return isset( $spd_links[ $key ] ) ? (string) $spd_links[ $key ] : '';
};

// State of a listing: label, explanation, style.
$spd_states = [
	'publish'      => [ __( 'Live', 'slimming-plus' ), __( 'People can find you in the directory.', 'slimming-plus' ), 'live' ],
	'pending'      => [ __( 'Being checked', 'slimming-plus' ), __( 'We check every listing before it goes live.', 'slimming-plus' ), 'wait' ],
	'draft'        => [ __( 'Not finished', 'slimming-plus' ), __( 'Complete your listing and send it to us.', 'slimming-plus' ), 'wait' ],
	'rtcl-expired' => [ __( 'Expired', 'slimming-plus' ), __( 'This listing is no longer shown in the directory.', 'slimming-plus' ), 'off' ],
];

$spd_first = $spd_listings ? reset( $spd_listings ) : null;
$spd_edit  = $spd_first && 1 === count( $spd_listings ) ? (string) $spd_first['edit'] : '';

$spd_tiles = [
	[
		'icon'  => 'profile',
		'title' => __( 'Business profile', 'slimming-plus' ),
		'text'  => __( 'Your description, photos, video, qualifications, memberships and contact details.', 'slimming-plus' ),
		'url'   => $spd_first ? ( '' !== $spd_edit ? $spd_edit : $spd_link( 'listings' ) ) : $spd_link( 'form' ),
		'label' => $spd_first ? __( 'Edit profile', 'slimming-plus' ) : __( 'Add your details', 'slimming-plus' ),
	],
	[
		'icon'  => 'package',
		'title' => __( 'Enhanced and Premium', 'slimming-plus' ),
		'text'  => __( 'Compare the packages, choose one and pay securely online.', 'slimming-plus' ),
		'url'   => $spd_link( 'packages' ),
		'label' => __( 'See packages', 'slimming-plus' ),
	],
	[
		'icon'  => 'payment',
		'title' => __( 'Payments', 'slimming-plus' ),
		'text'  => __( 'Your orders and receipts in one place.', 'slimming-plus' ),
		'url'   => $spd_link( 'payments' ),
		'label' => __( 'View payments', 'slimming-plus' ),
	],
];

// Fixed line icons (24 x 24), printed as they are: no outside data.
$spd_icons = [
	'profile' => '<rect x="4" y="3.5" width="16" height="17" rx="2"/><circle cx="12" cy="9.5" r="2.5"/><path d="M8 17c.6-2 2.1-3 4-3s3.4 1 4 3"/>',
	'package' => '<circle cx="12" cy="9" r="5.5"/><path d="M8.5 13.5 7 21l5-2.8L17 21l-1.5-7.5"/>',
	'payment' => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 14.5h4"/>',
	'photo'   => '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m5 18 5-4.5 3 2.5 3-3 4 4"/>',
];
$spd_icon = static function ( $name ) use ( $spd_icons ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup from the list above.
	echo '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $spd_icons[ $name ] . '</svg>';
};
?>
<div class="spd-area">
	<?php if ( ! empty( $args['switch_back'] ) ) : ?>
		<p class="spd-area__info">
			<?php esc_html_e( 'You are viewing this account as an admin.', 'slimming-plus' ); ?>
			<a href="<?php echo esc_url( $args['switch_back'] ); ?>"><?php esc_html_e( 'Switch back to Admin', 'slimming-plus' ); ?></a>
		</p>
	<?php endif; ?>
	<?php if ( ! empty( $args['no_community'] ) ) : ?>
		<p class="spd-area__info" role="status"><?php esc_html_e( 'That page belongs to the community, which is not part of a Professional / Advertiser account. Everything for your business is here.', 'slimming-plus' ); ?></p>
	<?php endif; ?>

	<section class="spd-area__card" aria-labelledby="spd-area-title">
		<header class="spd-area__head"<?php echo $spd_welcome ? ' role="status"' : ''; ?>>
			<h2 class="spd-area__title" id="spd-area-title">
				<?php
				/* translators: %s: first name */
				echo esc_html( sprintf( $spd_welcome ? __( 'Welcome to your business area, %s', 'slimming-plus' ) : __( 'Hello %s', 'slimming-plus' ), $spd_name ) );
				?>
			</h2>
			<p class="spd-area__text">
				<?php
				echo $spd_first
					? esc_html__( 'Manage your listing, your package and your payments here.', 'slimming-plus' )
					: esc_html__( 'Start with your free listing. It is how people find you in the directory.', 'slimming-plus' );
				?>
			</p>
		</header>

		<?php if ( $spd_listings ) : ?>
			<ul class="spd-area__listings">
				<?php foreach ( $spd_listings as $spd_listing ) : ?>
					<?php $spd_state = $spd_states[ $spd_listing['state'] ] ?? [ __( 'Not live', 'slimming-plus' ), '', 'off' ]; ?>
					<li class="spd-area__listing">
						<span class="spd-area__photo">
							<?php
							if ( '' !== $spd_listing['image'] ) {
								echo wp_kses_post( $spd_listing['image'] );
							} else {
								$spd_icon( 'photo' );
							}
							?>
						</span>
						<div class="spd-area__info-col">
							<h3 class="spd-area__name"><?php echo esc_html( wp_strip_all_tags( $spd_listing['title'] ) ); ?></h3>
							<p class="spd-area__state">
								<span class="spd-area__badge spd-area__badge--<?php echo esc_attr( $spd_state[2] ); ?>"><?php echo esc_html( $spd_state[0] ); ?></span>
								<?php echo esc_html( $spd_state[1] ); ?>
							</p>
						</div>
						<div class="spd-area__actions">
							<?php if ( '' !== $spd_listing['edit'] ) : ?>
								<a class="spd-area__button spd-area__button--main" href="<?php echo esc_url( $spd_listing['edit'] ); ?>"><?php esc_html_e( 'Edit listing', 'slimming-plus' ); ?></a>
							<?php endif; ?>
							<?php if ( '' !== $spd_listing['view'] ) : ?>
								<a class="spd-area__button" href="<?php echo esc_url( $spd_listing['view'] ); ?>"><?php esc_html_e( 'View', 'slimming-plus' ); ?></a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( ! empty( $args['more'] ) && '' !== $spd_link( 'listings' ) ) : ?>
				<p class="spd-area__more"><a href="<?php echo esc_url( $spd_link( 'listings' ) ); ?>"><?php esc_html_e( 'See all your listings', 'slimming-plus' ); ?></a></p>
			<?php endif; ?>
		<?php else : ?>
			<div class="spd-area__start">
				<?php if ( '' !== $spd_link( 'form' ) ) : ?>
					<a class="spd-area__button spd-area__button--main" href="<?php echo esc_url( $spd_link( 'form' ) ); ?>"><?php esc_html_e( 'Create your listing', 'slimming-plus' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $spd_link( 'directory' ) ) : ?>
					<p class="spd-area__claim">
						<?php esc_html_e( 'Already in the directory?', 'slimming-plus' ); ?>
						<a href="<?php echo esc_url( $spd_link( 'directory' ) ); ?>"><?php esc_html_e( 'Find your listing and claim it', 'slimming-plus' ); ?></a>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>

	<ul class="spd-area__tiles">
		<?php foreach ( $spd_tiles as $spd_tile ) : ?>
			<?php
			if ( '' === $spd_tile['url'] ) {
				continue;
			}
			?>
			<li class="spd-area__tile">
				<span class="spd-area__icon"><?php $spd_icon( $spd_tile['icon'] ); ?></span>
				<h3 class="spd-area__name"><?php echo esc_html( $spd_tile['title'] ); ?></h3>
				<p class="spd-area__desc"><?php echo esc_html( $spd_tile['text'] ); ?></p>
				<a class="spd-area__link" href="<?php echo esc_url( $spd_tile['url'] ); ?>"><?php echo esc_html( $spd_tile['label'] ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( '' !== $spd_note ) : ?>
		<section class="spd-area__card">
			<h3 class="spd-area__name"><?php esc_html_e( 'Message from Slimming Plus', 'slimming-plus' ); ?></h3>
			<div class="spd-area__desc"><?php echo wp_kses_post( $spd_note ); ?></div>
		</section>
	<?php endif; ?>

	<?php if ( '' !== $spd_link( 'community' ) ) : ?>
		<p class="spd-area__community">
			<?php esc_html_e( 'You also have a community profile.', 'slimming-plus' ); ?>
			<a href="<?php echo esc_url( $spd_link( 'community' ) ); ?>"><?php esc_html_e( 'Go to the community', 'slimming-plus' ); ?></a>
		</p>
	<?php endif; ?>
</div>
