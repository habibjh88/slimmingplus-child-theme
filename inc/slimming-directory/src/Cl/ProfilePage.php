<?php
/**
 * Professional profile: the listing details page (Phase 6, R20).
 *
 * The page itself is CL's Single Listing Layout builder on the Professional form (data/forms.php,
 * written by FormsStep), so an admin can move, remove or retitle every part in the form builder.
 * This class adds the three parts CL has no element for, as shortcodes placed in that layout:
 *
 *   [spd_profile_hero]    photo/logo, profession, name, badges, location + coverage, short description,
 *                         Enquire / Call / Website buttons, and an Upgrade link for the owner on the free plan.
 *   [spd_profile_gallery] intro/promo videos (YouTube/Vimeo links, R22) and the extra photos (all but the
 *                         first), for listings on an active paid plan.
 *   [spd_profile_claim]   "Is this you? Claim this listing" on an unclaimed, staff-owned listing.
 *
 * Paid-plan fields are hidden by CL itself (FBHelper::isFieldLocked(), filled by Store's
 * "Paid membership only"); the hero asks the same helper before it shows the phone or website.
 * Empty layout sections hide themselves, so a free listing reads as a compact business card.
 *
 * Display only: no request input, no writes; everything printed is escaped in the templates.
 * The shortcodes print nothing outside a single listing page.
 *
 * Needs: Classified Listing 6.0+ (layout builder; 6.3.3.1+ for locks), Store 3.2.4.1+ for the paid
 * plan check (without it the gallery is not shown), Claim Listing for the claim box.
 *
 * Off switch: add_filter( 'spd_profile_page', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\BuddyBoss\SingleLogin;
use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class ProfilePage {

	const LISTING_CLASS   = '\Rtcl\Models\Listing';
	const FB_HELPER       = '\Rtcl\Services\FormBuilder\FBHelper';
	const MEMBERSHIP_GATE = '\RtclStore\Controllers\Hooks\MembershipFieldGate';
	const CLAIM_FUNCTIONS = '\RtclClaimListing\Helpers\Functions';
	const CLAIM_HOOKS     = '\RtclClaimListing\Hooks\ActionHooks';

	/** Coverage values that mean "serves everywhere" and get a chip in the hero (sp_coverage options). */
	const WIDE_COVERAGE = [ 'nationwide', 'online' ];

	/** Coverage areas field (data/forms.php). */
	const AREAS_FIELD = 'sp_coverage_areas';

	/** Services field, one service per line (data/forms.php). */
	const SERVICES_FIELD = 'sp_services';

	/** Repeaters shown in the Credentials section (data/forms.php). */
	const CREDENTIAL_FIELDS = [ 'sp_qualifications', 'sp_memberships', 'sp_registrations' ];

	/** Most gallery photos shown. */
	const MAX_GALLERY = 30;

	/** Video links field (CL preset "Video Url"). */
	const VIDEO_FIELD = '_rtcl_video_urls';

	/** Most videos shown. */
	const MAX_VIDEOS = 3;

	/** YouTube (watch, shorts, youtu.be) or Vimeo link: same pattern CL accepts when it saves the field. */
	const VIDEO_PATTERN = '~^(?:https?://)?(?:www\.)?(?:(?:youtube\.com/(?:watch\?v=|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})|vimeo\.com/(\d+))$~';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the professional profile parts (hero, gallery, claim box) are shown.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_profile_page', true ) ) {
			return;
		}

		add_shortcode( 'spd_profile_hero', [ __CLASS__, 'hero' ] );
		add_shortcode( 'spd_profile_gallery', [ __CLASS__, 'gallery' ] );
		add_shortcode( 'spd_profile_claim', [ __CLASS__, 'claim' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
		// After CL, Pro and Claim Listing registered their hooks.
		add_action( 'wp', [ __CLASS__, 'adjust_hooks' ] );
		add_filter( 'rtcl_fb_formatted_custom_field_value', [ __CLASS__, 'coverage_areas_inline' ], 10, 2 );
		add_filter( 'rtcl_get_template', [ __CLASS__, 'element_template' ], 10, 3 );
	}

	/**
	 * Use our own markup for the services list and the credentials on the profile page; every other
	 * element keeps CL's template. CL itself skips locked (paid-plan) fields before it asks for a template.
	 *
	 * @param string $located Template file.
	 * @param string $name    Template name.
	 * @param array  $args    Template arguments (form, field, fieldUuid).
	 *
	 * @return string
	 */
	public static function element_template( $located, $name, $args = [] ) {
		$own = [
			'single-layout/elements/textarea' => 'services',
			'single-layout/elements/repeater' => 'credentials',
		];
		if ( ! is_string( $name ) || ! isset( $own[ $name ] ) || ! is_array( $args ) || empty( $args['field'] ) || ! self::is_profile_request() ) {
			return $located;
		}
		$field = $args['field'];
		if ( ! is_object( $field ) || ! method_exists( $field, 'getName' ) || ! method_exists( $field, 'getData' ) || ! method_exists( $field, 'getFormattedCustomFieldValue' ) ) {
			return $located;
		}
		if ( 'services' === $own[ $name ] ) {
			// A rich text editor field is not a plain list of lines.
			$ours = self::SERVICES_FIELD === $field->getName() && 'textarea' === $field->getData( 'editor_type', 'textarea' );
		} else {
			$ours = in_array( $field->getName(), self::CREDENTIAL_FIELDS, true );
			// An admin may add other field types (file, select…): CL's template knows how to print those.
			foreach ( $ours ? (array) $field->getData( 'fields', [] ) : [] as $sub ) {
				if ( ! is_array( $sub ) || ! in_array( $sub['element'] ?? '', [ 'text', 'number' ], true ) ) {
					$ours = false;
				}
			}
		}
		$file = SPD_PATH . 'templates/profile/' . $own[ $name ] . '.php';

		return $ours && is_readable( $file ) ? $file : $located;
	}

	/**
	 * The listing's services, one per filled line. Plain text: the template escapes it.
	 *
	 * @param object|null $field CL form field.
	 *
	 * @return string[]
	 */
	public static function services( $field ) {
		$listing = self::listing();
		$value   = $listing && is_object( $field ) ? $field->getFormattedCustomFieldValue( absint( $listing->get_id() ) ) : '';
		if ( ! is_string( $value ) ) {
			return [];
		}
		$services = [];
		foreach ( explode( "\n", str_replace( "\r", "\n", wp_strip_all_tags( $value ) ) ) as $line ) {
			// People often type their own bullets.
			$line = trim( (string) preg_replace( '/^\s*[-*•–]\s+/u', '', $line ) );
			if ( '' !== $line ) {
				$services[] = $line;
			}
		}

		return $services;
	}

	/**
	 * Entries of a credentials repeater: the first filled field is the name, the others are details with
	 * their label. Empty fields and rows are left out. Plain text: the template escapes it.
	 *
	 * @param object|null $field CL form field (repeater).
	 *
	 * @return array[] [ { name, details: [ { label, value } ] } ]
	 */
	public static function credentials( $field ) {
		$listing = self::listing();
		$rows    = $listing && is_object( $field ) ? $field->getFormattedCustomFieldValue( absint( $listing->get_id() ) ) : [];
		$entries = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$entry = [
				'name'    => '',
				'details' => [],
			];
			foreach ( is_array( $row ) ? (array) $field->getData( 'fields', [] ) : [] as $sub ) {
				$key   = is_array( $sub ) && isset( $sub['name'] ) ? (string) $sub['name'] : '';
				$value = '' !== $key && isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? trim( wp_strip_all_tags( (string) $row[ $key ] ) ) : '';
				if ( '' === $value ) {
					continue;
				}
				if ( '' === $entry['name'] ) {
					$entry['name'] = $value;
				} else {
					$entry['details'][] = [
						'label' => isset( $sub['label'] ) && is_string( $sub['label'] ) ? $sub['label'] : '',
						'value' => $value,
					];
				}
			}
			if ( '' !== $entry['name'] ) {
				$entries[] = $entry;
			}
		}

		return $entries;
	}

	/**
	 * Coverage areas are typed one per line; show them on one line, separated by commas.
	 * Display only: the saved text is not changed, and CL escapes the value when it prints it.
	 *
	 * @param mixed  $value Field value.
	 * @param object $field CL form field.
	 *
	 * @return mixed
	 */
	public static function coverage_areas_inline( $value, $field ) {
		if ( ! is_string( $value ) || ! is_object( $field ) || ! method_exists( $field, 'getName' ) || self::AREAS_FIELD !== $field->getName() ) {
			return $value;
		}
		$areas = [];
		foreach ( explode( "\n", str_replace( "\r", "\n", $value ) ) as $line ) {
			// A line may already end with its own comma.
			$line = trim( $line, " \t,;" );
			if ( '' !== $line ) {
				$areas[] = $line;
			}
		}

		return implode( ', ', $areas );
	}

	/**
	 * Register the profile CSS (the shortcodes enqueue it when they print) and load the page's script.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'spd-profile', SPD_URL . 'assets/css/profile.css', [], SPD_VERSION );
		if ( self::is_profile_request() ) {
			// The layout's own sections (about, credentials, contact…) are styled too, not only the shortcodes.
			wp_enqueue_style( 'spd-profile' );
			// Label before the share icons (CL prints icons only); quotes and backslashes can't leave the CSS string.
			$share = preg_replace( '/[^\p{L}\p{N} :.-]/u', '', __( 'Share', 'slimming-plus' ) );
			wp_add_inline_style( 'spd-profile', '.spd-profile-page{--spd-share-label:"' . $share . '"}' );
			// "Send an enquiry" opens CL's message form; gallery photos open in Pro's lightbox.
			wp_enqueue_script( 'spd-profile', SPD_URL . 'assets/js/profile.js', [ 'jquery' ], SPD_VERSION, true );
		}
	}

	/**
	 * Body class on a listing page that uses the professional layout (scopes the CSS).
	 *
	 * @param string[] $classes Body classes.
	 *
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_profile_request() ) {
			$classes[] = 'spd-profile-page';
		}

		return $classes;
	}

	/**
	 * On our layout: the claim box replaces Claim Listing's link in the actions row (one claim form per
	 * page: its popup is found by id). On a pre-filled listing (owned by staff) the contact card does not
	 * show the staff member as the professional: no author name, chat or online status.
	 *
	 * @return void
	 */
	public static function adjust_hooks() {
		if ( ! self::is_profile_request() ) {
			return;
		}
		if ( class_exists( self::CLAIM_HOOKS ) ) {
			// WordPress keys class callbacks by the name without the leading backslash.
			$claim = ltrim( self::CLAIM_HOOKS, '\\' );
			remove_action( 'rtcl_single_action_after_list_item', [ $claim, 'get_listing_claim_form' ] );
			remove_action( 'rtcl_single_listing_after_action', [ $claim, 'get_listing_form_popup' ] );
		}
		$owner = absint( get_post_field( 'post_author', get_queried_object_id() ) );
		if ( $owner && AccountType::is_staff( $owner ) ) {
			remove_action( 'rtcl_listing_seller_information', [ 'Rtcl\Controllers\Hooks\TemplateHooks', 'author_information' ], 8 );
			remove_action( 'rtcl_listing_seller_information', [ 'RtclPro\Controllers\Hooks\TemplateHooks', 'add_chat_link' ], 40 );
			remove_action( 'rtcl_listing_seller_information', [ 'RtclPro\Controllers\Hooks\TemplateHooks', 'add_user_online_status' ], 50 );
		}
	}

	/**
	 * [spd_profile_hero]
	 *
	 * @return string
	 */
	public static function hero() {
		$listing = self::listing();
		if ( ! $listing ) {
			return '';
		}
		$id    = absint( $listing->get_id() );
		$owner = absint( $listing->get_owner_id() );

		$images = self::images( $listing );
		$photo  = $images ? self::image_html( $images[0], 'medium_large', 'spd-hero__photo-img' ) : '';

		$category = null;
		$cats     = method_exists( $listing, 'get_categories' ) ? $listing->get_categories() : [];
		if ( is_array( $cats ) && $cats ) {
			$first    = reset( $cats );
			$link     = $first instanceof \WP_Term ? get_term_link( $first ) : '';
			$category = $first instanceof \WP_Term ? [
				'name' => $first->name,
				'url'  => is_wp_error( $link ) ? '' : (string) $link,
			] : null;
		}

		$places = [];
		$locs   = method_exists( $listing, 'get_locations' ) ? $listing->get_locations() : [];
		if ( is_array( $locs ) && ( ! method_exists( $listing, 'can_show_location' ) || $listing->can_show_location() ) ) {
			foreach ( array_reverse( $locs ) as $term ) {
				if ( $term instanceof \WP_Term ) {
					$places[] = $term->name;
				}
			}
		}

		$coverage = self::wide_coverage( $listing );

		// Call button: only when CL itself would show the number (owner's privacy setting).
		$phone = self::visible_meta( $listing, 'phone' );
		$tel   = '';
		if ( '' !== $phone && ( ! method_exists( '\Rtcl\Helpers\Functions', 'check_visibility' ) || \Rtcl\Helpers\Functions::check_visibility( $listing->get_author_id(), 'phone' ) ) ) {
			$digits = (string) preg_replace( '/[^0-9+]/', '', $phone );
			$tel    = strlen( (string) preg_replace( '/\D/', '', $digits ) ) >= 6 ? $digits : '';
		}
		$website = esc_url_raw( self::visible_meta( $listing, 'website' ), [ 'http', 'https' ] );

		$upgrade       = '';
		$upgrade_label = '';
		if ( $owner && get_current_user_id() === $owner && class_exists( __NAMESPACE__ . '\UpgradeCta' ) ) {
			$data    = UpgradeCta::data( $owner );
			$upgrade = $data ? (string) $data['url'] : '';
			// On a paid plan: "Upgrade to Premium"; otherwise the template's own text.
			$upgrade_label = $data && ! empty( $data['target'] ) ? UpgradeCta::upgrade_label( (string) $data['target'] ) : '';
		}

		$excerpt = get_post_field( 'post_excerpt', $id );
		$field   = self::form_field( $listing, 'excerpt' );
		if ( $field && self::locked( $field, $listing ) ) {
			$excerpt = '';
		}

		ob_start();
		$listing->the_badges();
		/**
		 * Extra badges in the profile hero (e.g. "Verified", R11).
		 *
		 * @param object $listing CL listing.
		 */
		do_action( 'spd_profile_hero_badges', $listing );
		$badges = trim( (string) ob_get_clean() );

		return self::render(
			'hero',
			[
				'title'         => get_the_title( $id ),
				'photo'         => $photo,
				'initials'      => self::initials( get_the_title( $id ) ),
				'category'      => $category,
				'badges'        => $badges,
				'places'        => $places,
				'coverage'      => $coverage,
				'excerpt'       => is_string( $excerpt ) ? $excerpt : '',
				'contact'       => self::has_contact_box( $listing ),
				'tel'           => $tel,
				'website'       => $website,
				'upgrade'       => $upgrade,
				'upgrade_label' => $upgrade_label,
			]
		);
	}

	/**
	 * [spd_profile_gallery]: videos, then the photos after the first (the first is in the hero), on an
	 * active paid plan only.
	 *
	 * @return string
	 */
	public static function gallery() {
		$listing = self::listing();
		if ( ! $listing || ! self::owner_has_plan( $listing ) ) {
			return '';
		}
		$videos = self::videos( $listing );
		$images = array_slice( self::images( $listing ), 1, self::MAX_GALLERY );
		$items  = [];
		foreach ( $images as $image_id ) {
			$full = wp_get_attachment_image_src( $image_id, '1536x1536' );
			$html = self::image_html( $image_id, 'medium_large', 'spd-gallery__img' );
			if ( $full && '' !== $html ) {
				$items[] = [
					'full'   => $full[0],
					'width'  => absint( $full[1] ),
					'height' => absint( $full[2] ),
					'html'   => $html,
				];
			}
		}
		if ( ! $items && ! $videos ) {
			return '';
		}

		return self::render(
			'gallery',
			[
				'items'  => $items,
				'videos' => $videos,
			]
		);
	}

	/**
	 * Embeds for the listing's video links (form has the field, not locked, CL's video setting on).
	 * Only YouTube / Vimeo ids are used: the player URL is built here, never taken from the link.
	 *
	 * @param object $listing CL listing.
	 *
	 * @return array[] [ { src, title } ]
	 */
	private static function videos( $listing ) {
		if ( method_exists( '\Rtcl\Helpers\Functions', 'is_video_urls_disabled' ) && \Rtcl\Helpers\Functions::is_video_urls_disabled() ) {
			return [];
		}
		$field = self::form_field( $listing, self::VIDEO_FIELD );
		if ( ! $field || self::locked( $field, $listing ) ) {
			return [];
		}
		$urls = get_post_meta( absint( $listing->get_id() ), self::VIDEO_FIELD, true );
		$urls = is_array( $urls ) ? $urls : ( is_string( $urls ) && '' !== $urls ? [ $urls ] : [] );

		/**
		 * Most videos shown on a profile.
		 *
		 * @param int $max Default 3.
		 */
		$max    = max( 0, min( 10, absint( apply_filters( 'spd_profile_max_videos', self::MAX_VIDEOS ) ) ) );
		$title  = wp_strip_all_tags( get_the_title( absint( $listing->get_id() ) ) );
		$videos = [];
		foreach ( $urls as $url ) {
			if ( count( $videos ) >= $max ) {
				break;
			}
			if ( ! is_string( $url ) || strlen( $url ) > 300 || ! preg_match( self::VIDEO_PATTERN, trim( $url ), $m ) ) {
				continue;
			}
			$src = ! empty( $m[1] )
				? 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0'
				: 'https://player.vimeo.com/video/' . $m[2] . '?dnt=1';
			if ( ! isset( $videos[ $src ] ) ) {
				/* translators: %s: professional's name */
				$videos[ $src ] = [ 'src' => $src, 'title' => sprintf( __( 'Video: %s', 'slimming-plus' ), $title ) ];
			}
		}

		return array_values( $videos );
	}

	/**
	 * [spd_profile_claim]: claim box on an unclaimed listing a staff member owns (pre-filled listings).
	 *
	 * @return string
	 */
	public static function claim() {
		$listing = self::listing();
		if ( ! $listing || ! class_exists( self::CLAIM_FUNCTIONS ) || ! method_exists( self::CLAIM_FUNCTIONS, 'claim_listing_enable' )
			|| ! class_exists( self::CLAIM_HOOKS ) || ! method_exists( self::CLAIM_HOOKS, 'get_listing_form_popup' ) ) {
			return '';
		}
		$functions = self::CLAIM_FUNCTIONS;
		if ( ! $functions::claim_listing_enable() ) {
			return '';
		}
		$id    = absint( $listing->get_id() );
		$owner = absint( $listing->get_owner_id() );
		// Only pre-filled listings (owned by staff) that nobody claimed yet.
		if ( 'yes' === get_post_meta( $id, 'rtcl_claimed_listing', true ) || ! $owner || ! AccountType::is_staff( $owner ) ) {
			return '';
		}
		$user_id = get_current_user_id();
		if ( $user_id && $user_id === $owner ) {
			return '';
		}

		$mode  = 'visitor';
		$popup = '';
		if ( $user_id ) {
			if ( AccountType::can_list( $user_id ) ) {
				$mode = 'claim';
				ob_start();
				call_user_func( [ self::CLAIM_HOOKS, 'get_listing_form_popup' ], $id );
				$popup = (string) ob_get_clean();
			} else {
				$mode = 'member';
			}
		}

		return self::render(
			'claim',
			[
				'mode'      => $mode,
				'popup'     => $popup,
				'login_url' => SingleLogin::login_url( get_permalink( $id ) ),
				'join_url'  => class_exists( '\SlimmingPlus\Directory\Users\ProfessionalJoin' ) ? ProfessionalJoin::url() : '',
			]
		);
	}

	/**
	 * Is this a single listing page that uses our layout (the builder with the hero shortcode)?
	 *
	 * @return bool
	 */
	private static function is_profile_request() {
		static $is = null;
		if ( null !== $is ) {
			return $is;
		}
		$is = false;
		if ( is_admin() || ! function_exists( 'rtcl' ) || ! is_singular( rtcl()->post_type ) || ! class_exists( self::LISTING_CLASS ) ) {
			return $is;
		}
		$listing = rtcl()->factory->get_listing( get_queried_object_id() );
		if ( ! is_a( $listing, self::LISTING_CLASS ) || ! method_exists( self::FB_HELPER, 'isEnableSingleBuilder' ) ) {
			return $is;
		}
		$helper = self::FB_HELPER;
		$form   = $helper::isEnableSingleBuilder( $listing ) ? $listing->getForm() : null;
		if ( $form && method_exists( $form, 'getSingleLayoutFields' ) ) {
			foreach ( (array) $form->getSingleLayoutFields() as $field ) {
				if ( is_array( $field ) && isset( $field['value'] ) && is_string( $field['value'] ) && false !== strpos( $field['value'], '[spd_profile_hero' ) ) {
					$is = true;
					break;
				}
			}
		}

		return $is;
	}

	/**
	 * The listing shown on this single listing page, or null (shortcode used anywhere else).
	 *
	 * @return object|null CL listing.
	 */
	private static function listing() {
		global $listing;
		if ( ! function_exists( 'rtcl' ) || ! is_singular( rtcl()->post_type ) || ! is_a( $listing, self::LISTING_CLASS ) ) {
			return null;
		}
		if ( absint( $listing->get_id() ) !== absint( get_queried_object_id() ) ) {
			return null;
		}

		return $listing;
	}

	/**
	 * Labels of the "serves everywhere" coverage options the listing ticked (Nationwide, Online), in form
	 * order; empty when the form has no coverage field or the field is locked. Used by the hero and cards.
	 *
	 * @param object $listing CL listing.
	 *
	 * @return string[]
	 */
	public static function wide_coverage( $listing ) {
		$field = self::form_field( $listing, 'sp_coverage' );
		if ( ! $field || self::locked( $field, $listing ) ) {
			return [];
		}
		// One meta row per ticked option (CL checkbox), or one array row: accept both.
		$values = [];
		foreach ( get_post_meta( absint( $listing->get_id() ), 'sp_coverage' ) as $value ) {
			foreach ( (array) $value as $one ) {
				if ( is_scalar( $one ) ) {
					$values[] = (string) $one;
				}
			}
		}
		$labels = [];
		foreach ( isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : [] as $option ) {
			if ( is_array( $option ) && isset( $option['value'], $option['label'] )
				&& in_array( (string) $option['value'], self::WIDE_COVERAGE, true ) && in_array( (string) $option['value'], $values, true ) ) {
				$labels[] = (string) $option['label'];
			}
		}

		return $labels;
	}

	/**
	 * The listing's form field with this meta name.
	 *
	 * @param object $listing CL listing.
	 * @param string $name    Meta name.
	 *
	 * @return array|null
	 */
	public static function form_field( $listing, $name ) {
		// Fields by name, once per form per request: CL's getForm() runs a query on every call,
		// and cards ask for two fields each (excerpt lock, wide coverage).
		static $by_form = [];
		$form_id = method_exists( $listing, 'get_form_id' ) ? absint( $listing->get_form_id() ) : 0;
		if ( ! $form_id || ! isset( $by_form[ $form_id ] ) ) {
			$fields = [];
			$form   = method_exists( $listing, 'getForm' ) ? $listing->getForm() : null;
			if ( is_object( $form ) && method_exists( $form, 'getFields' ) ) {
				foreach ( (array) $form->getFields() as $field ) {
					if ( is_array( $field ) && isset( $field['name'] ) && ! isset( $fields[ $field['name'] ] ) ) {
						$fields[ $field['name'] ] = $field;
					}
				}
			}
			if ( ! $form_id ) {
				return $fields[ $name ] ?? null;
			}
			$by_form[ $form_id ] = $fields;
		}

		return $by_form[ $form_id ][ $name ] ?? null;
	}

	/**
	 * Is the field hidden on this listing (paid-plan lock)? False when CL has no lock helper.
	 *
	 * @param array  $field   Form field.
	 * @param object $listing CL listing.
	 *
	 * @return bool
	 */
	public static function locked( array $field, $listing ) {
		$helper = self::FB_HELPER;

		return method_exists( $helper, 'isFieldLocked' ) && $helper::isFieldLocked( $field, $listing, 'view' );
	}

	/**
	 * A preset meta value (phone, website) when the form has that field and it is not locked.
	 *
	 * @param object $listing CL listing.
	 * @param string $name    Meta name.
	 *
	 * @return string
	 */
	private static function visible_meta( $listing, $name ) {
		$field = self::form_field( $listing, $name );
		if ( ! $field || self::locked( $field, $listing ) ) {
			return '';
		}
		$value = get_post_meta( absint( $listing->get_id() ), $name, true );

		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * Does the page show CL's contact form (Enquire button target)? Same rule as CL's seller e-mail.
	 *
	 * @param object $listing CL listing.
	 *
	 * @return bool
	 */
	private static function has_contact_box( $listing ) {
		if ( ! method_exists( '\Rtcl\Helpers\Functions', 'get_option_item' ) ) {
			return false;
		}
		if ( ! \Rtcl\Helpers\Functions::get_option_item( 'rtcl_single_listing_settings', 'has_contact_form', false, 'checkbox' ) ) {
			return false;
		}
		if ( is_user_logged_in() && get_current_user_id() === absint( $listing->get_author_id() ) ) {
			return false;
		}
		$email = get_post_meta( absint( $listing->get_id() ), 'email', true );

		return is_string( $email ) && '' !== $email;
	}

	/**
	 * Does the listing owner have an active paid plan (Store membership)? False without Store's helper.
	 *
	 * @param object $listing CL listing.
	 *
	 * @return bool
	 */
	private static function owner_has_plan( $listing ) {
		$gate = self::MEMBERSHIP_GATE;
		if ( ! class_exists( $gate ) || ! method_exists( $gate, 'user_has_membership' ) ) {
			return false;
		}
		$owner = absint( $listing->get_owner_id() );

		return $owner > 0 && (bool) $gate::user_has_membership( $owner );
	}

	/**
	 * Ids of the listing's image attachments, in CL's order. CL returns attachment props (array or
	 * object with ID) when the form builder is on, WP_Post objects on older paths: accept all three.
	 *
	 * @param object $listing CL listing.
	 *
	 * @return int[]
	 */
	private static function images( $listing ) {
		$images = method_exists( $listing, 'get_images' ) ? $listing->get_images() : [];
		$ids    = [];
		foreach ( is_array( $images ) ? $images : [] as $image ) {
			$id = 0;
			if ( is_array( $image ) && isset( $image['ID'] ) ) {
				$id = absint( $image['ID'] );
			} elseif ( is_object( $image ) && isset( $image->ID ) ) {
				$id = absint( $image->ID );
			}
			if ( $id && wp_attachment_is_image( $id ) && absint( get_post_field( 'post_parent', $id ) ) === absint( $listing->get_id() ) ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * <img> for an attachment (WordPress escapes it), alt = listing title when empty.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $size          Image size.
	 * @param string $class         CSS class.
	 *
	 * @return string
	 */
	private static function image_html( $attachment_id, $size, $class ) {
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

		return (string) wp_get_attachment_image(
			$attachment_id,
			$size,
			false,
			[
				'class'   => $class,
				'alt'     => '' !== $alt ? $alt : get_the_title(),
				'loading' => 'lazy',
			]
		);
	}

	/**
	 * Up to two initials for the photo placeholder.
	 *
	 * @param string $title Listing title.
	 *
	 * @return string
	 */
	public static function initials( $title ) {
		$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) $title ) ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = '';
		foreach ( array_slice( is_array( $words ) ? $words : [], 0, 2 ) as $word ) {
			$out .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $word, 0, 1 ) ) : strtoupper( substr( $word, 0, 1 ) );
		}

		return $out;
	}

	/**
	 * Render a template from templates/profile/ with $args.
	 *
	 * @param string $name Template name (fixed list).
	 * @param array  $args Variables.
	 *
	 * @return string
	 */
	private static function render( $name, array $args ) {
		if ( ! in_array( $name, [ 'hero', 'gallery', 'claim' ], true ) ) {
			return '';
		}
		$file = SPD_PATH . 'templates/profile/' . $name . '.php';
		if ( ! is_readable( $file ) ) {
			return '';
		}
		wp_enqueue_style( 'spd-profile' );
		ob_start();
		include $file;

		return (string) ob_get_clean();
	}
}
