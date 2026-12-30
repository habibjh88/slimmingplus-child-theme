<?php
/**
 * Elementor widget "Login and registration": the whole visitors' home page (client 2026-12-30:
 * "very simple, like Facebook.com": login and registration only, no scrolling).
 *
 * Wide screens: logo and form on the white left half (laid out like the BuddyBoss sign-in screen:
 * centred logo, large title, fields with an icon), a welcome panel with the brand artwork on
 * the right. Small screens: the form, with the welcome panel under the login while there is room for it.
 * The login shows first; "Create an account" swaps in the registration form. The swap is made of
 * links, so it also works without JavaScript (assets/js/join.js only saves the page load).
 *
 * The login posts to wp-login.php (WordPress checks it, CleanLogin picks the next page). The
 * registration form belongs to Users\CommunityJoin; without it only the login shows.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Elementor;

use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Widget_Base;
use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\CommunityJoin;

defined( 'ABSPATH' ) || exit;

final class LoginRegisterWidget extends Widget_Base {

	/**
	 * @return string
	 */
	public function get_name() {
		return Widgets::LOGIN_REGISTER;
	}

	/**
	 * @return string
	 */
	public function get_title() {
		return __( 'Login and registration', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-lock-user';
	}

	/**
	 * @return string[]
	 */
	public function get_categories() {
		return [ 'general' ];
	}

	/**
	 * @return string[]
	 */
	public function get_keywords() {
		return [ 'login', 'register', 'join', 'account', 'slimming' ];
	}

	/**
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return [ 'spd-login-register' ];
	}

	/**
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return [ 'spd-join' ];
	}

	/**
	 * Holds a nonce and a signed time: never kept in Elementor's element cache.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * @return void
	 */
	protected function register_controls() {
		$types = AccountType::types();

		$this->start_controls_section( 'section_brand', [ 'label' => __( 'Logo', 'slimming-plus' ) ] );
		$this->add_control(
			'logo',
			[
				'label'       => __( 'Logo', 'slimming-plus' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Empty: the logo from the theme options.', 'slimming-plus' ),
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_welcome', [ 'label' => __( 'Welcome panel', 'slimming-plus' ) ] );
		$this->text_control( 'welcome_title', __( 'Title', 'slimming-plus' ), __( 'Welcome to Slimming Plus', 'slimming-plus' ) );
		$this->text_control( 'welcome_text', __( 'Text', 'slimming-plus' ), __( 'A welcoming community bringing people and professionals together to share support, inspiration and advice for healthier living.', 'slimming-plus' ), Controls_Manager::TEXTAREA );
		$this->add_control(
			'welcome_image',
			[
				'label'       => __( 'Picture', 'slimming-plus' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Empty: the plus tiles of the sign-in screen. The picture fills the panel.', 'slimming-plus' ),
				'selectors'   => [ '{{WRAPPER}} .spd-home' => '--spd-h-art: url("{{URL}}");' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_login', [ 'label' => __( 'Login', 'slimming-plus' ) ] );
		$this->text_control( 'login_title', __( 'Title', 'slimming-plus' ), __( 'Sign in', 'slimming-plus' ) );
		$this->text_control( 'login_user', __( 'First field', 'slimming-plus' ), __( 'Email Address', 'slimming-plus' ) );
		$this->text_control( 'login_password', __( 'Second field', 'slimming-plus' ), __( 'Password', 'slimming-plus' ) );
		$this->text_control( 'login_remember', __( 'Tick box', 'slimming-plus' ), __( 'Remember Me', 'slimming-plus' ) );
		$this->text_control( 'login_help', __( 'Help next to the tick box', 'slimming-plus' ), __( 'Stay signed in on this device. Do not use this on a shared computer.', 'slimming-plus' ) );
		$this->text_control( 'login_button', __( 'Button', 'slimming-plus' ), __( 'Log In', 'slimming-plus' ) );
		$this->text_control( 'login_lost', __( 'Password link', 'slimming-plus' ), __( 'Forgot Password?', 'slimming-plus' ) );
		$this->text_control( 'login_prompt', __( 'Text above the registration button', 'slimming-plus' ), __( 'New to Slimming Plus?', 'slimming-plus' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_register', [ 'label' => __( 'Registration', 'slimming-plus' ) ] );
		$this->text_control( 'register_title', __( 'Title', 'slimming-plus' ), __( 'Create an account', 'slimming-plus' ) );
		$this->text_control( 'type_legend', __( 'Account type question', 'slimming-plus' ), __( 'I would like to join as', 'slimming-plus' ) );
		$this->text_control( 'community_label', __( 'Community Member: name', 'slimming-plus' ), $types[ AccountType::COMMUNITY ]['label'] );
		$this->text_control( 'community_text', __( 'Community Member: explanation', 'slimming-plus' ), $types[ AccountType::COMMUNITY ]['text'], Controls_Manager::TEXTAREA );
		$this->text_control( 'professional_label', __( 'Professional: name', 'slimming-plus' ), $types[ AccountType::PROFESSIONAL ]['label'] );
		$this->text_control( 'professional_text', __( 'Professional: explanation', 'slimming-plus' ), $types[ AccountType::PROFESSIONAL ]['text'], Controls_Manager::TEXTAREA );
		$this->text_control( 'register_button', __( 'Button', 'slimming-plus' ), __( 'Create account', 'slimming-plus' ) );
		$this->text_control( 'register_note', __( 'Text under the button', 'slimming-plus' ), __( 'We will e-mail you a link to confirm your address.', 'slimming-plus' ) );
		$this->text_control( 'register_prompt', __( 'Text before the login link', 'slimming-plus' ), __( 'Already have an account?', 'slimming-plus' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => __( 'Colours and logo size', 'slimming-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);
		$this->color_control( 'color_background', __( 'Form side', 'slimming-plus' ), '--spd-h-background' );
		$this->color_control( 'color_shade', __( 'Shade over the welcome picture', 'slimming-plus' ), '--spd-h-shade' );
		$this->color_control( 'color_heading', __( 'Headings and labels', 'slimming-plus' ), '--spd-j-heading' );
		$this->color_control( 'color_button', __( 'Buttons', 'slimming-plus' ), '--spd-h-button' );
		$this->color_control( 'color_button_hover', __( 'Buttons (hover)', 'slimming-plus' ), '--spd-h-button-hover' );
		$this->add_responsive_control(
			'logo_width',
			[
				'label'      => __( 'Logo width', 'slimming-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 80,
						'max' => 400,
					],
				],
				'selectors'  => [ '{{WRAPPER}} .spd-home' => '--spd-h-logo: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();
	}

	/**
	 * @param string $name    Control name.
	 * @param string $label   Label.
	 * @param string $default Default text.
	 * @param string $type    Control type.
	 *
	 * @return void
	 */
	private function text_control( $name, $label, $default, $type = Controls_Manager::TEXT ) {
		$this->add_control(
			$name,
			[
				'label'       => $label,
				'type'        => $type,
				'default'     => $default,
				'label_block' => true,
			]
		);
	}

	/**
	 * @param string $name     Control name.
	 * @param string $label    Label.
	 * @param string $property CSS variable it sets.
	 *
	 * @return void
	 */
	private function color_control( $name, $label, $property ) {
		$this->add_control(
			$name,
			[
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .spd-home' => $property . ': {{VALUE}};' ],
			]
		);
	}

	/**
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$text     = static function ( $key ) use ( $settings ) {
			return isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? trim( $settings[ $key ] ) : '';
		};

		$register = [];
		$view     = '';
		if ( CommunityJoin::active() ) {
			$view     = CommunityJoin::home_view();
			$register = CommunityJoin::form_args();
			$names    = [
				AccountType::COMMUNITY    => 'community',
				AccountType::PROFESSIONAL => 'professional',
			];
			foreach ( $register['types'] as $slug => $type ) {
				$label                      = $text( $names[ $slug ] . '_label' );
				$register['types'][ $slug ] = [
					'label' => '' !== $label ? $label : $type['label'],
					'text'  => $text( $names[ $slug ] . '_text' ),
				];
			}
			foreach ( [ 'legend' => 'type_legend', 'button' => 'register_button' ] as $arg => $key ) {
				if ( '' !== $text( $key ) ) {
					$register[ $arg ] = $text( $key );
				}
			}
			$register['note'] = $text( 'register_note' );
			// The home page shows the field names inside the fields (the labels stay for screen readers).
			$register['placeholders'] = true;
		}

		load_template(
			SPD_PATH . 'templates/login-register.php',
			false,
			[
				'logo'      => $this->logo_html( $settings ),
				'text'      => $text,
				'view'      => $view,
				'register'  => $register,
				// A signed-in member only gets here on /welcome/; the editor shows what visitors see.
				'signed_in' => is_user_logged_in() && ! self::is_editing(),
			]
		);
	}

	/**
	 * The chosen logo, or the site's logo.
	 *
	 * @param array $settings Widget settings.
	 *
	 * @return string HTML, escaped.
	 */
	private function logo_html( array $settings ) {
		$id  = isset( $settings['logo']['id'] ) ? absint( $settings['logo']['id'] ) : 0;
		$url = isset( $settings['logo']['url'] ) && is_string( $settings['logo']['url'] ) ? $settings['logo']['url'] : '';
		if ( Utils::get_placeholder_image_src() === $url ) {
			$url = '';
		}
		if ( ! $id && '' === $url && function_exists( 'buddyboss_theme_get_option' ) ) {
			$id = absint( buddyboss_theme_get_option( 'logo', 'id' ) );
		}
		$attr = [
			'class'   => 'spd-home__logo',
			'alt'     => get_bloginfo( 'name', 'display' ),
			'loading' => 'eager',
		];
		$html = $id ? wp_get_attachment_image( $id, 'medium_large', false, $attr ) : '';
		if ( '' === $html && '' !== $url ) {
			$html = '<img class="spd-home__logo" src="' . esc_url( $url ) . '" alt="' . esc_attr( $attr['alt'] ) . '">';
		}

		return '' !== $html ? $html : '<span class="spd-home__name">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	}

	/**
	 * @return bool
	 */
	private static function is_editing() {
		$elementor = \Elementor\Plugin::$instance;

		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() )
			|| ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}
}
