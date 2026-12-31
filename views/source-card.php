<?php
/**
 * Retained WP Pusher source review.
 *
 * @var string $error
 * @var string $info
 * @var list<array<string,mixed>> $rows Complete passive row display models.
 * @var bool                $has_error
 * @var bool                $has_info
 * @var bool                $legacy_data_present
 * @var bool                $apply_visible
 * @var string              $apply_class
 * @var string              $apply_message
 * @var bool                $completion_visible
 * @var string              $plugins_url
 */


defined( 'ABSPATH' ) || exit;

$ran_booster_wp_pusher_migrator_apply_role = 'notice-success' === $apply_class ? 'status' : 'alert';
?>
<section class="ran-booster-card ran-booster-portability__flow ran-booster-wp-pusher-migrator" data-ran-booster-card="transporter" id="ran-booster-portability-wp-pusher" aria-labelledby="ran-booster-portability-wp-pusher-heading" hidden><div class="ran-wp-ui-card ran-wp-ui-box-sizing ran-booster-card__surface"><div class="ran-booster-card__content">
	<header class="ran-booster-portability__flow-header">
		<h3 id="ran-booster-portability-wp-pusher-heading" class="ran-booster-section__title" tabindex="-1"><?php esc_html_e( 'Migrate from WP Pusher', 'ran-booster-wp-pusher-migrator' ); ?></h3>
		<p><?php esc_html_e( 'Adopt each package into Booster and check the result before continuing. Migrated packages start with automatic deployments turned off, and your WP Pusher database records are left untouched so switching back remains safe.', 'ran-booster-wp-pusher-migrator' ); ?></p>
		<p id="ran-booster-wp-pusher-credential-guidance"><?php esc_html_e( 'For private repositories, enter the saved Booster credential ID (cred_...) from Booster’s Credentials screen.', 'ran-booster-wp-pusher-migrator' ); ?></p>
	</header>

	<?php if ( $apply_visible ) { ?>
		<?php echo \RAN\BoosterWpPusherMigrator\MigrationPresenter::notice_markup( $apply_class, '<p>' . esc_html( $apply_message ) . '</p>', '', '', array(), $ran_booster_wp_pusher_migrator_apply_role ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside notice_markup. ?>
	<?php } ?>

	<?php if ( $has_error ) { ?>
		<?php echo \RAN\BoosterWpPusherMigrator\MigrationPresenter::notice_markup( 'error', '<p>' . esc_html( $error ) . '</p>', '', '', array(), 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside notice_markup. ?>
	<?php } elseif ( $has_info ) { ?>
		<?php echo \RAN\BoosterWpPusherMigrator\MigrationPresenter::notice_markup( 'info', '<p>' . esc_html( $info ) . '</p>', '', '', array(), 'status' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside notice_markup. ?>
	<?php } else { ?>
		<?php if ( $legacy_data_present && array() !== $rows ) { ?>
			<?php echo \RAN\BoosterWpPusherMigrator\MigrationPresenter::notice_markup( 'warning', '<p>' . esc_html__( 'WP Pusher settings found: not all WP Pusher settings can be migrated. Private repositories require a Booster credential ID.', 'ran-booster-wp-pusher-migrator' ) . '</p>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside notice_markup. ?>
		<?php } ?>

		<?php if ( array() !== $rows ) { ?>
			<div class="ran-booster-data-table-wrap ran-booster-portability__table-scroll ran-booster-wp-pusher-migrator__table-scroll" role="region" aria-labelledby="ran-booster-portability-wp-pusher-heading" tabindex="0">
				<table class="widefat striped ran-booster-portability__review-table ran-booster-wp-pusher-migrator__packages">
					<caption class="screen-reader-text"><?php esc_html_e( 'WP Pusher packages detected for migration', 'ran-booster-wp-pusher-migrator' ); ?></caption>
					<colgroup>
						<col class="ran-booster-wp-pusher-migrator__package-column">
						<col class="ran-booster-wp-pusher-migrator__repository-column">
						<col class="ran-booster-wp-pusher-migrator__status-column">
						<col class="ran-booster-wp-pusher-migrator__action-column">
					</colgroup>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Installed package', 'ran-booster-wp-pusher-migrator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Repository', 'ran-booster-wp-pusher-migrator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'ran-booster-wp-pusher-migrator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Action', 'ran-booster-wp-pusher-migrator' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Renderer passes this exact row local into source-row.php. ?>
							<?php
							require __DIR__ . '/source-row.php';
							?>
						<?php } ?>
					</tbody>
				</table>
			</div>
		<?php } ?>
		<?php
		require __DIR__ . '/migration-complete.php';
		?>
	<?php } ?>
</div></div></section>
