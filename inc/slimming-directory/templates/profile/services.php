<?php
/**
 * Services on the professional profile: one tile per line (CL's textarea element, src/Cl/ProfilePage.php).
 *
 * Included by CL's template loader: $args = { form, field (CL form field), fieldUuid }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_services = \SlimmingPlus\Directory\Cl\ProfilePage::services( isset( $args['field'] ) ? $args['field'] : null );
if ( ! $spd_services ) {
	return;
}
?>
<ul class="spd-services">
	<?php foreach ( $spd_services as $spd_service ) : ?>
		<li class="spd-services__item"><?php echo esc_html( $spd_service ); ?></li>
	<?php endforeach; ?>
</ul>
