<?php
/**
 * Registration for everyone (Phase 10; one page with the account type, client 2026-12-30).
 *
 * The form is on the site's home page, next to the login (Elementor\LoginRegisterWidget): account
 * type (Community Member or Professional / Advertiser), name, e-mail, password, terms → an e-mail
 * with a confirmation link → the visitor enters the same password on /join-community/ → the account
 * is created with the chosen type and signed in. No admin approval.
 *
 * /join-community/ holds the steps after the form. Its own copy of the form only shows while the
 * home page does not have the widget (setup not run yet, or an admin took it off).
 *
 * - No account exists until the link is confirmed. The request waits in a transient for a day:
 *   key = keyed hash of the token, password = WordPress hash. Nothing to clean up, and WP Fusion /
 *   HubSpot only gets people who confirmed their address.
 * - The password is asked again on the confirmation page, so a mail scanner that opens links, or
 *   somebody whose address was typed by a stranger, never opens an account a stranger can enter.
 * - An address that already has an account gets a "you already have an account" e-mail; the screen
 *   answer is the same. Attempts are limited per IP and per e-mail, counted before the lookup.
 * - Both types get a role that cannot publish. A community member can become a professional later
 *   with the same account (ProfessionalJoin).
 * - The site's own sign-up switches (WordPress, BuddyBoss) stay off: this form is the only door.
 *   BuddyBoss's register page and register links lead to it.
 *
 * Page: created by the setup step "pages" (data/pages.php), shortcode [spd_community_join].
 * Off switch: add_filter( 'spd_community_join', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

use SlimmingPlus\Directory\BuddyBoss\HomeLanding;
use SlimmingPlus\Directory\Cl\UpgradeCta;
use SlimmingPlus\Directory\Elementor\Widgets;
use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class CommunityJoin {

	use JoinForm;

	const SHORTCODE = 'spd_community_join';

	/** Setup key of the page (data/pages.php). */
	const PAGE_KEY = 'community-join';

	/** User meta: when the account was opened and the terms accepted. */
	const META_JOINED = 'spd_joined_community';

	/** Query key that opens the form with an account type selected (/?join=professional). */
	const TYPE_KEY = 'join';

	/** Short names used in that link => account type. */
	const TYPE_LINKS = [
		'community'    => AccountType::COMMUNITY,
		'professional' => AccountType::PROFESSIONAL,
	];

	/** Query key of the confirmation link. */
	const CONFIRM_KEY = 'spd_confirm';

	/** Transient prefix of a request waiting for its confirmation, and its lifetime. */
	const PENDING_PREFIX = 'spd_cjoin_wait_';
	const PENDING_TTL    = DAY_IN_SECONDS;

	/** Wrong passwords on the confirmation page before the link stops working. */
	const MAX_WRONG = 5;

	/** Seconds a human needs at least to fill the form. */
	const MIN_SECONDS = 3;

	/** Attempt counters (JoinForm). */
	const RATE_PREFIX = 'spd_cjoin_';
	const RATE_FILTER = 'spd_community_join_rate_limit';

	/** Login used when the name has no plain letters. */
	const LOGIN_FALLBACK = 'member';

	/** Field length limits. */
	const MAX_NAME     = 50;
	const MAX_EMAIL    = 100;
	const MIN_PASSWORD = 8;
	const MAX_PASSWORD = 128;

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
		 * Whether visitors can open a community account themselves.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_community_join', true ) ) {
			return;
		}

		add_shortcode( self::SHORTCODE, [ __CLASS__, 'render' ] );
		add_action( 'template_redirect', [ __CLASS__, 'headers' ], 0 );
		add_action( 'template_redirect', [ __CLASS__, 'from_register_page' ], 1 );
		add_action( 'template_redirect', [ __CLASS__, 'to_home_form' ], 1 );
		add_action( 'template_redirect', [ __CLASS__, 'handle_post' ], 1 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
		add_filter( 'register_url', [ __CLASS__, 'register_url' ], 90 );
		add_filter( 'wp_robots', [ __CLASS__, 'robots' ] );
	}

	/**
	 * Id of the published join page, or 0.
	 *
	 * @return int
	 */
	public static function page_id() {
		return PagesStep::page_id( self::PAGE_KEY );
	}

	/**
	 * Can visitors join here (switch on and page published)?
	 *
	 * @return bool
	 */
	public static function available() {
		/** This filter is documented in init(). */
		return (bool) apply_filters( 'spd_community_join', true ) && self::page_id() > 0;
	}

	/**
	 * Account types a visitor can choose (only community member while the professional route is off).
	 *
	 * @return array<string, array{label:string, text:string}>
	 */
	public static function types() {
		$types = AccountType::types();
		if ( ! ProfessionalJoin::available() ) {
			unset( $types[ AccountType::PROFESSIONAL ] );
		}

		return $types;
	}

	/**
	 * Does the visitors' home page hold the login and registration widget?
	 *
	 * @return bool
	 */
	private static function on_home() {
		if ( ! function_exists( 'buddypress' ) || ! HomeLanding::enabled() || ! did_action( 'elementor/loaded' ) ) {
			return false;
		}

		return false !== strpos( (string) get_post_meta( HomeLanding::landing_id(), '_elementor_data', true ), '"' . Widgets::LOGIN_REGISTER . '"' );
	}

	/**
	 * Address of the registration form: the home page, or the join page without the widget there.
	 *
	 * @param string $type Optional key of TYPE_LINKS to select; '' leaves the choice open.
	 *
	 * @return string
	 */
	public static function form_url( $type = '' ) {
		$type = isset( self::TYPE_LINKS[ $type ] ) ? $type : '';
		if ( ! self::on_home() ) {
			return '' !== $type ? add_query_arg( self::TYPE_KEY, $type, self::url() ) : self::url();
		}

		// On small screens the home page opens on the login; the key opens the form.
		return add_query_arg( self::TYPE_KEY, '' !== $type ? $type : 'now', home_url( '/' ) );
	}

	/**
	 * Is the main query a page with the registration form (home page of visitors, or the join page)?
	 *
	 * @return bool
	 */
	private static function is_form_page() {
		return self::is_join_page() || ( self::on_home() && is_page( HomeLanding::landing_id() ) );
	}

	/**
	 * Address the form posts to and comes back to: the page it is shown on.
	 *
	 * @return string
	 */
	private static function here() {
		return self::is_join_page() ? self::url() : home_url( '/' );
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
			self::assets();
		}
	}

	/**
	 * @return void
	 */
	private static function assets() {
		Widgets::register_assets();
		wp_enqueue_style( 'spd-professional-join' );
		wp_enqueue_script( 'spd-join' );
	}

	/**
	 * The page holds a nonce, a signed time and (confirmation) a secret in its address: never cache
	 * it, and never send the address to another site.
	 *
	 * @return void
	 */
	public static function headers() {
		if ( ! self::is_form_page() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard cache-plugin constant.
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Referrer-Policy: same-origin' );
		}
	}

	/**
	 * Confirmation links stay out of search engines.
	 *
	 * @param array $robots Robots directives.
	 *
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( is_array( $robots ) && '' !== self::token() && self::is_join_page() ) {
			$robots['noindex'] = true;
		}

		return $robots;
	}

	/**
	 * Register links (wp_registration_url()) → the registration form.
	 *
	 * @param string $url Register URL.
	 *
	 * @return string
	 */
	public static function register_url( $url ) {
		return self::page_id() ? self::form_url() : $url;
	}

	/**
	 * Visitor on BuddyBoss's register page (closed) → the registration form.
	 *
	 * @return void
	 */
	public static function from_register_page() {
		if ( is_user_logged_in() || ! self::page_id() ) {
			return;
		}
		$bp_pages = get_option( 'bp-pages', [] );
		$register = is_array( $bp_pages ) && ! empty( $bp_pages['register'] ) ? absint( $bp_pages['register'] ) : 0;
		if ( $register && self::page_id() !== $register && is_page( $register ) ) {
			nocache_headers();
			wp_safe_redirect( self::form_url() );
			exit;
		}
	}

	/**
	 * Visitor on the join page without a confirmation link → the form on the home page.
	 *
	 * @return void
	 */
	public static function to_home_form() {
		if ( is_user_logged_in() || 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' )
			|| ! self::is_join_page() || '' !== self::token() || 'sent' === self::flag() || ! self::on_home() ) {
			return;
		}
		nocache_headers();
		wp_safe_redirect( self::form_url( (string) array_search( self::linked_type(), self::TYPE_LINKS, true ) ) );
		exit;
	}

	/* -------------------------------------------------------------------------
	 * POST handling
	 * ---------------------------------------------------------------------- */

	/**
	 * Handle the form posts on the home page and the join page (Post/Redirect/Get on success).
	 *
	 * @return void
	 */
	public static function handle_post() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || is_user_logged_in() || ! self::is_form_page() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- each handler verifies its nonce.
		$action = isset( $_POST['spd_join_action'] ) && is_string( $_POST['spd_join_action'] ) ? sanitize_key( wp_unslash( $_POST['spd_join_action'] ) ) : '';

		if ( 'community' === $action ) {
			self::handle_join();
		} elseif ( 'confirm' === $action && self::is_join_page() ) {
			self::handle_confirm();
		}
	}

	/**
	 * Step 1: keep the request and e-mail the confirmation link. No account yet.
	 *
	 * @return void
	 */
	private static function handle_join() {
		$sent = add_query_arg( 'spd_join', 'sent', self::here() );

		// Every attempt counts against the IP, before anything else is looked at.
		if ( ! self::rate_ok( 'ip', self::client_ip(), 20, HOUR_IN_SECONDS ) ) {
			self::$state['errors']['form'] = self::too_many_message();

			return;
		}
		if ( ! self::nonce_ok( 'spd_community_join' ) ) {
			return;
		}
		if ( self::is_bot_post() ) {
			wp_safe_redirect( $sent );
			exit;
		}

		$values                = self::person_values();
		$password              = self::posted_password();
		$type                  = self::posted_type();
		self::$state['values'] = $values + [ 'type' => $type ];

		$errors = self::person_errors( $values );
		if ( '' === $type ) {
			$errors['type'] = __( 'Please choose an account type.', 'slimming-plus' );
		}
		$pw_error = self::password_error( $password, $values );
		if ( '' !== $pw_error ) {
			$errors['password'] = $pw_error;
		}
		// The site's own list of refused addresses and domains (BuddyBoss → Registration).
		if ( empty( $errors['email'] ) && function_exists( 'bb_is_allowed_register_email_address' ) && ! bb_is_allowed_register_email_address( $values['email'] ) ) {
			$errors['email'] = __( 'This e-mail address cannot be used here. Please try another one.', 'slimming-plus' );
		}
		if ( $errors ) {
			self::$state['errors'] = $errors;

			return;
		}

		// Per e-mail limit, counted before the account lookup (same answer for known and unknown).
		if ( ! self::rate_ok( 'email', strtolower( $values['email'] ), 3, DAY_IN_SECONDS ) ) {
			self::$state['errors']['form'] = self::too_many_message();

			return;
		}

		// Hashed in both cases, so the reply time does not tell whether the address is known.
		$hash     = wp_hash_password( $password );
		$existing = get_user_by( 'email', $values['email'] );
		if ( $existing instanceof \WP_User ) {
			$mailed = self::mail_existing( $existing, $type );
		} else {
			$token = bin2hex( random_bytes( 32 ) );
			set_transient(
				self::pending_key( $token ),
				$values + [
					'type'  => $type,
					'hash'  => $hash,
					'time'  => time(),
					'wrong' => 0,
				],
				self::PENDING_TTL
			);
			$mailed = self::mail_confirm( $values, $token );
		}
		if ( ! $mailed && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Slimming Plus community join: the e-mail could not be sent.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		wp_safe_redirect( $sent );
		exit;
	}

	/**
	 * Step 2: right link + right password → create the account and sign in.
	 *
	 * @return void
	 */
	private static function handle_confirm() {
		if ( ! self::rate_ok( 'confirm', self::client_ip(), 30, HOUR_IN_SECONDS ) ) {
			self::$state['errors']['form'] = self::too_many_message();

			return;
		}
		if ( ! self::nonce_ok( 'spd_community_confirm' ) ) {
			return;
		}
		$token   = self::token();
		$pending = self::pending( $token );
		if ( ! $pending ) {
			return; // The page shows "this link no longer works".
		}

		$password = self::posted_password();
		if ( '' === $password || strlen( $password ) > 2 * self::MAX_PASSWORD || ! wp_check_password( $password, $pending['hash'] ) ) {
			$pending['wrong'] = absint( $pending['wrong'] ) + 1;
			$left             = (int) $pending['time'] + self::PENDING_TTL - time();
			if ( $pending['wrong'] >= self::MAX_WRONG || $left < 1 ) {
				delete_transient( self::pending_key( $token ) );
			} else {
				set_transient( self::pending_key( $token ), $pending, $left );
				self::$state['errors']['password'] = __( 'This is not the password you chose. Please try again.', 'slimming-plus' );
			}

			return;
		}

		// Used once: only the request that removes it goes on (double click, two tabs).
		if ( ! delete_transient( self::pending_key( $token ) ) ) {
			return;
		}
		$user_id = email_exists( $pending['email'] ) ? 0 : self::create_user( $pending, $password );
		if ( is_wp_error( $user_id ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Slimming Plus community join: ' . $user_id->get_error_code() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			self::$state['errors']['form'] = __( 'Sorry, something went wrong. Please try again later.', 'slimming-plus' );

			return;
		}
		if ( ! $user_id ) {
			// Confirmed with another link meanwhile: the account is there, sign in as usual.
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		// The normal WordPress sign-in, so security plugins see it like any other.
		$user   = get_userdata( $user_id );
		$signed = wp_signon(
			[
				'user_login'    => $user->user_login,
				'user_password' => $password,
				'remember'      => false,
			]
		);
		$next = AccountType::is_professional( $user_id ) ? ProfessionalJoin::welcome_url() : self::welcome_url();
		wp_safe_redirect( is_wp_error( $signed ) ? wp_login_url( $next ) : $next );
		exit;
	}

	/**
	 * The join page with the "Welcome" next steps.
	 *
	 * @return string
	 */
	private static function welcome_url() {
		return add_query_arg( 'spd_join', 'welcome', self::url() );
	}

	/**
	 * Create the confirmed account with the chosen type.
	 *
	 * @param array  $pending  Request (first_name, last_name, email, time, type).
	 * @param string $password Password, slashed like WordPress's own login and reset forms.
	 *
	 * @return int|\WP_Error
	 */
	private static function create_user( array $pending, $password ) {
		$user_id = wp_insert_user(
			[
				'user_login'   => self::unique_login( $pending['first_name'], $pending['last_name'] ),
				'user_pass'    => $password,
				'user_email'   => $pending['email'],
				'first_name'   => $pending['first_name'],
				'last_name'    => $pending['last_name'],
				'display_name' => trim( $pending['first_name'] . ' ' . $pending['last_name'] ),
				'role'         => self::safe_role(),
			]
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		update_user_meta( $user_id, AccountType::META_KEY, AccountType::COMMUNITY );
		update_user_meta( $user_id, self::META_JOINED, [ 'terms' => absint( $pending['time'] ), 'time' => time() ] );

		$professional = isset( $pending['type'] ) && AccountType::PROFESSIONAL === $pending['type'] && ProfessionalJoin::available();
		if ( $professional && CommunityAccess::enabled() ) {
			// No community: not announced in the news feed, not added to groups.
			remove_action( 'bp_core_activated_user', 'bp_core_new_user_activity' );
			remove_action( 'bp_core_activated_user', 'bp_member_add_auto_join_groups', 99 );
		}

		// What BuddyBoss runs for a confirmed sign-up: default profile type, invitations, "new member".
		if ( function_exists( 'buddypress' ) ) {
			// The hook copies the profile fields over the WordPress names: fill the fields first.
			self::fill_profile( $user_id, $pending );
			do_action( 'bp_core_activated_user', $user_id, '', [ 'user_id' => $user_id, 'password' => '', 'meta' => [] ] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- BuddyBoss hook.
			// That hook also sets the default role or a profile type's role: never one that can publish.
			$user = get_userdata( $user_id );
			if ( $user && ( $user->has_cap( 'edit_posts' ) || $user->has_cap( 'manage_options' ) || $user->has_cap( 'edit_users' ) || $user->has_cap( 'unfiltered_html' ) ) ) {
				$user->set_role( self::safe_role() );
			}
		}

		// Requests from before the type was on the form have none: community member.
		if ( $professional ) {
			ProfessionalJoin::make_professional( $user_id, 'join' );
		}

		/**
		 * A visitor opened an account (address confirmed). Its type: AccountType::is_professional().
		 *
		 * @param int $user_id User.
		 */
		do_action( 'spd_community_registered', $user_id );

		return $user_id;
	}

	/* -------------------------------------------------------------------------
	 * E-mails
	 * ---------------------------------------------------------------------- */

	/**
	 * Confirmation link.
	 *
	 * @param array  $values Clean form values.
	 * @param string $token  Secret of the link.
	 *
	 * @return bool
	 */
	private static function mail_confirm( array $values, $token ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Confirm your e-mail address', 'slimming-plus' ), $site );
		$lines   = [
			__( 'Hello,', 'slimming-plus' ),
			'',
			/* translators: %s: site name */
			sprintf( __( 'Thank you for joining %s.', 'slimming-plus' ), $site ),
			__( 'To open your account, confirm your e-mail address here:', 'slimming-plus' ),
			add_query_arg( self::CONFIRM_KEY, $token, self::url() ),
			'',
			__( 'The link works for 24 hours. You will need the password you just chose.', 'slimming-plus' ),
			__( 'If you did not ask for this, you can ignore this e-mail. No account is created.', 'slimming-plus' ),
		];

		return (bool) wp_mail( $values['email'], $subject, implode( "\n", $lines ) );
	}

	/**
	 * Address already has an account: tell its owner how to sign in. Nothing is changed.
	 *
	 * @param \WP_User $user Existing user.
	 * @param string   $type Account type chosen on the form.
	 *
	 * @return bool
	 */
	private static function mail_existing( \WP_User $user, $type ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] You already have an account', 'slimming-plus' ), $site );
		$lines   = [
			__( 'Hello,', 'slimming-plus' ),
			'',
			/* translators: %s: site name */
			sprintf( __( 'Someone (we hope you) asked to join %s with this e-mail address.', 'slimming-plus' ), $site ),
			__( 'You already have an account, for the community and the directory. Sign in here:', 'slimming-plus' ),
			wp_login_url(),
			'',
			__( 'Forgot your password? Reset it here:', 'slimming-plus' ),
			wp_lostpassword_url(),
			'',
		];
		if ( AccountType::PROFESSIONAL === $type && ! AccountType::can_list( $user->ID ) ) {
			$lines[] = __( 'To add or claim a directory listing, use the same account. Sign in and choose "Become a professional":', 'slimming-plus' );
			$lines[] = wp_login_url( ProfessionalJoin::url() );
			$lines[] = '';
		}
		$lines[] = __( 'If you did not ask for this, you can ignore this e-mail.', 'slimming-plus' );

		return (bool) wp_mail( $user->user_email, $subject, implode( "\n", $lines ) );
	}

	/* -------------------------------------------------------------------------
	 * Shortcode
	 * ---------------------------------------------------------------------- */

	/**
	 * @return string
	 */
	public static function render() {
		self::assets();

		$flag    = self::flag();
		$user_id = get_current_user_id();
		$token   = self::token();

		$args = [
			'view'         => 'form',
			'flag'         => $flag,
			'errors'       => self::$state['errors'],
			'values'       => wp_parse_args( self::$state['values'], [ 'first_name' => '', 'last_name' => '', 'email' => '' ] ),
			'action'       => self::url(),
			'links'        => self::links( $user_id ),
			'nonce'        => '',
			'started'      => '',
			'can_list'     => $user_id && AccountType::can_list( $user_id ),
			'name'         => $user_id ? (string) get_user_meta( $user_id, 'first_name', true ) : '',
		];

		if ( $user_id ) {
			$args['view'] = 'member';
		} elseif ( '' !== $token ) {
			$pending      = self::pending( $token );
			$args['view'] = $pending ? 'confirm' : 'expired';
			if ( $pending ) {
				$args['values']['email'] = $pending['email'];
				$args['action']          = add_query_arg( self::CONFIRM_KEY, $token, self::url() );
				$args['nonce']           = wp_create_nonce( 'spd_community_confirm' );
			}
		} elseif ( 'sent' === $flag ) {
			$args['view'] = 'sent';
		} else {
			$args = self::form_args() + $args;
		}

		ob_start();
		$template = SPD_PATH . 'templates/community-join.php';
		if ( is_readable( $template ) ) {
			include $template;
		}

		return (string) ob_get_clean();
	}

	/**
	 * Everything templates/registration-form.php needs, for the join page and the home page widget.
	 *
	 * @return array
	 */
	public static function form_args() {
		$values = wp_parse_args( self::$state['values'], [ 'first_name' => '', 'last_name' => '', 'email' => '', 'type' => self::linked_type() ] );

		return [
			'errors'       => self::$state['errors'],
			'values'       => $values,
			'types'        => self::types(),
			'action'       => self::here(),
			'links'        => self::legal_links(),
			'nonce'        => wp_create_nonce( 'spd_community_join' ),
			'started'      => self::sign_started( time() ),
			'min_password' => self::MIN_PASSWORD,
		];
	}

	/**
	 * Which part of the home page a visitor asked for: 'sent' (form was sent), 'form' (registration
	 * link or a form with errors) or '' (nothing special).
	 *
	 * @return string
	 */
	public static function home_view() {
		if ( self::$state['errors'] ) {
			return 'form';
		}
		if ( 'sent' === self::flag() ) {
			return 'sent';
		}

		return isset( $_GET[ self::TYPE_KEY ] ) ? 'form' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	}

	/**
	 * Can the registration form be used on this request?
	 *
	 * @return bool
	 */
	public static function active() {
		return shortcode_exists( self::SHORTCODE ) && self::available();
	}

	/**
	 * Links used on the page.
	 *
	 * @param int $user_id Signed-in user, or 0.
	 *
	 * @return array<string,string>
	 */
	private static function links( $user_id ) {
		// Professionals and staff: their listings, or how to get the first one.
		$listing = [];
		if ( $user_id && function_exists( 'rtcl' ) && AccountType::can_list( $user_id ) ) {
			$all     = ProfessionalJoin::listing_links();
			$listing = UpgradeCta::user_has_listing( $user_id )
				? [ 'my_listings' => $all['my_listings'] ]
				: [
					'directory' => $all['listings'],
					'form'      => $all['form'],
				];
		}

		return array_merge(
			self::legal_links(),
			[
				'login'        => wp_login_url(),
				'lostpassword' => wp_lostpassword_url(),
				'community'    => home_url( '/' ),
				'profile'      => $user_id && function_exists( 'bp_core_get_user_domain' ) ? (string) bp_core_get_user_domain( $user_id ) : '',
				'professional' => ProfessionalJoin::available() ? ProfessionalJoin::url() : '',
			],
			$listing
		);
	}

	/* -------------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------------- */

	/**
	 * @return string "sent", "welcome" or another display flag from the address.
	 */
	private static function flag() {
		return isset( $_GET['spd_join'] ) && is_string( $_GET['spd_join'] ) ? sanitize_key( wp_unslash( $_GET['spd_join'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	}

	/**
	 * Account type named in the link (/?join=professional), or '' (the visitor chooses).
	 *
	 * @return string
	 */
	private static function linked_type() {
		$key  = isset( $_GET[ self::TYPE_KEY ] ) && is_string( $_GET[ self::TYPE_KEY ] ) ? sanitize_key( wp_unslash( $_GET[ self::TYPE_KEY ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselects a radio button only.
		$type = isset( self::TYPE_LINKS[ $key ] ) ? self::TYPE_LINKS[ $key ] : '';

		return isset( self::types()[ $type ] ) ? $type : '';
	}

	/**
	 * Posted account type: one a visitor may choose, or ''.
	 *
	 * @return string
	 */
	private static function posted_type() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
		$type = isset( $_POST['spd_account_type'] ) && is_string( $_POST['spd_account_type'] ) ? sanitize_key( wp_unslash( $_POST['spd_account_type'] ) ) : '';

		return isset( self::types()[ $type ] ) ? $type : '';
	}

	/**
	 * Check the posted nonce; sets the "expired" error when it is wrong.
	 *
	 * @param string $action Nonce action.
	 *
	 * @return bool
	 */
	private static function nonce_ok( $action ) {
		$nonce = isset( $_POST['spd_join_nonce'] ) && is_string( $_POST['spd_join_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['spd_join_nonce'] ) ) : '';
		if ( wp_verify_nonce( $nonce, $action ) ) {
			return true;
		}
		self::$state['errors']['form'] = __( 'Your session has expired. Please try again.', 'slimming-plus' );

		return false;
	}

	/**
	 * Posted password, trimmed and still slashed: WordPress's login and reset forms use it that way,
	 * so a password with quotes keeps working there.
	 *
	 * @return string
	 */
	private static function posted_password() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- a password must not be altered; it is only hashed or compared.
		return isset( $_POST['spd_password'] ) && is_string( $_POST['spd_password'] ) ? trim( $_POST['spd_password'] ) : '';
	}

	/**
	 * Why this password is refused, or ''.
	 *
	 * @param string $password Posted password (slashed).
	 * @param array  $values   Clean form values.
	 *
	 * @return string
	 */
	private static function password_error( $password, array $values ) {
		$plain  = wp_unslash( $password );
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $plain ) : strlen( $plain );
		if ( $length < self::MIN_PASSWORD ) {
			/* translators: %d: number of characters */
			return sprintf( __( 'Please choose a password with at least %d characters.', 'slimming-plus' ), self::MIN_PASSWORD );
		}
		if ( strlen( $plain ) > self::MAX_PASSWORD ) {
			return __( 'This password is too long.', 'slimming-plus' );
		}

		$lower = strtolower( $plain );
		$email = strtolower( $values['email'] );
		$easy  = [
			$email,
			(string) strtok( $email, '@' ),
			strtolower( $values['first_name'] . $values['last_name'] ),
			strtolower( $values['first_name'] . ' ' . $values['last_name'] ),
			'password',
			'password1',
			'password123',
			'12345678',
			'123456789',
			'1234567890',
			'qwertyuiop',
			'qwerty123',
			'iloveyou',
			'slimming',
			'slimmingplus',
		];
		if ( in_array( $lower, $easy, true ) || 1 === count( array_unique( str_split( $lower ) ) ) ) {
			return __( 'This password is too easy to guess. Please choose another one.', 'slimming-plus' );
		}

		return '';
	}

	/**
	 * Token from the confirmation link, or ''.
	 *
	 * @return string
	 */
	private static function token() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- secret link; the POST that uses it has a nonce.
		$token = isset( $_GET[ self::CONFIRM_KEY ] ) && is_string( $_GET[ self::CONFIRM_KEY ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::CONFIRM_KEY ] ) ) : '';
		if ( '' === $token ) {
			return '';
		}

		return preg_match( '/\A[a-f0-9]{64}\z/', $token ) ? $token : 'invalid';
	}

	/**
	 * @param string $token Token.
	 *
	 * @return string Transient key: the token itself is never stored.
	 */
	private static function pending_key( $token ) {
		return self::PENDING_PREFIX . substr( hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ), 0, 40 );
	}

	/**
	 * Request waiting for this token, or null.
	 *
	 * @param string $token Token.
	 *
	 * @return array|null
	 */
	private static function pending( $token ) {
		if ( '' === $token || 'invalid' === $token ) {
			return null;
		}
		$pending = get_transient( self::pending_key( $token ) );
		if ( ! is_array( $pending ) || empty( $pending['email'] ) || empty( $pending['hash'] ) || ! isset( $pending['first_name'], $pending['last_name'], $pending['time'], $pending['wrong'] ) ) {
			return null;
		}

		return $pending;
	}
}
