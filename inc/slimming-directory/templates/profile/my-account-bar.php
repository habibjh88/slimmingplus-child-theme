<?php
/**
 * "Go to My Account" bar above the BuddyBoss profile Listings tab (BuddyBoss/ProfileListingsTab.php).
 * Styles: assets/css/profile-listings.css.
 *
 * @var array $args { @type string $url My Account page. }
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['url'] ) ) {
	return;
}
?>
<div class="spd-account-bar">
	<span class="spd-account-bar__icon" aria-hidden="true">
		<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
	</span>
	<p class="spd-account-bar__text">
		<span class="spd-account-bar__title"><?php esc_html_e( 'My Account', 'slimming-plus' ); ?></span>
		<span class="spd-account-bar__desc"><?php esc_html_e( 'Your dashboard, membership and account details in one place.', 'slimming-plus' ); ?></span>
	</p>
	<a class="spd-account-bar__button" href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'Go to My Account', 'slimming-plus' ); ?></a>
</div>
