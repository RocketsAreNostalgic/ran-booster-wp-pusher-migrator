<?php
/**
 * Overview prompt shown when an exact supported WP Pusher table remains.
 *
 * @var string $migration_url
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="ran-booster-panel ran-booster-onboarding__storage ran-booster-card ran-booster-wp-pusher-prompt" data-ran-booster-card="overview" aria-labelledby="ran-booster-wp-pusher-prompt-heading"><div class="ran-wp-ui-card ran-wp-ui-box-sizing ran-booster-card__surface"><div class="ran-booster-card__content">
	<div class="ran-booster-settings-section__header ran-booster-onboarding__storage-heading">
		<h3 id="ran-booster-wp-pusher-prompt-heading"><?php esc_html_e( 'Move your WP Pusher packages', 'ran-booster-wp-pusher-migrator' ); ?></h3>
		<a class="button button-primary" href="<?php echo esc_url( $migration_url ); ?>"><?php esc_html_e( 'Migrate to Booster', 'ran-booster-wp-pusher-migrator' ); ?></a>
	</div>
	<div class="ran-booster-settings-section__body">
		<p><?php esc_html_e( 'Booster found package records from WP Pusher. Review and move them into Booster before removing WP Pusher.', 'ran-booster-wp-pusher-migrator' ); ?></p>
	</div>
</div></div></section>
