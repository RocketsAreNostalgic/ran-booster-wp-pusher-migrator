<?php
/**
 * WP Pusher package migration completion advisory.
 *
 * @var bool                $completion_visible
 * @var string              $plugins_url
 */

defined( 'ABSPATH' ) || exit;

$ran_booster_wp_pusher_migrator_completion_body = '<p>'
	. esc_html__( 'Every retained WP Pusher package is now managed by Booster. Your WP Pusher database records were left untouched so switching back stays safe; when you are ready, uninstall WP Pusher from WordPress Plugins to remove its data.', 'ran-booster-wp-pusher-migrator' )
	. '</p><ol><li><strong>'
	. esc_html__( 'Delete WP Pusher from WordPress.', 'ran-booster-wp-pusher-migrator' )
	. '</strong> '
	. esc_html__( 'WP Pusher will remove its own settings and package table, and attempt to revoke this site’s license activation.', 'ran-booster-wp-pusher-migrator' )
	. '</li><li><strong>'
	. esc_html__( 'Confirm the site was deactivated.', 'ran-booster-wp-pusher-migrator' )
	. '</strong> '
	. esc_html__( 'Sign in to WP Pusher and revoke the site manually if it still appears.', 'ran-booster-wp-pusher-migrator' )
	. '</li><li><strong>'
	. esc_html__( 'Review repository webhooks.', 'ran-booster-wp-pusher-migrator' )
	. '</strong> '
	. esc_html__( 'If push-to-deploy was enabled, check your repository provider separately for any WP Pusher webhooks.', 'ran-booster-wp-pusher-migrator' )
	. '</li></ol>';

$ran_booster_wp_pusher_migrator_completion_actions = '<a class="button ran-wp-ui-notice__action-button" href="' . esc_url( $plugins_url ) . '">'
	. esc_html__( 'Open Installed Plugins', 'ran-booster-wp-pusher-migrator' )
	. '</a><a class="button ran-wp-ui-notice__action-button" href="https://dashboard.wppusher.com/login" target="_blank" rel="noopener noreferrer">'
	. esc_html__( 'Open WP Pusher dashboard', 'ran-booster-wp-pusher-migrator' )
	. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'ran-booster-wp-pusher-migrator' ) . '</span></a>';
?>
<div id="ran-booster-wp-pusher-migration-complete" class="ran-booster-wp-pusher-migrator__completion-panel<?php echo $completion_visible ? ' ran-booster-wp-pusher-migrator__completion-panel--visible' : ''; ?>">
	<?php echo \RAN\BoosterWpPusherMigrator\MigrationPresenter::notice_markup( 'success', $ran_booster_wp_pusher_migrator_completion_body, __( 'Migration complete!', 'ran-booster-wp-pusher-migrator' ), $ran_booster_wp_pusher_migrator_completion_actions, array( 'ran-booster-wp-pusher-migrator__completion-advisory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside notice_markup. ?>
</div>
