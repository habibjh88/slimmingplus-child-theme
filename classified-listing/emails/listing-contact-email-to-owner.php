<?php
/**
 * Listing enquiry e-mail to the professional (owner or listing e-mail).
 * Slimming Plus override of classified-listing/templates/emails/listing-contact-email-to-owner.php (same @version).
 * Changes: enquiry wording, neutral greeting (pre-filled listings are owned by the admin),
 * the message shown with its line breaks (CL escapes the <br> its handler added), a
 * reply hint, and a claim hint on listings that are not claimed yet. Lead Manager branch kept.
 *
 * @author        RadiusTheme
 * @package       ClassifiedListing/Templates/Emails
 * @version       1.3.0
 *
 * @var RtclEmail $email
 * @var Listing   $listing
 * @var array     $data
 */

use Rtcl\Helpers\Link;
use Rtcl\Models\Listing;
use Rtcl\Models\RtclEmail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if lead manager gates contact info for this listing owner.
$show_contact = true;
if ( class_exists( \RtclLeadManager\Helpers\Functions::class ) ) {
	$show_contact = \RtclLeadManager\Helpers\Functions::owner_has_lead_access( $listing->get_owner_id() );
}

/**
 * @hooked RtclEmails::email_header() Output the email header
 */
do_action( 'rtcl_email_header', $email );

// Pre-filled free listings belong to an admin until a professional claims them.
$spd_owner      = get_userdata( $listing->get_owner_id() );
$spd_unclaimed  = defined( 'RTCL_CLAIM_LISTING_VERSION' )
	&& 'yes' !== get_post_meta( $listing->get_id(), 'rtcl_claimed_listing', true )
	&& $spd_owner && user_can( $spd_owner, 'manage_options' );
$spd_sender     = isset( $data['name'] ) ? (string) $data['name'] : '';
$spd_message    = isset( $data['message'] ) ? wp_kses( wp_unslash( (string) $data['message'] ), [ 'br' => [] ] ) : '';
?>
	<p style="margin: 0 0 16px;"><?php esc_html_e( 'Hello,', 'slimming-plus' ); ?></p>
	<p style="margin: 0 0 16px;"><?php
		printf(
			/* translators: 1: listing link, 2: site name. */
			esc_html__( 'You have a new enquiry about your listing %1$s on %2$s.', 'slimming-plus' ),
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( $listing->get_the_permalink() ), esc_html( $listing->get_the_title() ) ),
			esc_html( get_bloginfo( 'name', 'display' ) )
		); ?></p>
<?php if ( $show_contact ) : ?>
	<p style="margin: 0 0 16px;">
		<?php printf( '<strong>%s</strong> %s', esc_html__( 'Name:', 'slimming-plus' ), esc_html( $spd_sender ) ); ?><br>
		<?php printf( '<strong>%s</strong> %s', esc_html__( 'Email:', 'slimming-plus' ), esc_html( isset( $data['email'] ) ? (string) $data['email'] : '' ) ); ?><br>
	<?php if ( ! empty( $data['phone'] ) ) : ?>
		<?php printf( '<strong>%s</strong> %s', esc_html__( 'Phone:', 'slimming-plus' ), esc_html( (string) $data['phone'] ) ); ?><br>
	<?php endif; ?>
	</p>
	<p style="margin: 0 0 4px;"><strong><?php esc_html_e( 'Message:', 'slimming-plus' ); ?></strong></p>
	<p style="margin: 0 0 16px;"><?php echo $spd_message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() above, <br> only. ?></p>
	<p style="margin: 0 0 16px;"><?php
		/* translators: %s: sender name. */
		printf( esc_html__( 'Reply to this e-mail to answer %s directly.', 'slimming-plus' ), esc_html( $spd_sender ) ); ?></p>
<?php else : ?>
	<p style="margin: 0 0 16px;"><?php esc_html_e( 'A new lead has been added to your account. Please check it from your dashboard.', 'classified-listing' ); ?></p>
	<p style="margin: 0 0 16px;">
		<a href="<?php echo esc_url( Link::get_account_endpoint_url( 'leads' ) ); ?>" style="display:inline-block;padding:10px 20px;background-color:#3232FF;color:#ffffff;text-decoration:none;border-radius:4px;font-size:14px;">
			<?php esc_html_e( 'View Leads Dashboard', 'classified-listing' ); ?>
		</a>
	</p>
<?php endif; ?>
<?php if ( $spd_unclaimed ) : ?>
	<p style="margin: 0 0 16px;"><?php
		printf(
			/* translators: %s: listing link. */
			esc_html__( 'Is this your listing? Claim it on %s to keep your details up to date and upgrade your profile.', 'slimming-plus' ),
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( $listing->get_the_permalink() ), esc_html( $listing->get_the_title() ) )
		); ?></p>
<?php endif; ?>
<?php

/**
 * @hooked RtclEmails::email_footer() Output the email footer
 */
do_action( 'rtcl_email_footer', $email );
