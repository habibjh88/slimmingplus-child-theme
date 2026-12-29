<?php
/**
 * Qualifications, memberships and registrations on the professional profile
 * (CL's repeater element, src/Cl/ProfilePage.php). The first filled field is the entry's name.
 *
 * Included by CL's template loader: $args = { form, field (CL form field), fieldUuid }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_entries = \SlimmingPlus\Directory\Cl\ProfilePage::credentials( isset( $args['field'] ) ? $args['field'] : null );
if ( ! $spd_entries ) {
	return;
}
?>
<ul class="spd-creds spd-creds--<?php echo esc_attr( str_replace( '_', '-', $args['field']->getName() ) ); ?>">
	<?php foreach ( $spd_entries as $spd_entry ) : ?>
		<li class="spd-cred">
			<span class="spd-cred__icon" aria-hidden="true"></span>
			<div class="spd-cred__body">
				<div class="spd-cred__name"><?php echo esc_html( $spd_entry['name'] ); ?></div>
				<?php if ( $spd_entry['details'] ) : ?>
					<div class="spd-cred__details">
						<?php foreach ( $spd_entry['details'] as $spd_detail ) : ?>
							<span class="spd-cred__detail">
								<?php if ( '' !== $spd_detail['label'] ) : ?>
									<span class="spd-cred__label"><?php echo esc_html( $spd_detail['label'] ); ?></span>
								<?php endif; ?>
								<span class="spd-cred__value"><?php echo esc_html( $spd_detail['value'] ); ?></span>
							</span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
