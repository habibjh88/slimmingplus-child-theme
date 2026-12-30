<?php
/**
 * The site's logo as an image, for the login, registration and confirmation screens.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory;

defined( 'ABSPATH' ) || exit;

final class SiteLogo {

	/**
	 * The given logo, else the logo from the BuddyBoss theme options, else the site name as text.
	 *
	 * @param string $image_class Class of the image.
	 * @param string $name_class  Class of the site name (only without a logo).
	 * @param int    $id          Attachment ID of another logo.
	 * @param string $url         URL of another logo.
	 *
	 * @return string HTML, escaped.
	 */
	public static function html( $image_class, $name_class, $id = 0, $url = '' ) {
		$id  = absint( $id );
		$url = (string) $url;
		if ( ! $id && '' === $url && function_exists( 'buddyboss_theme_get_option' ) ) {
			$id = absint( buddyboss_theme_get_option( 'logo', 'id' ) );
		}
		$name = get_bloginfo( 'name' );
		$html = $id ? wp_get_attachment_image(
			$id,
			'medium_large',
			false,
			[
				'class'   => $image_class,
				'alt'     => $name,
				'loading' => 'eager',
			]
		) : '';
		if ( '' === $html && '' !== $url ) {
			$html = '<img class="' . esc_attr( $image_class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $name ) . '">';
		}

		return '' !== $html ? $html : '<span class="' . esc_attr( $name_class ) . '">' . esc_html( $name ) . '</span>';
	}
}
