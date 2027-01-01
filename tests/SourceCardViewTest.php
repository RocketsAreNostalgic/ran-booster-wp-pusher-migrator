<?php

declare(strict_types=1);

namespace RAN\BoosterWpPusherMigrator\Tests;

use PHPUnit\Framework\TestCase;
use RAN\AddOn\Portability\PortabilityApplyResult;
use RAN\AddOn\Portability\PortabilityCandidate;
use RAN\AddOn\Portability\PortabilityFacade;
use RAN\AddOn\Portability\PortabilityReviewResult;
use RAN\Admin\Interaction\AdminInteractionFacade;
use RAN\Admin\Interaction\AdminInteractionOutcome;
use RAN\Admin\Interaction\AdminInteractionRequest;
use RAN\Admin\Interaction\TransporterRowAdminInteractionFacade;
use RAN\BoosterWpPusherMigrator\CandidateFactory;
use RAN\BoosterWpPusherMigrator\MigrationPresenter;
use RAN\BoosterWpPusherMigrator\WpPusherPackage;
use RAN\BoosterWpPusherMigrator\WpPusherRejectedPackage;
use RAN\Extension\ExtensionMetadata;
use RuntimeException;

final class SourceCardViewTest extends TestCase {
	private ?SourceCardInteractionSpy $interaction = null;

	public function test_renders_escaped_accessible_no_javascript_review(): void {
		$source              = WpPusherPackage::from_row(
			array(
				'id'           => '1',
				'package'      => 'fixture/fixture.php',
				'repository'   => 'RocketsAreNostalgic/booster-fixture-plugin',
				'branch'       => 'main',
				'type'         => '1',
				'status'       => '1',
				'ptd'          => '0',
				'host'         => 'gh',
				'private'      => '1',
				'subdirectory' => null,
			)
		);
		$candidate           = new PortabilityCandidate(
			'plugin',
			$source->package,
			'Fixture',
			'github',
			$source->repository,
			'main'
		);
		$review              = new PortabilityReviewResult(
			$candidate,
			'blocked',
			'credential_required',
			'Use <existing> Booster credentials.',
			'v1:' . str_repeat( 'a', 64 )
		);
		$rows                = array( $this->row( $source, $candidate, $review ) );
		$error               = '';
		$info                = '';
		$has_error           = false;
		$has_info            = false;
		$legacy_data_present = true;
		$apply               = null;
		$apply_visible       = false;
		$apply_class         = 'notice-error';
		$apply_message       = '';
		$completion_visible  = false;
		$plugins_url         = 'https://example.test/wp-admin/plugins.php';
		$admin_interaction   = $this->interaction;

		ob_start();
		require dirname( __DIR__ ) . '/views/source-card.php';
		$output = (string) ob_get_clean();

		self::assertStringContainsString( '<th scope="col">', $output );
		self::assertStringContainsString( '<th scope="row">', $output );
		self::assertStringContainsString( 'class="ran-booster-wp-pusher-migrator__status-column"', $output );
		self::assertStringContainsString( 'id="ran-booster-portability-wp-pusher"', $output );
		self::assertStringContainsString( 'Adopt each package into Booster', $output );
		self::assertStringContainsString( 'WP Pusher database records are left untouched', $output );
		self::assertStringContainsString( '<caption class="screen-reader-text">WP Pusher packages detected for migration</caption>', $output );
		self::assertStringContainsString( 'data-ran-booster-card="transporter"', $output );
		self::assertStringContainsString( 'ran-booster-data-table-wrap ran-booster-portability__table-scroll', $output );
		self::assertStringContainsString( 'class="ran-booster-wp-pusher-migrator__row-error" role="alert"></div>', $output );
		self::assertStringContainsString( 'Booster credential ID (required)', $output );
		self::assertStringContainsString( 'placeholder="cred_..."', $output );
		self::assertStringContainsString( 'Use &lt;existing&gt; Booster credentials.', $output );
		self::assertStringContainsString( 'name="credential_id"', $output );
		self::assertStringContainsString( 'pattern="[A-Za-z0-9_\-]{3,64}"', $output );
		self::assertStringContainsString( 'id="ran-booster-wp-pusher-credential-guidance"', $output );
		self::assertStringContainsString( 'aria-describedby="ran-booster-wp-pusher-credential-guidance"', $output );
		self::assertStringContainsString( 'Booster’s Credentials screen', $output );
		self::assertStringContainsString( ' required', $output );
		self::assertStringContainsString( 'ran-wp-ui-notice ran-wp-ui-box-sizing is-warning', $output );
		self::assertStringContainsString( 'data-ran-booster-ui-notice data-ran-booster-ui-notice-intent="warning"', $output );
		self::assertStringContainsString( 'WP Pusher settings found: not all WP Pusher settings can be migrated. Private repositories require a Booster credential ID.', $output );
		self::assertStringContainsString( '>Check</button>', $output );
		self::assertStringNotContainsString( '>Adopt</button>', $output );
		self::assertStringNotContainsString( 'temporary bridge reads retained', $output );
		self::assertStringContainsString( 'name="_wpnonce"', $output );
		self::assertStringContainsString(
			'action="https://example.test/wp-admin/admin.php?page=ran-booster&amp;tab=portability#ran-booster-portability-wp-pusher"',
			$output
		);
		self::assertStringNotContainsString( '<script', $output );
		self::assertStringNotContainsString( 'SECRET-CANARY', $output );
	}

	public function test_renders_mode_and_evidence_prompt_as_separate_controls(): void {
		$icon_svg    = '<svg class="ran-booster-icon ran-booster-icon--branded" style="--ran-booster-icon-brand-color: #428bca; --ran-booster-icon-secondary-color: #10364e;" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path class="ran-booster-icon__secondary" d="M0 0"></path><path d="M1 1"></path></svg>';
		$portability = new SourceCardBrandedPortabilityFacade( $icon_svg );
		$presenter   = new MigrationPresenter(
			new CandidateFactory( static fn (): array => array() ),
			new SourceCardInteractionSpy(),
			$portability
		);

		ob_start();
		$presenter->render_mode();
		$mode = (string) ob_get_clean();

		$migration_url = 'https://example.test/wp-admin/admin.php?page=ran-booster&amp;tab=portability#ran-booster-portability-wp-pusher';
		ob_start();
		require dirname( __DIR__ ) . '/views/overview-prompt.php';
		$prompt = (string) ob_get_clean();

		self::assertInstanceOf( ExtensionMetadata::class, $portability->captured_extension );
		self::assertNull( $portability->captured_extension->icon_paths );
		self::assertSame( '#428bca', $portability->captured_extension->primary_color );
		self::assertSame( '#10364e', $portability->captured_extension->secondary_color );
		self::assertSame( 'https://github.com/RocketsAreNostalgic/ran-booster-wp-pusher-migrator', $portability->captured_extension->homepage_url );
		self::assertSame( 'https://github.com/RocketsAreNostalgic/ran-booster-wp-pusher-migrator/issues', $portability->captured_extension->support_url );
		self::assertSame( 1, $portability->mode_icon_calls );
		self::assertSame( 2, substr_count( $mode, '<span class="ran-booster-choice-card__icon" aria-hidden="true">' . $icon_svg . '</span>' ) );
		self::assertStringContainsString( 'data-portability-mode="wp-pusher"', $mode );
		self::assertStringContainsString( 'ran-booster-choice-card ran-booster-portability__mode hide-if-no-js', $mode );
		self::assertStringContainsString( 'ran-booster-choice-card ran-booster-portability__mode hide-if-js', $mode );
		self::assertSame( 1, substr_count( $mode, 'data-portability-mode="wp-pusher"' ) );
		self::assertStringNotContainsString( 'aria-pressed', $mode );
		self::assertStringContainsString( 'aria-controls="ran-booster-portability-wp-pusher"', $mode );
		self::assertStringContainsString( 'Migrate from WP Pusher', $mode );
		self::assertStringContainsString( 'data-ran-booster-card="overview"', $prompt );
		self::assertStringContainsString( 'class="ran-booster-settings-section__body"', $prompt );
		self::assertStringContainsString( 'Booster found package records from WP Pusher.', $prompt );
		self::assertStringContainsString( 'Migrate to Booster', $prompt );
		self::assertStringContainsString( '#ran-booster-portability-wp-pusher', $prompt );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local view source contract assertion.
		$mode_view = (string) file_get_contents( dirname( __DIR__ ) . '/views/migration-mode.php' );
		self::assertStringNotContainsString( '<svg', $mode_view );
		self::assertStringNotContainsString( 'dashicons-', $mode_view );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local CSS contract assertion.
		$styles = (string) file_get_contents( dirname( __DIR__ ) . '/assets/wp-pusher-migrator.css' );
		self::assertStringContainsString( '.ran-booster-data-table-wrap.ran-booster-wp-pusher-migrator__table-scroll', $styles );
		self::assertStringContainsString( 'overflow-x: auto;', $styles );
		self::assertStringContainsString( '.ran-booster-wp-pusher-migrator__table-scroll > .widefat', $styles );
	}

	public function test_mode_view_degrades_gracefully_without_core_mode_icon_helper(): void {
		foreach ( array(
			'legacy core facade'   => new SourceCardLegacyPortabilityFacade(),
			'headless empty reply' => new SourceCardBrandedPortabilityFacade( '   ' ),
			'missing facade'       => null,
		) as $label => $portability ) {
			$presenter = new MigrationPresenter(
				new CandidateFactory( static fn (): array => array() ),
				new SourceCardInteractionSpy(),
				$portability
			);

			ob_start();
			$presenter->render_mode();
			$mode = (string) ob_get_clean();

			self::assertStringContainsString( 'ran-booster-choice-card ran-booster-portability__mode hide-if-no-js', $mode, $label );
			self::assertStringContainsString( 'ran-booster-choice-card ran-booster-portability__mode hide-if-js', $mode, $label );
			self::assertStringContainsString( 'Migrate from WP Pusher', $mode, $label );
			self::assertStringNotContainsString( 'ran-booster-choice-card__icon', $mode, $label );
			self::assertStringNotContainsString( '<svg', $mode, $label );
		}
	}

	public function test_public_package_does_not_ask_for_credentials(): void {
		$output = $this->render_public_package();

		self::assertStringContainsString( '>Check</button>', $output );
		self::assertStringNotContainsString( 'name="credential_id"', $output );
	}

	public function test_actionable_checked_package_replaces_check_with_adopt(): void {
		$output = $this->render_public_package( 'adopt' );

		self::assertStringContainsString( '<strong>Ready to adopt</strong>', $output );
		self::assertStringContainsString( 'value="apply"', $output );
		self::assertStringContainsString( '>Adopt</button>', $output );
		self::assertStringNotContainsString( '>Check</button>', $output );
		self::assertStringNotContainsString( 'Move to Booster (deployments off)', $output );
	}

	public function test_managed_review_shows_already_managed_by_booster_and_settings_link(): void {
		$output = $this->render_public_package( 'managed' );

		self::assertStringContainsString( '<strong>Already managed by Booster</strong>', $output );
		self::assertStringContainsString( '<span>WP Pusher record left untouched.</span>', $output );
		self::assertStringContainsString( '>Settings</a>', $output );
		self::assertStringNotContainsString( '>Finish</button>', $output );
		self::assertStringNotContainsString( '>Adopt</button>', $output );
	}

	public function test_missing_adopt_capabilities_omits_adopt_button_and_explains_requirement(): void {
		$presenter = new MigrationPresenter(
			new CandidateFactory(
				static fn (): array => array( 'fixture/fixture.php' => array( 'Name' => 'Fixture Plugin' ) ),
				static fn ( string $stylesheet ): object => new FakeTheme( $stylesheet, true )
			),
			new SourceCardInteractionSpy()
		);
		$plugin    = WpPusherPackage::from_row(
			array(
				'id'           => '1',
				'package'      => 'fixture/fixture.php',
				'repository'   => 'RocketsAreNostalgic/booster-fixture-plugin',
				'branch'       => 'main',
				'type'         => '1',
				'status'       => '1',
				'ptd'          => '0',
				'host'         => 'gh',
				'private'      => '0',
				'subdirectory' => null,
			)
		);
		$theme     = WpPusherPackage::from_row(
			array(
				'id'           => '2',
				'package'      => 'booster-fixture-theme',
				'repository'   => 'RocketsAreNostalgic/booster-fixture-theme',
				'branch'       => 'main',
				'type'         => '2',
				'status'       => '1',
				'ptd'          => '0',
				'host'         => 'gh',
				'private'      => '0',
				'subdirectory' => null,
			)
		);
		$plugin_rv = new PortabilityReviewResult(
			new PortabilityCandidate( 'plugin', $plugin->package, 'Fixture Plugin', 'gh', $plugin->repository, 'main' ),
			'adopt',
			'ready',
			'Ready to adopt.',
			'v1:' . str_repeat( 'a', 64 )
		);
		$theme_rv  = new PortabilityReviewResult(
			new PortabilityCandidate( 'theme', $theme->package, 'Fixture Theme', 'gh', $theme->repository, 'main' ),
			'adopt',
			'ready',
			'Ready to adopt.',
			'v1:' . str_repeat( 'b', 64 )
		);

		$output = $this->render_rows(
			array(
				$presenter->row( $plugin, $plugin_rv, false, false ),
				$presenter->row( $theme, $theme_rv, false, false ),
			)
		);

		self::assertStringContainsString( 'install_plugins and update_plugins', $output );
		self::assertStringContainsString( 'install_themes and update_themes', $output );
		self::assertStringNotContainsString( '>Adopt</button>', $output );
	}

	public function test_blocked_review_keeps_its_reason_below_a_concise_heading(): void {
		$output = $this->render_public_package( 'blocked' );

		self::assertStringContainsString( '<strong>Cannot adopt</strong>', $output );
		self::assertStringContainsString( '<span>Repository access could not be verified.</span>', $output );
		self::assertStringContainsString( '>Check</button>', $output );
	}

	public function test_git_lab_package_renders_user_visible_unsupported_row_without_actions(): void {
		$source = WpPusherPackage::from_row(
			array(
				'id'           => '1',
				'package'      => 'fixture/fixture.php',
				'repository'   => 'fixture-group/gitlab-plugin',
				'branch'       => 'main',
				'type'         => '1',
				'status'       => '1',
				'ptd'          => '0',
				'host'         => 'gl',
				'private'      => '0',
				'subdirectory' => null,
			)
		);
		$row    = $this->row( $source, null, null );
		$output = $this->render_rows( array( $row ) );

		self::assertStringContainsString( '<strong>Cannot adopt</strong>', $output );
		self::assertStringContainsString( 'GitLab WP Pusher packages are not supported.', $output );
		self::assertStringNotContainsString( '>Check</button>', $output );
		self::assertStringNotContainsString( '>Adopt</button>', $output );
		self::assertStringNotContainsString( 'name="credential_id"', $output );
		self::assertSame( array(), $this->interaction?->rendered_operations );
	}

	public function test_enhanced_check_and_adopt_use_core_row_facade(): void {
		$interaction = new SourceCardInteractionSpy();
		$check       = $this->render_public_package( null, $interaction );

		self::assertStringContainsString( 'id="ran-booster-transporter-migration-source-', $check );
		self::assertStringContainsString( 'data-test-operation="wp-pusher:check-package"', $check );
		self::assertStringContainsString( 'name="action" value="ran_booster_wp_pusher_migrator_package"', $check );
		self::assertStringContainsString(
			'action="https://example.test/wp-admin/admin.php?page=ran-booster&amp;tab=portability#ran-booster-portability-wp-pusher"',
			$check
		);

		$import = $this->render_public_package( 'adopt', $interaction );

		self::assertStringContainsString( 'data-test-operation="wp-pusher:import-package"', $import );
		self::assertStringContainsString( '>Adopt</button>', $import );
		self::assertSame(
			array( 'wp-pusher:check-package', 'wp-pusher:import-package' ),
			$interaction->rendered_operations
		);
	}

	public function test_imported_package_replaces_actions_with_manage_settings_link(): void {
		$output = $this->render_public_package( null, null, true );

		self::assertStringContainsString( '<strong>Adopted</strong>', $output );
		self::assertStringContainsString( '<td class="ran-booster-wp-pusher-migrator__action-cell">', $output );
		self::assertStringContainsString( '>Settings</a>', $output );
		self::assertStringContainsString(
			'href="https://example.test/wp-admin/admin.php?page=ran-booster-plugins&amp;package=fixture%2Ffixture.php"',
			$output
		);
		self::assertStringNotContainsString( '>Check</button>', $output );
		self::assertStringNotContainsString( '>Adopt</button>', $output );
		self::assertSame( array(), $this->interaction?->rendered_operations );
	}

	public function test_final_imported_row_reveals_the_pending_completion_panel(): void {
		$output = $this->render_public_package( null, null, true, true );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test fixture, not a remote request.
		$styles = (string) file_get_contents( dirname( __DIR__ ) . '/assets/wp-pusher-migrator.css' );

		self::assertStringContainsString( 'data-ran-booster-wp-pusher-migration-complete="true"', $output );
		self::assertStringContainsString( 'role="status" aria-live="polite">Package migration complete.</span>', $output );
		self::assertStringContainsString( 'id="ran-booster-wp-pusher-migration-complete"', $output );
		self::assertStringNotContainsString( 'completion-panel--visible', $output );
		self::assertLessThan(
			strpos( $output, 'id="ran-booster-wp-pusher-migration-complete"' ),
			strpos( $output, 'ran-booster-wp-pusher-migrator__table-scroll' )
		);
		self::assertStringContainsString(
			'tr[data-ran-booster-wp-pusher-migration-complete="true"]',
			$styles
		);
	}

	public function test_empty_inventory_renders_the_completion_panel_visible_without_a_table(): void {
		$output = $this->render_empty_inventory();

		self::assertStringContainsString(
			'class="ran-booster-wp-pusher-migrator__completion-panel ran-booster-wp-pusher-migrator__completion-panel--visible"',
			$output
		);
		self::assertStringContainsString( 'Migration complete!', $output );
		self::assertStringContainsString( 'Every retained WP Pusher package is now managed by Booster.', $output );
		self::assertStringContainsString( 'WP Pusher database records were left untouched', $output );
		self::assertStringContainsString(
			'class="notice notice-success inline ran-wp-ui-notice ran-wp-ui-box-sizing is-success ran-booster-wp-pusher-migrator__completion-advisory"',
			$output
		);
		self::assertStringContainsString( '<h4 class="ran-wp-ui-text is-heading-md ran-wp-ui-notice__title">Migration complete!</h4>', $output );
		self::assertStringContainsString( 'class="ran-wp-ui-notice__actions"', $output );
		self::assertStringContainsString( 'class="ran-wp-ui-notice__icon"', $output );
		self::assertStringContainsString( 'WP Pusher will remove its own settings and package table', $output );
		self::assertStringContainsString( 'href="https://example.test/wp-admin/plugins.php"', $output );
		self::assertStringContainsString( 'href="https://dashboard.wppusher.com/login"', $output );
		self::assertStringContainsString( '<span class="screen-reader-text"> (opens in a new tab)</span>', $output );
		self::assertStringContainsString( 'check your repository provider separately', $output );
		self::assertStringNotContainsString( 'delete_options', $output );
		self::assertStringNotContainsString( 'drop_table', $output );
		self::assertStringNotContainsString( 'Remove unused settings', $output );
		self::assertStringNotContainsString( 'Remove empty package table', $output );
		self::assertStringNotContainsString( 'ran-booster-wp-pusher-migrator__packages', $output );
		self::assertStringNotContainsString(
			'WP Pusher settings found:',
			$output
		);
	}

	public function test_informational_empty_state_renders_info_notice_without_error_or_completion(): void {
		$output = $this->render_rows( array(), array(), 'No WP Pusher packages were detected.' );

		self::assertStringContainsString(
			'class="notice notice-info inline ran-wp-ui-notice ran-wp-ui-box-sizing is-info" data-ran-booster-ui-notice data-ran-booster-ui-notice-intent="info" role="status"',
			$output
		);
		self::assertStringContainsString( '<p>No WP Pusher packages were detected.</p>', $output );
		self::assertStringContainsString( 'class="ran-wp-ui-notice__icon"', $output );
		self::assertStringNotContainsString( 'notice-error', $output );
		self::assertStringNotContainsString( 'completion-panel--visible', $output );
		self::assertStringNotContainsString( 'ran-booster-wp-pusher-migrator__packages', $output );
	}

	public function test_rejected_subdirectory_row_renders_escaped_reason_alongside_valid_row(): void {
		$interaction = new SourceCardInteractionSpy();
		$presenter   = new MigrationPresenter(
			new CandidateFactory(
				static fn (): array => array( 'fixture/fixture.php' => array( 'Name' => 'Fixture Plugin' ) )
			),
			$interaction
		);
		$valid       = WpPusherPackage::from_row(
			array(
				'id'           => '1',
				'package'      => 'fixture/fixture.php',
				'repository'   => 'RocketsAreNostalgic/booster-fixture-plugin',
				'branch'       => 'main',
				'type'         => '1',
				'status'       => '1',
				'ptd'          => '0',
				'host'         => 'gh',
				'private'      => '0',
				'subdirectory' => 'plugins/foo/',
			)
		);
		$rejected    = new WpPusherRejectedPackage(
			2,
			'bad/bad.php',
			'RocketsAreNostalgic/bad-plugin',
			1,
			'../<script>alert("x")</script>'
		);

		$this->interaction = $interaction;
		$output            = $this->render_rows(
			array(
				$presenter->row( $valid, null ),
				$presenter->rejected_row( $rejected ),
			)
		);

		self::assertStringContainsString( '<code>fixture/fixture.php</code>', $output );
		self::assertStringContainsString( '>Check</button>', $output );
		self::assertStringContainsString( '<code>bad/bad.php</code>', $output );
		self::assertStringContainsString( '<strong>Cannot adopt</strong>', $output );
		self::assertStringContainsString(
			'Can&#039;t migrate: subdirectory &quot;../&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;&quot; isn&#039;t a plain relative path.',
			$output
		);
		self::assertStringNotContainsString( '<script', $output );
		self::assertSame( array( 'wp-pusher:check-package' ), $interaction->rendered_operations );

		$managed_output = $this->render_rows( array( $presenter->rejected_row( $rejected, true ) ) );
		self::assertStringContainsString( '<strong>Already managed by Booster</strong>', $managed_output );
		self::assertStringContainsString( 'href="https://example.test/wp-admin/admin.php?page=ran-booster-plugins&amp;package=bad%2Fbad.php"', $managed_output );
		self::assertStringContainsString( '>Settings</a>', $managed_output );
		self::assertStringNotContainsString( 'Cannot adopt', $managed_output );
	}

	public function test_rejected_multibyte_subdirectory_truncates_on_utf8_boundary_and_retains_reason(): void {
		$presenter = new MigrationPresenter(
			new CandidateFactory(
				static fn (): array => array( 'fixture/fixture.php' => array( 'Name' => 'Fixture Plugin' ) )
			),
			new SourceCardInteractionSpy()
		);
		$cases     = array(
			'two_byte_straddle'   => array(
				'raw'      => str_repeat( 'é', 128 ),
				'expected' => str_repeat( 'é', 127 ),
			),
			'three_byte_straddle' => array(
				'raw'      => 'a' . str_repeat( 'あ', 86 ),
				'expected' => 'a' . str_repeat( 'あ', 84 ),
			),
			'four_byte_straddle'  => array(
				'raw'      => str_repeat( '🚀', 64 ),
				'expected' => str_repeat( '🚀', 63 ),
			),
			'invalid_utf8_bytes'  => array(
				'raw'      => "../\xFFbad",
				'expected' => '../bad',
			),
		);

		foreach ( $cases as $name => $case ) {
			$rejected = new WpPusherRejectedPackage(
				2,
				'bad/bad.php',
				'RocketsAreNostalgic/bad-plugin',
				1,
				$case['raw']
			);
			$display  = $rejected->display_subdirectory();

			self::assertSame( $case['expected'], $display, $name );
			self::assertLessThanOrEqual( 255, strlen( $display ), $name );
			self::assertSame( 1, preg_match( '//u', $display ), $name );

			$row    = $presenter->rejected_row( $rejected );
			$output = $this->render_rows( array( $row ) );

			self::assertStringContainsString( '<strong>Cannot adopt</strong>', $output, $name );
			self::assertStringContainsString(
				'Can&#039;t migrate: subdirectory &quot;' . $case['expected'] . '&quot; isn&#039;t a plain relative path.',
				$output,
				$name
			);
		}
	}

	public function test_verified_apply_remains_visible_even_with_panel_read_error(): void {
		$rows                = array();
		$error               = 'Could not access WP Pusher data: a database query failed (code: db_query_failed).';
		$info                = '';
		$has_error           = true;
		$has_info            = false;
		$legacy_data_present = false;
		$apply_visible       = true;
		$apply_class         = 'notice-success';
		$apply_message       = 'Imported.';
		$completion_visible  = false;
		$plugins_url         = 'https://example.test/wp-admin/plugins.php';
		$admin_interaction   = new SourceCardInteractionSpy();

		ob_start();
		require dirname( __DIR__ ) . '/views/source-card.php';
		$output = (string) ob_get_clean();

		self::assertStringContainsString(
			'class="notice notice-success inline ran-wp-ui-notice ran-wp-ui-box-sizing is-success" data-ran-booster-ui-notice data-ran-booster-ui-notice-intent="success" role="status"',
			$output
		);
		self::assertStringContainsString( 'Imported.', $output );
		self::assertStringContainsString(
			'class="notice notice-error inline ran-wp-ui-notice ran-wp-ui-box-sizing is-error" data-ran-booster-ui-notice data-ran-booster-ui-notice-intent="error" role="alert"',
			$output
		);
		self::assertStringContainsString( 'Could not access WP Pusher data: a database query failed (code: db_query_failed).', $output );
		self::assertStringNotContainsString( 'completion-panel--visible', $output );
	}

	private function render_public_package(
		?string $review_action = null,
		?SourceCardInteractionSpy $interaction = null,
		bool $imported = false,
		bool $migration_complete = false
	): string {
		$source    = WpPusherPackage::from_row(
			array(
				'id'           => '1',
				'package'      => 'fixture/fixture.php',
				'repository'   => 'RocketsAreNostalgic/booster-fixture-plugin',
				'branch'       => 'main',
				'type'         => '1',
				'status'       => '1',
				'ptd'          => '0',
				'host'         => 'gh',
				'private'      => '0',
				'subdirectory' => null,
			)
		);
		$candidate = new PortabilityCandidate(
			'plugin',
			$source->package,
			'Fixture',
			'github',
			$source->repository,
			'main'
		);
		$review    = null === $review_action
			? null
			: new PortabilityReviewResult(
				$candidate,
				$review_action,
				'ready',
				'blocked' === $review_action ? 'Repository access could not be verified.' : 'Ready to adopt.',
				'v1:' . str_repeat( 'a', 64 )
			);
		$row       = $this->row( $source, $candidate, $review, $interaction );
		if ( $imported ) {
			$row['migration_complete'] = $migration_complete;
			$row['status_heading']     = 'Adopted';
			$row['status_strong']      = true;
			$row['action']             = 'manage';
			$row['manage_url']         = 'https://example.test/wp-admin/admin.php?page=ran-booster-plugins&package=fixture%2Ffixture.php';
			$row['manage_label']       = 'Settings';
		}

		return $this->render_rows( array( $row ) );
	}

	private function render_empty_inventory(): string {
		return $this->render_rows( array(), array( 'gh_token' => true ) );
	}

	/**
	 * @param list<array<string, mixed>> $rows
	 * @param array<string, bool>        $option_presence
	 */
	private function render_rows( array $rows, array $option_presence = array(), string $info = '' ): string {
		$error               = '';
		$has_error           = false;
		$has_info            = '' !== $info;
		$legacy_data_present = ! $has_info && in_array( true, $option_presence, true );
		$apply               = null;
		$apply_visible       = false;
		$apply_class         = 'notice-error';
		$apply_message       = '';
		$completion_visible  = ! $has_info && array() === $rows;
		$plugins_url         = 'https://example.test/wp-admin/plugins.php';
		$admin_interaction   = $this->interaction ?? new SourceCardInteractionSpy();

		ob_start();
		require dirname( __DIR__ ) . '/views/source-card.php';

		return (string) ob_get_clean();
	}

	/**
	 * @return array<string, mixed>
	 */
	private function row(
		WpPusherPackage $source,
		?PortabilityCandidate $candidate,
		?PortabilityReviewResult $review,
		?SourceCardInteractionSpy $interaction = null
	): array {
		unset( $candidate );
		$interaction     ??= new SourceCardInteractionSpy();
		$this->interaction = $interaction;
		$presenter         = new MigrationPresenter(
			new CandidateFactory(
				static fn (): array => array( 'fixture/fixture.php' => array( 'Name' => 'Fixture Plugin' ) )
			),
			$interaction
		);

		return $presenter->row( $source, $review );
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
final class SourceCardInteractionSpy implements AdminInteractionFacade, TransporterRowAdminInteractionFacade {

	/** @var list<string> */
	public array $rendered_operations = array();

	public function render_form_attributes( AdminInteractionRequest $request ): void {
		$this->rendered_operations[] = $request->operation();
		echo ' data-test-operation="' . esc_attr( $request->operation() ) . '"';
	}

	public function is_enhanced_request( AdminInteractionRequest $request ): bool {
		unset( $request );

		return true;
	}

	public function respond( AdminInteractionOutcome $outcome ): never {
		unset( $outcome );
		throw new RuntimeException( 'Response terminated.' );
	}

	public function respond_with_transporter_row_fragment(
		AdminInteractionOutcome $outcome,
		callable $render_fragment
	): never {
		unset( $outcome, $render_fragment );
		throw new RuntimeException( 'Response terminated.' );
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
final class SourceCardLegacyPortabilityFacade extends PortabilityFacade {
	public function review( PortabilityCandidate $candidate, string $nonce ): PortabilityReviewResult {
		unset( $candidate, $nonce );
		throw new RuntimeException( 'Mode rendering does not review packages.' );
	}

	public function apply(
		PortabilityCandidate $candidate,
		string $expected_fingerprint,
		string $nonce
	): PortabilityApplyResult {
		unset( $candidate, $expected_fingerprint, $nonce );
		throw new RuntimeException( 'Mode rendering does not adopt packages.' );
	}

	public function is_package_managed( string $type, string $identifier ): ?bool {
		unset( $type, $identifier );

		return false;
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
final class SourceCardBrandedPortabilityFacade extends PortabilityFacade {
	public ?ExtensionMetadata $captured_extension = null;
	public int $mode_icon_calls                   = 0;

	public function __construct( private string $icon_html ) {
	}

	public function mode_icon_html( ?ExtensionMetadata $extension = null ): string {
		$this->captured_extension = $extension;
		++$this->mode_icon_calls;

		return $this->icon_html;
	}

	public function review( PortabilityCandidate $candidate, string $nonce ): PortabilityReviewResult {
		unset( $candidate, $nonce );
		throw new RuntimeException( 'Mode rendering does not review packages.' );
	}

	public function apply(
		PortabilityCandidate $candidate,
		string $expected_fingerprint,
		string $nonce
	): PortabilityApplyResult {
		unset( $candidate, $expected_fingerprint, $nonce );
		throw new RuntimeException( 'Mode rendering does not adopt packages.' );
	}

	public function is_package_managed( string $type, string $identifier ): ?bool {
		unset( $type, $identifier );

		return false;
	}
}
