<?php
/**
 * Line for an admin who opened this account with BuddyBoss' "View As" (src/Cl/BusinessArea.php).
 * Goes inside an .spd-area element. Reads $args only: url (BusinessArea::switch_back_url()).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['url'] ) ) {
	return;
}
?>
<p class="spd-area__info">
	<?php esc_html_e( 'You are viewing this account as an admin.', 'slimming-plus' ); ?>
	<a href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'Switch back to Admin', 'slimming-plus' ); ?></a>
</p>
