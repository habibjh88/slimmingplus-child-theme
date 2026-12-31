<?php
/**
 * "Featured professionals": sidebar list, or a row above the content (src/Promotions/FeaturedWidget.php).
 *
 * Reads $args only: strip (bool), title, label, button, url (plain text), cards (FeaturedProfessionals::card()).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['cards'] ) || ! is_array( $args['cards'] ) ) {
	return;
}
$spd_strip = ! empty( $args['strip'] );
?>
<div class="spd-pros<?php echo $spd_strip ? ' spd-pros--strip' : ''; ?>">
	<div class="spd-pros__head">
		<?php if ( $spd_strip && '' !== $args['title'] ) : ?>
			<h2 class="spd-pros__title"><?php echo esc_html( $args['title'] ); ?></h2>
		<?php endif; ?>
		<span class="spd-promo-label"><?php echo esc_html( $args['label'] ); ?></span>
	</div>
	<ul class="spd-pros__list">
		<?php foreach ( $args['cards'] as $spd_card ) : ?>
			<li class="spd-pros__item">
				<a class="spd-pros__link" href="<?php echo esc_url( $spd_card['url'] ); ?>">
					<span class="spd-pros__photo" aria-hidden="true"><?php echo '' !== $spd_card['photo'] ? wp_kses_post( $spd_card['photo'] ) : esc_html( $spd_card['initials'] ); ?></span>
					<span class="spd-pros__text">
						<span class="spd-pros__name"><?php echo esc_html( $spd_card['name'] ); ?></span>
						<?php if ( '' !== $spd_card['profession'] ) : ?>
							<span class="spd-pros__meta"><?php echo esc_html( $spd_card['profession'] ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $spd_card['place'] ) : ?>
							<span class="spd-pros__meta spd-pros__meta--place"><?php echo esc_html( $spd_card['place'] ); ?></span>
						<?php endif; ?>
						<?php if ( $spd_card['verified'] ) : ?>
							<span class="spd-pros__verified"><?php esc_html_e( 'Verified', 'slimming-plus' ); ?></span>
						<?php endif; ?>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( '' !== $args['button'] && ! empty( $args['url'] ) ) : ?>
		<a class="spd-pros__all" href="<?php echo esc_url( $args['url'] ); ?>"><?php echo esc_html( $args['button'] ); ?></a>
	<?php endif; ?>
</div>
