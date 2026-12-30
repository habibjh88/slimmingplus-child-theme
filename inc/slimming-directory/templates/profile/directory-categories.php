<?php
/**
 * Category list of the "Professional Directory" panel (src/BuddyBoss/ProfileDirectory.php).
 *
 * Reads $args only: groups (main categories with name, url, children), text, button, url (directory page or '').
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_groups = isset( $args['groups'] ) && is_array( $args['groups'] ) ? $args['groups'] : [];
$spd_text   = isset( $args['text'] ) && is_string( $args['text'] ) ? $args['text'] : '';
$spd_button = isset( $args['button'] ) && is_string( $args['button'] ) ? $args['button'] : '';
$spd_url    = isset( $args['url'] ) && is_string( $args['url'] ) ? $args['url'] : '';
?>
<?php if ( '' !== $spd_text ) : ?>
	<p class="spd-dirbox__text"><?php echo esc_html( $spd_text ); ?></p>
<?php endif; ?>
<nav class="spd-dirbox__nav" aria-label="<?php esc_attr_e( 'Directory categories', 'slimming-plus' ); ?>">
	<ul class="spd-dirbox__groups">
		<?php foreach ( $spd_groups as $spd_group ) : ?>
			<li class="spd-dirbox__group">
				<a class="spd-dirbox__main" href="<?php echo esc_url( $spd_group['url'] ); ?>"><?php echo esc_html( $spd_group['name'] ); ?></a>
				<?php if ( $spd_group['children'] ) : ?>
					<ul class="spd-dirbox__list">
						<?php foreach ( $spd_group['children'] as $spd_item ) : ?>
							<li><a class="spd-dirbox__link" href="<?php echo esc_url( $spd_item['url'] ); ?>"><?php echo esc_html( $spd_item['name'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php if ( '' !== $spd_button && '' !== $spd_url ) : ?>
	<a class="spd-dirbox__all" href="<?php echo esc_url( $spd_url ); ?>"><?php echo esc_html( $spd_button ); ?></a>
<?php endif; ?>
