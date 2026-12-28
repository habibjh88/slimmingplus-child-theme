<?php
/**
 * Professional profile hero ([spd_profile_hero], src/Cl/ProfilePage.php).
 *
 * Variables: $args = { title, photo (img HTML from wp_get_attachment_image or ''), initials,
 * category ({ name, url }|null), badges (HTML from CL's listing badges), places (string[]),
 * coverage (string[]), excerpt, contact (bool), tel, website, upgrade (URL or ''),
 * upgrade_label (button text, '' = "Upgrade your listing") }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd = isset( $args ) && is_array( $args ) ? $args : [];

$spd_title    = isset( $spd['title'] ) ? (string) $spd['title'] : '';
$spd_photo    = isset( $spd['photo'] ) ? (string) $spd['photo'] : '';
$spd_initials = isset( $spd['initials'] ) ? (string) $spd['initials'] : '';
$spd_category = isset( $spd['category'] ) && is_array( $spd['category'] ) ? $spd['category'] : null;
$spd_badges   = isset( $spd['badges'] ) ? (string) $spd['badges'] : '';
$spd_places   = isset( $spd['places'] ) && is_array( $spd['places'] ) ? array_filter( $spd['places'], 'is_string' ) : [];
$spd_coverage = isset( $spd['coverage'] ) && is_array( $spd['coverage'] ) ? array_filter( $spd['coverage'], 'is_string' ) : [];
$spd_excerpt  = isset( $spd['excerpt'] ) ? (string) $spd['excerpt'] : '';
$spd_contact  = ! empty( $spd['contact'] );
$spd_tel      = isset( $spd['tel'] ) ? (string) $spd['tel'] : '';
$spd_website  = isset( $spd['website'] ) ? (string) $spd['website'] : '';
$spd_upgrade  = isset( $spd['upgrade'] ) ? (string) $spd['upgrade'] : '';
$spd_up_label = ! empty( $spd['upgrade_label'] ) ? (string) $spd['upgrade_label'] : __( 'Upgrade your listing', 'slimming-plus' );
?>
<div class="spd-hero">
	<div class="spd-hero__photo<?php echo '' === $spd_photo ? ' spd-hero__photo--empty' : ''; ?>">
		<?php if ( '' !== $spd_photo ) : ?>
			<?php echo wp_kses_post( $spd_photo ); ?>
		<?php else : ?>
			<span class="spd-hero__initials" aria-hidden="true"><?php echo esc_html( $spd_initials ); ?></span>
		<?php endif; ?>
	</div>

	<div class="spd-hero__body">
		<?php if ( $spd_category || '' !== $spd_badges ) : ?>
			<div class="spd-hero__tags">
				<?php if ( $spd_category && ! empty( $spd_category['name'] ) ) : ?>
					<?php if ( ! empty( $spd_category['url'] ) ) : ?>
						<a class="spd-hero__profession" href="<?php echo esc_url( $spd_category['url'] ); ?>"><?php echo esc_html( $spd_category['name'] ); ?></a>
					<?php else : ?>
						<span class="spd-hero__profession"><?php echo esc_html( $spd_category['name'] ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( '' !== $spd_badges ) : ?>
					<span class="spd-hero__badges"><?php echo wp_kses_post( $spd_badges ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<h1 class="spd-hero__name entry-title"><?php echo esc_html( $spd_title ); ?></h1>

		<?php if ( $spd_places || $spd_coverage ) : ?>
			<ul class="spd-hero__where">
				<?php if ( $spd_places ) : ?>
					<li class="spd-hero__place"><i class="rtcl-icon rtcl-icon-location" aria-hidden="true"></i><?php echo esc_html( implode( ', ', $spd_places ) ); ?></li>
				<?php endif; ?>
				<?php foreach ( $spd_coverage as $spd_cover ) : ?>
					<li class="spd-hero__cover"><?php echo esc_html( $spd_cover ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( '' !== $spd_excerpt ) : ?>
			<p class="spd-hero__intro"><?php echo esc_html( $spd_excerpt ); ?></p>
		<?php endif; ?>

		<?php if ( $spd_contact || '' !== $spd_tel || '' !== $spd_website || '' !== $spd_upgrade ) : ?>
			<div class="spd-hero__actions">
				<?php if ( $spd_contact ) : ?>
					<a class="spd-btn spd-btn--primary" href="#spd-contact"><i class="rtcl-icon rtcl-icon-mail" aria-hidden="true"></i><?php esc_html_e( 'Send an enquiry', 'slimming-plus' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $spd_tel ) : ?>
					<a class="spd-btn" href="<?php echo esc_url( 'tel:' . $spd_tel, [ 'tel' ] ); ?>"><i class="rtcl-icon rtcl-icon-phone" aria-hidden="true"></i><?php esc_html_e( 'Call', 'slimming-plus' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $spd_website ) : ?>
					<a class="spd-btn" href="<?php echo esc_url( $spd_website ); ?>" target="_blank" rel="nofollow noopener noreferrer"><i class="rtcl-icon rtcl-icon-globe" aria-hidden="true"></i><?php esc_html_e( 'Website', 'slimming-plus' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $spd_upgrade ) : ?>
					<a class="spd-btn spd-btn--upgrade" href="<?php echo esc_url( $spd_upgrade ); ?>"><?php echo esc_html( $spd_up_label ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
