<?php
/**
 * "Professional Directory" panel above the profile content on tablets and phones
 * (src/BuddyBoss/ProfileDirectory.php).
 *
 * Reads $args only: title (plain text), body (HTML escaped in directory-categories.php).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['body'] ) || ! is_string( $args['body'] ) ) {
	return;
}
?>
<details class="spd-dirbox spd-dirbox--compact">
	<summary class="spd-dirbox__summary">
		<span class="spd-dirbox__title"><?php echo esc_html( isset( $args['title'] ) ? (string) $args['title'] : '' ); ?></span>
		<svg class="spd-dirbox__arrow" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
	</summary>
	<div class="spd-dirbox__panel">
		<?php echo $args['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in its template. ?>
	</div>
</details>
