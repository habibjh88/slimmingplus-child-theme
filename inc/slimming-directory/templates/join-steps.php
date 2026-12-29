<?php
/**
 * Welcome header + "next steps" list, shared by both sign-up pages (professional-join.php,
 * community-join.php). Loaded with load_template(), reads everything from $args:
 * done (bool, green tick instead of the person icon), title, text,
 * steps: list of [ icon, title, text, url, label ]. A step without a url is skipped.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_done  = ! empty( $args['done'] );
$spd_title = isset( $args['title'] ) ? (string) $args['title'] : '';
$spd_text  = isset( $args['text'] ) ? (string) $args['text'] : '';
$spd_steps = isset( $args['steps'] ) && is_array( $args['steps'] ) ? $args['steps'] : [];
$spd_steps = array_values(
	array_filter(
		$spd_steps,
		static function ( $step ) {
			return is_array( $step ) && ! empty( $step['url'] ) && isset( $step['icon'], $step['title'], $step['text'], $step['label'] );
		}
	)
);

// Fixed line icons (24 x 24), printed as they are: no outside data.
$spd_icons = [
	'check'     => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
	'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-3.8 3.7-6 7.5-6s6.7 2.2 7.5 6"/>',
	'chat'      => '<path d="M20.5 11.5a7.5 7.5 0 0 1-7.5 7.5H4l1.8-3.2A7.5 7.5 0 1 1 20.5 11.5z"/><path d="M9.5 10h7M9.5 13.5h4.5"/>',
	'briefcase' => '<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M8.5 7.5V6a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v1.5M3.5 12.5h17"/>',
	'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
	'plus'      => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8.5v7M8.5 12h7"/>',
	'settings'  => '<path d="M4 7h9M18 7h2M4 17h2M11 17h9"/><circle cx="15.5" cy="7" r="2.5"/><circle cx="8.5" cy="17" r="2.5"/>',
];

$spd_icon = static function ( $name ) use ( $spd_icons ) {
	$paths = isset( $spd_icons[ $name ] ) ? $spd_icons[ $name ] : $spd_icons['check'];
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup from the list above.
	echo '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
};
?>
<section class="spd-welcome">
	<header class="spd-welcome__head"<?php echo $spd_done ? ' role="status"' : ''; ?>>
		<span class="spd-welcome__badge<?php echo $spd_done ? ' spd-welcome__badge--done' : ''; ?>"><?php $spd_icon( $spd_done ? 'check' : 'user' ); ?></span>
		<div class="spd-welcome__intro">
			<h2 class="spd-welcome__title"><?php echo esc_html( $spd_title ); ?></h2>
			<?php if ( '' !== $spd_text ) : ?>
				<p class="spd-welcome__text"><?php echo esc_html( $spd_text ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $spd_steps ) : ?>
		<div class="spd-welcome__body">
			<h3 class="spd-welcome__label"><?php esc_html_e( 'Your next steps', 'slimming-plus' ); ?></h3>
			<ul class="spd-welcome__steps">
				<?php foreach ( $spd_steps as $spd_index => $spd_step ) : ?>
					<li class="spd-welcome__step">
						<span class="spd-welcome__icon"><?php $spd_icon( $spd_step['icon'] ); ?></span>
						<div class="spd-welcome__info">
							<h4 class="spd-welcome__name"><?php echo esc_html( $spd_step['title'] ); ?></h4>
							<p class="spd-welcome__desc"><?php echo esc_html( $spd_step['text'] ); ?></p>
						</div>
						<a class="spd-welcome__action<?php echo 0 === $spd_index ? ' spd-welcome__action--main' : ''; ?>" href="<?php echo esc_url( $spd_step['url'] ); ?>"><?php echo esc_html( $spd_step['label'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</section>
