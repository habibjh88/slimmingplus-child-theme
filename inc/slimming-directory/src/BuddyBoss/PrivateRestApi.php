<?php
/**
 * Webhooks stay reachable while BuddyBoss' "Private REST APIs" is on.
 *
 * With that setting BuddyBoss refuses every REST request of a visitor, on all plugins' routes. Webhooks
 * come from other servers, which never sign in, so payments would stop being confirmed:
 *
 *   - Stripe (Classified Listing Pro): checks Stripe's signature itself.
 *   - AutomatorWP (webhook, ActiveCampaign and WhatsApp triggers): secret address made by AutomatorWP.
 *
 * Only these routes are opened; each keeps its own checks. BuddyBoss itself already leaves sign-up,
 * social login and the e-mail unsubscribe link open.
 *
 * Classified Listing Pro also keeps an older Stripe address (?rtcl-api=rtcl_gateway_stripe) that, without
 * a saved webhook secret, trusts anyone who calls themselves "Stripe". Here it needs the secret too.
 *
 * Off switch: add_filter( 'spd_open_rest_webhooks', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

defined( 'ABSPATH' ) || exit;

final class PrivateRestApi {

	/** Whole route only: one path segment after the prefix, nothing below it. */
	const WEBHOOKS = '#\A/(?:rtcl/v1/webhook/gateway/stripe|(?:automatorwp|activecampaign|whatsapp)/webhooks/[A-Za-z0-9_-]+)\z#';

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'bb_exclude_endpoints_from_restriction', [ __CLASS__, 'allow_webhooks' ], 20, 2 );
		add_filter( 'rtcl_stripe_webhook_is_user_agent_valid', '__return_false', 99 );
	}

	/**
	 * BuddyBoss compares the list with the current route literally, so add that route when it is a webhook.
	 *
	 * @param mixed $routes Routes open to visitors.
	 * @param mixed $route  Current route.
	 *
	 * @return mixed
	 */
	public static function allow_webhooks( $routes, $route = '' ) {
		if ( ! is_array( $routes ) || ! is_string( $route ) || ! preg_match( self::WEBHOOKS, $route ) ) {
			return $routes;
		}
		/**
		 * Whether payment and automation webhooks stay open while the REST API is private.
		 *
		 * @param bool   $open  Default true.
		 * @param string $route Current route.
		 */
		if ( apply_filters( 'spd_open_rest_webhooks', true, $route ) ) {
			$routes[] = $route;
		}

		return $routes;
	}
}
