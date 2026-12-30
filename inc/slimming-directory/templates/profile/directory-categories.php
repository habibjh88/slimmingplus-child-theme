<?php
/**
 * Location and category lists of the "Professional Directory" panel (src/BuddyBoss/ProfileDirectory.php).
 *
 * Reads $args only: groups (main categories with name, url, children), locations (same shape: nations with
 * their areas), location_title, text, button, url (directory page or '').
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_groups = isset( $args['groups'] ) && is_array( $args['groups'] ) ? $args['groups'] : [];
$spd_places = isset( $args['locations'] ) && is_array( $args['locations'] ) ? $args['locations'] : [];
$spd_ptitle = isset( $args['location_title'] ) && is_string( $args['location_title'] ) ? $args['location_title'] : '';
$spd_text   = isset( $args['text'] ) && is_string( $args['text'] ) ? $args['text'] : '';
$spd_button = isset( $args['button'] ) && is_string( $args['button'] ) ? $args['button'] : '';
$spd_url    = isset( $args['url'] ) && is_string( $args['url'] ) ? $args['url'] : '';
?>
<?php if ( $spd_places ) : ?>
	<h3 class="spd-dirbox__heading"><?php echo esc_html( $spd_ptitle ); ?></h3>
	<nav class="spd-dirbox__places" aria-label="<?php esc_attr_e( 'Directory locations', 'slimming-plus' ); ?>">
		<?php foreach ( $spd_places as $spd_place ) : ?>
			<?php if ( $spd_place['children'] ) : ?>
				<details class="spd-dirbox__place">
					<summary class="spd-dirbox__place-name">
						<span><?php echo esc_html( $spd_place['name'] ); ?></span>
						<svg class="spd-dirbox__place-arrow" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
					</summary>
					<ul class="spd-dirbox__list spd-dirbox__areas">
						<li>
							<a class="spd-dirbox__link spd-dirbox__link--all" href="<?php echo esc_url( $spd_place['url'] ); ?>">
								<?php
								/* translators: %s: nation, e.g. England */
								echo esc_html( sprintf( __( 'All of %s', 'slimming-plus' ), $spd_place['name'] ) );
								?>
							</a>
						</li>
						<?php foreach ( $spd_place['children'] as $spd_item ) : ?>
							<li><a class="spd-dirbox__link" href="<?php echo esc_url( $spd_item['url'] ); ?>"><?php echo esc_html( $spd_item['name'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php else : ?>
				<ul class="spd-dirbox__list spd-dirbox__place">
					<li><a class="spd-dirbox__main" href="<?php echo esc_url( $spd_place['url'] ); ?>"><?php echo esc_html( $spd_place['name'] ); ?></a></li>
				</ul>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>
	<h3 class="spd-dirbox__heading"><?php esc_html_e( 'Browse by category', 'slimming-plus' ); ?></h3>
<?php endif; ?>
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
