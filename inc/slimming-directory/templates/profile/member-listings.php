<?php
/**
 * A professional's listings on their BuddyBoss profile, as other members see them
 * (src/BuddyBoss/ProfileListingsTab.php): the directory's own cards, no account controls.
 *
 * Variables: $args = { rtcl_query: WP_Query of the owner's published listings }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

use Rtcl\Helpers\Functions;
use Rtcl\Helpers\Pagination;

$spd_query = isset( $args['rtcl_query'] ) && $args['rtcl_query'] instanceof WP_Query ? $args['rtcl_query'] : null;
?>
<div class="rtcl spd-member-listings">
	<?php if ( $spd_query && $spd_query->have_posts() ) : ?>
		<?php
		Functions::listing_loop_start();
		while ( $spd_query->have_posts() ) :
			$spd_query->the_post();
			// Published only, whatever the query was changed to.
			if ( 'publish' !== get_post_status() ) {
				continue;
			}
			do_action( 'rtcl_listing_loop' );
			Functions::get_template_part( 'content', 'listing' );
		endwhile;
		Functions::listing_loop_end();
		wp_reset_postdata();
		Pagination::pagination( $spd_query, true );
		?>
	<?php else : ?>
		<p class="rtcl-no-data-found"><?php esc_html_e( 'No listings yet.', 'slimming-plus' ); ?></p>
	<?php endif; ?>
</div>
