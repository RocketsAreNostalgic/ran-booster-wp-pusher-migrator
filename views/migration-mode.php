<?php
/**
 * WP Pusher migration mode chooser.
 *
 * @var string $mode_icon_html Decorative SVG icon markup from Core's Portability facade, or empty string when unavailable.
 */

defined( 'ABSPATH' ) || exit;
?>
<button type="button" class="ran-booster-choice-card ran-booster-portability__mode hide-if-no-js" data-portability-mode="wp-pusher" aria-controls="ran-booster-portability-wp-pusher" aria-expanded="false">
	<?php if ( '' !== $mode_icon_html ) { ?>
		<span class="ran-booster-choice-card__icon" aria-hidden="true"><?php echo $mode_icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core PortabilityFacade::mode_icon_html() emits escaped decorative SVG markup. ?></span>
	<?php } ?>
	<span class="ran-booster-choice-card__body">
		<span class="ran-booster-choice-card__title"><?php esc_html_e( 'Migrate from WP Pusher', 'ran-booster-wp-pusher-migrator' ); ?></span>
		<span class="ran-booster-choice-card__description"><?php esc_html_e( 'Review retained WP Pusher packages and adopt them into Booster.', 'ran-booster-wp-pusher-migrator' ); ?></span>
	</span>
</button>
<a class="ran-booster-choice-card ran-booster-portability__mode hide-if-js" href="#ran-booster-portability-wp-pusher">
	<?php if ( '' !== $mode_icon_html ) { ?>
		<span class="ran-booster-choice-card__icon" aria-hidden="true"><?php echo $mode_icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core PortabilityFacade::mode_icon_html() emits escaped decorative SVG markup. ?></span>
	<?php } ?>
	<span class="ran-booster-choice-card__body">
		<span class="ran-booster-choice-card__title"><?php esc_html_e( 'Migrate from WP Pusher', 'ran-booster-wp-pusher-migrator' ); ?></span>
		<span class="ran-booster-choice-card__description"><?php esc_html_e( 'Review retained WP Pusher packages and adopt them into Booster.', 'ran-booster-wp-pusher-migrator' ); ?></span>
	</span>
</a>
