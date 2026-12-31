<?php
/**
 * Professional registration route (Phase 2, R18): /join-as-professional/.
 *
 * Decision (Mamun, 2026-12-21): own form with an e-mail check; one account for the directory
 * and the community.
 *
 * One registration form (client, 2026-12-30): while CommunityJoin is open, visitors on this page go
 * to its form with "Professional / Advertiser" selected. The visitor form below is only
 * used when CommunityJoin is off or its page is missing.
 *
 * Visitors: first name, last name, e-mail, terms. A Professional account is created with a
 * random password and is NOT signed in; a "set your password" e-mail proves the address.
 * An e-mail that already has an account gets a "you already have an account" e-mail instead.
 * The screen answer is the same in both cases, and the rate limits count every attempt
 * (per IP before validation, per e-mail before the account lookup), so the form cannot be used
 * to find out who has an account. Bots (honeypot / too fast) get the same answer and nothing
 * is done.
 *
 * Signed-in community members: a "Become a professional" button (own nonce) switches their
 * own account type. Professionals and staff see their next steps.
 *
 * Page: created by the setup step "pages" (data/pages.php), shortcode [spd_professional_join].
 * Off switch: add_filter( 'spd_professional_join', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

use SlimmingPlus\Directory\Cl\BusinessArea;
use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class ProfessionalJoin {

	use JoinForm;

	const SHORTCODE = 'spd_professional_join';

	/** Setup key of the page (data/pages.php). */
	const PAGE_KEY = 'professional-join';

	/** User meta: how and when the account joined as a professional. */
	const META_JOINED = 'spd_joined_as_professional';

	/** User meta: send the user to the join page (next steps) after their first sign-in. */
	const META_NEXT = 'spd_join_next_steps';

	/** Seconds a human needs at least to fill the form. */
	const MIN_SECONDS = 3;

	/** Attempt counters (JoinForm). */
	const RATE_PREFIX = 'spd_join_';
	const RATE_FILTER = 'spd_professional_join_rate_limit';

	/** Login used when the name has no plain letters. */
	const LOGIN_FALLBACK = 'professional';

	/** Field length limits. */
	const MAX_NAME  = 50;
	const MAX_EMAIL = 100;

	/**
	 * State for the current request, set by the POST handler and read by the shortcode.
	 *
	 * @var array{errors:array<string,string>, values:array<string,string>}
	 */
	private static $state = [
		'errors' => [],
		'values' => [],
	];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the professional registration route is on.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_professional_join', true ) ) {
			return;
		}

		add_shortcode( self::SHORTCODE, [ __CLASS__, 'render' ] );
		add_action( 'template_redirect', [ __CLASS__, 'no_cache' ], 0 );
		add_action( 'template_redirect', [ __CLASS__, 'visitor_to_join_form' ], 0 );
		add_action( 'template_redirect', [ __CLASS__, 'handle_post' ], 1 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
		add_filter( 'login_redirect', [ __CLASS__, 'login_redirect' ], 100, 3 );
	}

	/**
	 * Id of the published join page, or 0.
	 *
	 * @return int
	 */
	public static function page_id() {
		/**
		 * Page that holds the professional registration form.
		 *
		 * @param int $page_id Page created by the setup step.
		 */
		return absint( apply_filters( 'spd_professional_join_page_id', PagesStep::page_id( self::PAGE_KEY ) ) );
	}

	/**
	 * Is the main query the join page?
	 *
	 * @return bool
	 */
	public static function is_join_page() {
		$page_id = self::page_id();

		return $page_id && is_page( $page_id );
	}

	/**
	 * @return string
	 */
	public static function url() {
		$page_id = self::page_id();

		return $page_id ? (string) get_permalink( $page_id ) : home_url( '/' );
	}

	/**
	 * @return void
	 */
	public static function enqueue() {
		if ( self::is_join_page() ) {
			wp_enqueue_style( 'spd-professional-join', SPD_URL . 'assets/css/professional-join.css', [], SPD_VERSION );
		}
	}

	/**
	 * The join page holds a nonce and a signed start time: never serve it from a page cache.
	 *
	 * @return void
	 */
	public static function no_cache() {
		if ( self::is_join_page() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard cache-plugin constant.
			}
			nocache_headers();
		}
	}

	/**
	 * Is the professional route on (switch on and page published)?
	 *
	 * @return bool
	 */
	public static function available() {
		/** This filter is documented in init(). */
		return (bool) apply_filters( 'spd_professional_join', true ) && self::page_id() > 0;
	}

	/**
	 * Visitor (GET or an old form's POST) → the one registration form, professional selected.
	 *
	 * @return void
	 */
	public static function visitor_to_join_form() {
		if ( is_user_logged_in() || ! self::is_join_page() || ! CommunityJoin::available() ) {
			return;
		}
		nocache_headers();
		wp_safe_redirect( CommunityJoin::form_url( 'professional' ) );
		exit;
	}

	/* -------------------------------------------------------------------------
	 * POST handling
	 * ---------------------------------------------------------------------- */

	/**
	 * Handle the form posts on the join page (Post/Redirect/Get on success).
	 *
	 * @return void
	 */
	public static function handle_post() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ! self::is_join_page() ) {
			return;
		}
		$action = isset( $_POST['spd_join_action'] ) ? sanitize_key( wp_unslash( $_POST['spd_join_action'] ) ) : '';

		if ( 'become' === $action ) {
			self::handle_become();
		} elseif ( 'join' === $action ) {
			self::handle_join();
		}
	}

	/**
	 * Signed-in community member switches their own account to Professional.
	 *
	 * @return void
	 */
	private static function handle_become() {
		$user_id = get_current_user_id();
		$nonce   = isset( $_POST['spd_join_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['spd_join_nonce'] ) ) : '';
		if ( ! $user_id || ! wp_verify_nonce( $nonce, 'spd_become_professional_' . $user_id ) ) {
			self::$state['errors']['form'] = __( 'Your session has expired. Please try again.', 'slimming-plus' );

			return;
		}

		// Hidden listings come back with the switch (CommunitySwitch): show them, not the first steps.
		$area = CommunitySwitch::hidden_count( $user_id ) ? BusinessArea::url() : '';
		self::make_professional( $user_id, 'become' );

		wp_safe_redirect( '' !== $area ? $area : self::welcome_url() );
		exit;
	}

	/**
	 * This page with the "Welcome" next steps.
	 *
	 * @return string
	 */
	public static function welcome_url() {
		return add_query_arg( 'spd_join', 'welcome', self::url() );
	}

	/**
	 * Switch an account to Professional. The caller has checked the nonce and that it is the
	 * user's own account.
	 *
	 * @param int    $user_id User.
	 * @param string $via     How: "become" (this page) or "join" (chosen on the registration form).
	 *
	 * @return void
	 */
	public static function make_professional( $user_id, $via ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		/**
		 * Whether this signed-in user may switch their own account to Professional.
		 *
		 * @param bool $allowed Default true.
		 * @param int  $user_id User.
		 */
		if ( ! AccountType::is_professional( $user_id ) && apply_filters( 'spd_can_become_professional', true, $user_id ) ) {
			update_user_meta( $user_id, AccountType::META_KEY, AccountType::PROFESSIONAL );
			// Who registered as a professional and comes back from a community account keeps that record.
			if ( ! CommunityAccess::registered_as_professional( $user_id ) ) {
				update_user_meta( $user_id, self::META_JOINED, [ 'via' => sanitize_key( $via ), 'time' => time() ] );
			}

			/**
			 * A community member became a professional.
			 *
			 * @param int $user_id User.
			 */
			do_action( 'spd_became_professional', $user_id );
		}
	}

	/**
	 * Visitor registration.
	 *
	 * @return void
	 */
	private static function handle_join() {
		if ( is_user_logged_in() ) {
			return;
		}

		$sent = add_query_arg( 'spd_join', 'sent', self::url() );

		// Every attempt counts against the IP, before anything else is looked at.
		if ( ! self::rate_ok( 'ip', self::client_ip(), 10, HOUR_IN_SECONDS ) ) {
			self::$state['errors']['form'] = self::too_many_message();

			return;
		}

		$nonce = isset( $_POST['spd_join_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['spd_join_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'spd_professional_join' ) ) {
			self::$state['errors']['form'] = __( 'Your session has expired. Please try again.', 'slimming-plus' );

			return;
		}

		// Bots: honeypot filled or form sent too fast → same answer, nothing done.
		if ( self::is_bot_post() ) {
			wp_safe_redirect( $sent );
			exit;
		}

		$values                = self::person_values();
		self::$state['values'] = $values;

		$errors = self::person_errors( $values );
		if ( $errors ) {
			self::$state['errors'] = $errors;

			return;
		}

		// Per e-mail limit, counted before the account lookup (same answer for known and unknown).
		if ( ! self::rate_ok( 'email', strtolower( $values['email'] ), 3, DAY_IN_SECONDS ) ) {
			self::$state['errors']['form'] = self::too_many_message();

			return;
		}

		$existing = get_user_by( 'email', $values['email'] );
		if ( $existing instanceof \WP_User ) {
			// Same work as creating an account (password hash), so the reply time does not tell.
			wp_hash_password( wp_generate_password( 32, true, true ) );
			self::mail_existing( $existing );
		} else {
			$user_id = self::create_user( $values );
			if ( is_wp_error( $user_id ) ) {
				// Generic message; the detail only goes to the log in debug mode.
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'Slimming Plus join: ' . $user_id->get_error_code() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
				self::$state['errors']['form'] = __( 'Sorry, something went wrong. Please try again later.', 'slimming-plus' );

				return;
			}
			self::mail_new( $user_id );
		}

		wp_safe_redirect( $sent );
		exit;
	}

	/**
	 * Create the Professional account (not signed in, random password).
	 *
	 * @param array $values Clean form values.
	 *
	 * @return int|\WP_Error
	 */
	private static function create_user( array $values ) {
		$user_id = wp_insert_user(
			[
				'user_login'   => self::unique_login( $values['first_name'], $values['last_name'] ),
				'user_pass'    => wp_generate_password( 32, true, true ),
				'user_email'   => $values['email'],
				'first_name'   => $values['first_name'],
				'last_name'    => $values['last_name'],
				'display_name' => trim( $values['first_name'] . ' ' . $values['last_name'] ),
				'role'         => self::safe_role(),
			]
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		self::fill_profile( $user_id, $values );
		update_user_meta( $user_id, AccountType::META_KEY, AccountType::PROFESSIONAL );
		update_user_meta( $user_id, self::META_JOINED, [ 'via' => 'join', 'time' => time() ] );
		update_user_meta( $user_id, self::META_NEXT, 1 );

		/**
		 * A visitor registered as a professional (account not yet confirmed).
		 *
		 * @param int $user_id User.
		 */
		do_action( 'spd_professional_registered', $user_id );

		return $user_id;
	}

	/* -------------------------------------------------------------------------
	 * E-mails
	 * ---------------------------------------------------------------------- */

	/**
	 * New account: "set your password" link (proves the address).
	 *
	 * @param int $user_id User.
	 *
	 * @return void
	 */
	private static function mail_new( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$key = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return;
		}
		$link = network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $user->user_login ), 'login' );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Finish joining as a professional', 'slimming-plus' ), $site );
		$lines   = [
			/* translators: %s: first name */
			sprintf( __( 'Hello %s,', 'slimming-plus' ), $user->first_name ),
			'',
			/* translators: %s: site name */
			sprintf( __( 'Thank you for joining %s as a professional.', 'slimming-plus' ), $site ),
			__( 'To finish, choose your password here:', 'slimming-plus' ),
			$link,
			'',
			__( 'After you sign in, you can find and claim your listing, or create a new one.', 'slimming-plus' ),
			__( 'If you did not ask for this, you can ignore this e-mail.', 'slimming-plus' ),
		];

		wp_mail( $user->user_email, $subject, implode( "\n", $lines ) );
	}

	/**
	 * Address already has an account: tell its owner how to continue. Nothing is changed.
	 *
	 * @param \WP_User $user Existing user.
	 *
	 * @return void
	 */
	private static function mail_existing( \WP_User $user ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] You already have an account', 'slimming-plus' ), $site );
		$lines   = [
			__( 'Hello,', 'slimming-plus' ),
			'',
			/* translators: %s: site name */
			sprintf( __( 'Someone (we hope you) asked to join %s as a professional with this e-mail address.', 'slimming-plus' ), $site ),
			__( 'You already have an account. Sign in, then open this page to continue:', 'slimming-plus' ),
			self::url(),
			'',
			__( 'Forgot your password? Reset it here:', 'slimming-plus' ),
			wp_lostpassword_url(),
			'',
			__( 'If you did not ask for this, you can ignore this e-mail.', 'slimming-plus' ),
		];

		wp_mail( $user->user_email, $subject, implode( "\n", $lines ) );
	}

	/* -------------------------------------------------------------------------
	 * After the first sign-in: next steps.
	 * ---------------------------------------------------------------------- */

	/**
	 * Send a new professional to the next steps once, after their first sign-in.
	 *
	 * @param string           $redirect_to Redirect.
	 * @param string           $requested   Requested redirect.
	 * @param \WP_User|mixed   $user        User or error.
	 *
	 * @return string
	 */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( ! $user instanceof \WP_User || ! get_user_meta( $user->ID, self::META_NEXT, true ) ) {
			return $redirect_to;
		}
		delete_user_meta( $user->ID, self::META_NEXT );
		if ( ! self::page_id() ) {
			return $redirect_to;
		}

		return self::welcome_url();
	}

	/* -------------------------------------------------------------------------
	 * Shortcode
	 * ---------------------------------------------------------------------- */

	/**
	 * @return string
	 */
	public static function render() {
		wp_enqueue_style( 'spd-professional-join', SPD_URL . 'assets/css/professional-join.css', [], SPD_VERSION );

		$flag    = isset( $_GET['spd_join'] ) ? sanitize_key( wp_unslash( $_GET['spd_join'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
		$user_id = get_current_user_id();

		$args = [
			'view'     => 'form',
			'flag'     => $flag,
			'errors'   => self::$state['errors'],
			'values'   => wp_parse_args( self::$state['values'], [ 'first_name' => '', 'last_name' => '', 'email' => '' ] ),
			'action'   => self::url(),
			'links'    => self::links(),
			'nonce'    => '',
			'started'  => '',
			'returns'  => $user_id ? CommunitySwitch::hidden_count( $user_id ) : 0,
			'leaves'   => $user_id && CommunityAccess::loses_community( $user_id ),
		];

		if ( $user_id ) {
			if ( AccountType::is_staff( $user_id ) ) {
				$args['view'] = 'staff';
			} elseif ( AccountType::is_professional( $user_id ) ) {
				$args['view'] = 'professional';
			} else {
				$args['view']  = 'member';
				$args['nonce'] = wp_create_nonce( 'spd_become_professional_' . $user_id );
			}
		} elseif ( 'sent' === $flag ) {
			$args['view'] = 'sent';
		} else {
			$args['nonce']   = wp_create_nonce( 'spd_professional_join' );
			$args['started'] = self::sign_started( time() );
		}

		ob_start();
		$template = SPD_PATH . 'templates/professional-join.php';
		if ( is_readable( $template ) ) {
			include $template;
		}

		return (string) ob_get_clean();
	}

	/**
	 * Links used on the page.
	 *
	 * @return array<string,string>
	 */
	private static function links() {
		return array_merge(
			self::legal_links(),
			[
				'login'     => wp_login_url( self::url() ),
				'community' => class_exists( CommunityJoin::class ) && CommunityJoin::available() ? CommunityJoin::form_url() : '',
				'home'      => home_url( '/' ),
			],
			self::listing_links()
		);
	}

	/**
	 * Directory links a professional needs; '' when Classified Listing is not there.
	 *
	 * @return array{listings:string,form:string,my_account:string,my_listings:string}
	 */
	public static function listing_links() {
		$links = [
			'listings'    => '',
			'form'        => '',
			'my_account'  => '',
			'my_listings' => '',
		];

		if ( class_exists( '\Rtcl\Helpers\Link' ) ) {
			if ( method_exists( '\Rtcl\Helpers\Link', 'get_listing_form_page_link' ) ) {
				$links['form'] = (string) \Rtcl\Helpers\Link::get_listing_form_page_link();
			}
			if ( method_exists( '\Rtcl\Helpers\Link', 'get_my_account_page_link' ) ) {
				$links['my_account'] = (string) \Rtcl\Helpers\Link::get_my_account_page_link();
			}
			if ( method_exists( '\Rtcl\Helpers\Link', 'get_account_endpoint_url' ) ) {
				$links['my_listings'] = (string) \Rtcl\Helpers\Link::get_account_endpoint_url( 'listings' );
			}
		}
		if ( class_exists( '\Rtcl\Helpers\Functions' ) && method_exists( '\Rtcl\Helpers\Functions', 'get_page_id' ) ) {
			$listings = absint( \Rtcl\Helpers\Functions::get_page_id( 'listings' ) );
			if ( $listings ) {
				$links['listings'] = (string) get_permalink( $listings );
			}
		}

		return $links;
	}
}
