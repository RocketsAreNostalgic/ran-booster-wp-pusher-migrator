<?php
/**
 * WP Pusher migration mode chooser.
 */

defined( 'ABSPATH' ) || exit;

$ran_booster_wp_pusher_migrator_mode_icon = '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M5.38 11.00V7.50A3.62 3.62 0 0 1 9.00 3.88H15.00A3.62 3.62 0 0 1 18.62 7.50V8.86L19.88 7.59A0.88 0.88 0 1 1 21.12 8.81L18.37 11.61A0.88 0.88 0 0 1 17.13 11.61L14.38 8.81A0.88 0.88 0 1 1 15.62 7.59L16.88 8.86V7.50A1.88 1.88 0 0 0 15.00 5.62H9.00A1.88 1.88 0 0 0 7.12 7.50V11.00A0.88 0.88 0 0 1 5.38 11.00Z M15.90 13.10H19.60A2.30 2.30 0 0 1 21.90 15.40V19.10A2.30 2.30 0 0 1 19.60 21.40H15.90A2.30 2.30 0 0 1 13.60 19.10V15.40A2.30 2.30 0 0 1 15.90 13.10Z M15.90 14.90A0.50 0.50 0 0 0 15.40 15.40V19.10A0.50 0.50 0 0 0 15.90 19.60H19.60A0.50 0.50 0 0 0 20.10 19.10V15.40A0.50 0.50 0 0 0 19.60 14.90Z M4.40 13.10H8.10A2.30 2.30 0 0 1 10.40 15.40V19.10A2.30 2.30 0 0 1 8.10 21.40H4.40A2.30 2.30 0 0 1 2.10 19.10V15.40A2.30 2.30 0 0 1 4.40 13.10Z"/></svg>';
?>
<button type="button" class="ran-booster-choice-card ran-booster-portability__mode hide-if-no-js" data-portability-mode="wp-pusher" aria-controls="ran-booster-portability-wp-pusher" aria-expanded="false">
	<span class="ran-booster-choice-card__icon" aria-hidden="true"><?php echo $ran_booster_wp_pusher_migrator_mode_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static decorative SVG icon markup. ?></span>
	<span class="ran-booster-choice-card__body">
		<span class="ran-booster-choice-card__title"><?php esc_html_e( 'Migrate from WP Pusher', 'ran-booster-wp-pusher-migrator' ); ?></span>
		<span class="ran-booster-choice-card__description"><?php esc_html_e( 'Review retained WP Pusher packages and adopt them into Booster.', 'ran-booster-wp-pusher-migrator' ); ?></span>
	</span>
</button>
<a class="ran-booster-choice-card ran-booster-portability__mode hide-if-js" href="#ran-booster-portability-wp-pusher">
	<span class="ran-booster-choice-card__icon" aria-hidden="true"><?php echo $ran_booster_wp_pusher_migrator_mode_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static decorative SVG icon markup. ?></span>
	<span class="ran-booster-choice-card__body">
		<span class="ran-booster-choice-card__title"><?php esc_html_e( 'Migrate from WP Pusher', 'ran-booster-wp-pusher-migrator' ); ?></span>
		<span class="ran-booster-choice-card__description"><?php esc_html_e( 'Review retained WP Pusher packages and adopt them into Booster.', 'ran-booster-wp-pusher-migrator' ); ?></span>
	</span>
</a>
