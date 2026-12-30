<?php
/**
 * Membership report (My Account + BuddyBoss profile Listings tab).
 *
 * Child-theme override of classified-listing-store/templates/myaccount/membership-statistic.php
 * (Store 1.0.0 template). Same data and the same Store calls; only the layout is new: plan card
 * with status, stat tiles, promotions list and one clear plan button.
 * Styles: inc/slimming-directory/assets/css/membership-report.css.
 *
 * Shows the signed-in user's own membership only (Store's factory reads the current user).
 *
 * Off switch (back to Store's own template): add_filter( 'spd_membership_report', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

use Rtcl\Helpers\Functions;
use Rtcl\Helpers\Link;
use Rtcl\Resources\Options;
use RtclStore\Helpers\Functions as StoreFunctions;

defined( 'ABSPATH' ) || exit;

if ( ! apply_filters( 'spd_membership_report', true )
	|| ! function_exists( 'rtclStore' ) || ! class_exists( StoreFunctions::class ) ) {
	if ( function_exists( 'rtclStore' ) ) {
		$spd_store_template = trailingslashit( rtclStore()->get_plugin_template_path() ) . 'myaccount/membership-statistic.php';
		if ( file_exists( $spd_store_template ) ) {
			include $spd_store_template;
		}
	}
	return;
}

$spd_member    = rtclStore()->factory->get_membership();
$spd_expired   = $spd_member && $spd_member->is_expired();
$spd_state     = ! $spd_member ? 'free' : ( $spd_expired ? 'expired' : 'active' );
$spd_show_free = StoreFunctions::is_enable_free_ads() && ! StoreFunctions::is_enable_pay_per_ad();
$spd_plans_url = Link::get_checkout_endpoint_url( 'membership' );

// Plan name: packages in the current period, in purchase order; repeats shown as "Name ×2".
$spd_plan_name = '';
if ( $spd_member && method_exists( $spd_member, 'get_active_pricings' ) ) {
	$spd_packages = [];
	foreach ( $spd_member->get_active_pricings() as $spd_pricing ) {
		$spd_title = is_object( $spd_pricing ) && method_exists( $spd_pricing, 'getTitle' ) ? (string) $spd_pricing->getTitle() : '';
		if ( '' !== $spd_title ) {
			$spd_packages[ $spd_title ] = ( $spd_packages[ $spd_title ] ?? 0 ) + 1;
		}
	}
	$spd_names = [];
	foreach ( $spd_packages as $spd_title => $spd_count ) {
		$spd_names[] = $spd_count > 1 ? $spd_title . ' ×' . $spd_count : $spd_title;
	}
	$spd_plan_name = implode( ', ', $spd_names );
}
if ( '' === $spd_plan_name ) {
	$spd_plan_name = $spd_member ? __( 'Membership', 'slimming-plus' ) : __( 'Free plan', 'slimming-plus' );
}

// Stat tiles: [ label, value, hint ].
$spd_tiles = [];
if ( $spd_member ) {
	$spd_unlimited = method_exists( $spd_member, 'has_unlimited_ads' ) && $spd_member->has_unlimited_ads();
	$spd_tiles[]   = [
		__( 'Listings left', 'slimming-plus' ),
		$spd_unlimited ? __( 'Unlimited', 'slimming-plus' ) : (string) absint( $spd_member->get_remaining_ads() ),
		__( 'on your plan', 'slimming-plus' ),
	];
	$spd_tiles[]   = [
		__( 'Listings posted', 'slimming-plus' ),
		(string) absint( $spd_member->get_posted_ads() ),
		__( 'with this plan', 'slimming-plus' ),
	];
	// Free allowance only matters once the plan has run out.
	if ( $spd_show_free && $spd_expired ) {
		$spd_free    = $spd_member->get_remaining_free_ads();
		$spd_tiles[] = [
			__( 'Free listings left', 'slimming-plus' ),
			-1 === $spd_free ? __( 'Unlimited', 'slimming-plus' ) : (string) absint( $spd_free ),
			__( 'without a plan', 'slimming-plus' ),
		];
	}
}

// No membership: the free allowance goes in the plan card instead of a lone tile.
$spd_free_left = ! $spd_member && $spd_show_free ? absint( StoreFunctions::user_is_valid_to_post_as_free() ) : null;

$spd_promotions = $spd_member ? $spd_member->get_promotions() : [];
$spd_promotions = is_array( $spd_promotions ) ? $spd_promotions : [];
$spd_promo_name = Options::get_listing_promotions();

$spd_status_label = [
	'free'    => __( 'Free', 'slimming-plus' ),
	'active'  => __( 'Active', 'slimming-plus' ),
	'expired' => __( 'Expired', 'slimming-plus' ),
];
$spd_button_label = [
	'free'    => __( 'See upgrade plans', 'slimming-plus' ),
	'active'  => __( 'View plans', 'slimming-plus' ),
	'expired' => __( 'Renew your plan', 'slimming-plus' ),
];

// What a paid plan adds to the listing (shown without a plan and after it has run out).
$spd_benefits = [
	__( 'Full bio', 'slimming-plus' ),
	__( 'Services', 'slimming-plus' ),
	__( 'Qualifications', 'slimming-plus' ),
	__( 'More photos', 'slimming-plus' ),
	__( 'Video', 'slimming-plus' ),
];

wp_enqueue_style( 'spd-membership-report' );
?>
<section class="membership-statistic-report-outer spd-mreport spd-mreport--<?php echo esc_attr( $spd_state ); ?>">
	<header class="spd-mreport__head">
		<div>
			<h3 class="spd-mreport__title"><?php esc_html_e( 'Membership', 'slimming-plus' ); ?></h3>
			<p class="spd-mreport__subtitle"><?php esc_html_e( 'Your plan and what you can still post.', 'slimming-plus' ); ?></p>
		</div>
		<?php if ( $spd_plans_url ) : ?>
			<a class="button spd-mreport__button" href="<?php echo esc_url( $spd_plans_url ); ?>"><?php echo esc_html( $spd_button_label[ $spd_state ] ); ?></a>
		<?php endif; ?>
	</header>

	<div class="spd-mreport__plan">
		<span class="spd-mreport__icon" aria-hidden="true">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="9" r="6"/><path d="M8.5 14 7 22l5-3 5 3-1.5-8"/></svg>
		</span>
		<div class="spd-mreport__plan-main">
			<span class="spd-mreport__eyebrow"><?php esc_html_e( 'Current plan', 'slimming-plus' ); ?></span>
			<span class="spd-mreport__plan-name"><?php echo esc_html( $spd_plan_name ); ?></span>
		</div>
		<div class="spd-mreport__plan-meta">
			<span class="spd-mreport__status spd-mreport__status--<?php echo esc_attr( $spd_state ); ?>"><?php echo esc_html( $spd_status_label[ $spd_state ] ); ?></span>
			<span class="spd-mreport__validity">
				<?php
				if ( $spd_member ) {
					printf(
						/* translators: %s: date */
						esc_html( $spd_expired ? __( 'Expired on %s', 'slimming-plus' ) : __( 'Valid until %s', 'slimming-plus' ) ),
						'<strong>' . esc_html( Functions::datetime( 'rtcl-date', $spd_member->get_expiry_date() ) ) . '</strong>'
					);
				} elseif ( null !== $spd_free_left ) {
					printf(
						/* translators: %s: number of free listings */
						esc_html( _n( '%s free listing left', '%s free listings left', $spd_free_left, 'slimming-plus' ) ),
						'<strong>' . esc_html( number_format_i18n( $spd_free_left ) ) . '</strong>'
					);
				} else {
					esc_html_e( 'No paid membership', 'slimming-plus' );
				}
				?>
			</span>
		</div>
	</div>

	<?php if ( $spd_tiles ) : ?>
		<div class="spd-mreport__stats">
			<?php foreach ( $spd_tiles as $spd_tile ) : ?>
				<div class="spd-mreport__stat">
					<span class="spd-mreport__stat-label"><?php echo esc_html( $spd_tile[0] ); ?></span>
					<span class="spd-mreport__stat-value"><?php echo esc_html( $spd_tile[1] ); ?></span>
					<span class="spd-mreport__stat-hint"><?php echo esc_html( $spd_tile[2] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $spd_promotions ) : ?>
		<div class="spd-mreport__section">
			<h4 class="spd-mreport__section-title"><?php esc_html_e( 'Promotions', 'slimming-plus' ); ?></h4>
			<ul class="spd-mreport__promos">
				<?php foreach ( $spd_promotions as $spd_key => $spd_promo ) : ?>
					<?php
					$spd_ads  = is_array( $spd_promo ) && isset( $spd_promo['ads'] ) ? absint( $spd_promo['ads'] ) : 0;
					$spd_days = is_array( $spd_promo ) && isset( $spd_promo['validate'] ) ? absint( $spd_promo['validate'] ) : 0;
					$spd_name = isset( $spd_promo_name[ $spd_key ] ) ? $spd_promo_name[ $spd_key ] : $spd_key;
					?>
					<li class="spd-mreport__promo">
						<span class="spd-mreport__promo-name"><?php echo esc_html( $spd_name ); ?></span>
						<span class="spd-mreport__promo-meta">
							<?php
							/* translators: %d: number of listings */
							echo esc_html( sprintf( _n( '%d listing left', '%d listings left', $spd_ads, 'slimming-plus' ), $spd_ads ) );
							?>
						</span>
						<span class="spd-mreport__promo-meta">
							<?php
							/* translators: %d: number of days */
							echo esc_html( sprintf( _n( '%d day each', '%d days each', $spd_days, 'slimming-plus' ), $spd_days ) );
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( 'active' !== $spd_state ) : ?>
		<div class="spd-mreport__more">
			<p class="spd-mreport__note">
				<?php
				echo 'expired' === $spd_state
					? esc_html__( 'Your listing shows the free details only. Nothing you entered has been deleted: renew to show it all again.', 'slimming-plus' )
					: esc_html__( 'Upgrade to show more on your listing:', 'slimming-plus' );
				?>
			</p>
			<ul class="spd-mreport__benefits">
				<?php foreach ( $spd_benefits as $spd_benefit ) : ?>
					<li class="spd-mreport__benefit">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
						<?php echo esc_html( $spd_benefit ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</section>
