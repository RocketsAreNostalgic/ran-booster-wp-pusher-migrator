<?php


declare(strict_types=1);

namespace RAN\BoosterWpPusherMigrator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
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
use RAN\BoosterWpPusherMigrator\MigrationService;
use RAN\BoosterWpPusherMigrator\MigrationPresenter;
use RAN\BoosterWpPusherMigrator\MigrationRequestController;
use RAN\BoosterWpPusherMigrator\WpPusherPackage;
use RAN\BoosterWpPusherMigrator\WpPusherSource;
use RuntimeException;

final class PluginAdminPostTest extends TestCase {
	private MigrationRequestController $controller;

	// phpcs:ignore RANOwnedMethods.NamingConventions.ValidMethodName.NotSnakeCase -- Exact PHPUnit lifecycle override.
	protected function setUp(): void {
		parent::setUp();
		$_GET  = array();
		$_POST = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage']      = true;
		$GLOBALS['ran_booster_wp_pusher_migrator_test_capabilities']    = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events']          = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_enqueued_styles'] = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_translations']    = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_plugins']         = array(
			'fixture/fixture.php' => array( 'Name' => 'Fixture Plugin' ),
		);
	}

	// phpcs:ignore RANOwnedMethods.NamingConventions.ValidMethodName.NotSnakeCase -- Exact PHPUnit lifecycle override.
	protected function tearDown(): void {
		$_GET  = array();
		$_POST = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_capabilities']    = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_enqueued_styles'] = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_translations']    = array();
		parent::tearDown();
	}

	public function test_operation_capability_and_purpose_nonce_precede_source_inventory(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );

		$GLOBALS['ran_booster_wp_pusher_migrator_test_events']     = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage'] = false;
		$_POST = array( 'ran_booster_wp_pusher_migrator_action' => 'wrong' );
		try {
			$this->controller->handle_admin_post();
			self::fail( 'Invalid operation did not stop.' );
		} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
			self::assertSame( 400, $failure->args['response'] );
		}
		self::assertSame( array(), $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );

		$_POST = $this->review_request( $source );
		try {
			$this->controller->handle_admin_post();
			self::fail( 'Unauthorized request did not stop.' );
		} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
			self::assertSame( 403, $failure->args['response'] );
		}
		self::assertSame( array( 'capability:manage_options' ), $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );

		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage'] = true;
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events']     = array();
		$_POST = $this->review_request( $source, 'wrong-nonce' );
		try {
			$this->controller->handle_admin_post();
			self::fail( 'Invalid nonce did not stop.' );
		} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
			self::assertSame( 403, $failure->args['response'] );
		}
		self::assertSame(
			array(
				'capability:manage_options',
				'nonce:ran-booster-wp-pusher-migrator-review-v1',
			),
			$GLOBALS['ran_booster_wp_pusher_migrator_test_events']
		);

		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'] = array();
		$_POST             = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );
		$_POST['_wpnonce'] = 'wrong-nonce';
		try {
			$this->controller->handle_admin_post();
			self::fail( 'Invalid Apply nonce did not stop.' );
		} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
			self::assertSame( 403, $failure->args['response'] );
		}
		self::assertSame(
			array(
				'capability:manage_options',
				'nonce:ran-booster-wp-pusher-migrator-apply-v1',
			),
			$GLOBALS['ran_booster_wp_pusher_migrator_test_events']
		);
		self::assertSame( 0, $portability->review_calls );
		self::assertSame( 0, $portability->apply_calls );
		self::assertSame( array( AdminPostDatabase::fixture_row() ), $database->rows );
	}

	public function test_native_malformed_submission_cannot_fall_through_to_get_inventory(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events']     = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage'] = false;
		$_POST = array( 'action' => 'ran_booster_wp_pusher_migrator_package' );

		try {
			$this->controller->render_panel();
			self::fail( 'Malformed native submission did not stop.' );
		} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
			self::assertSame( 400, $failure->args['response'] );
		}

		self::assertSame( array(), $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );
		self::assertSame( 0, $portability->review_calls );
		self::assertSame( 0, $portability->apply_calls );
		self::assertSame( array( AdminPostDatabase::fixture_row() ), $database->rows );
	}

	public function test_native_capability_and_purpose_nonce_precede_inventory(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );

		$GLOBALS['ran_booster_wp_pusher_migrator_test_events']     = array();
		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage'] = false;
		$_POST = $this->review_request( $source );
		ob_start();
		$this->controller->render_panel();
		self::assertSame( '', (string) ob_get_clean() );
		self::assertSame( array( 'capability:manage_options' ), $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );

		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage'] = true;
		foreach ( array( 'review', 'apply' ) as $operation ) {
			$GLOBALS['ran_booster_wp_pusher_migrator_test_events'] = array();
			$_POST             = 'review' === $operation
				? $this->review_request( $source, 'wrong-nonce' )
				: $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );
			$_POST['_wpnonce'] = 'wrong-nonce';
			try {
				$this->controller->render_panel();
				self::fail( 'Invalid native nonce did not stop.' );
			} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
				self::assertSame( 403, $failure->args['response'] );
			}
			self::assertSame(
				array(
					'capability:manage_options',
					'nonce:ran-booster-wp-pusher-migrator-' . $operation . '-v1',
				),
				$GLOBALS['ran_booster_wp_pusher_migrator_test_events']
			);
		}
		self::assertSame( 0, $portability->review_calls );
		self::assertSame( 0, $portability->apply_calls );
		self::assertSame( array( AdminPostDatabase::fixture_row() ), $database->rows );
	}

	public function test_authorized_native_get_may_read_and_render_inventory(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'] = array();
		$_POST = array();

		ob_start();
		$this->controller->render_panel();
		$output = (string) ob_get_clean();

		self::assertSame( 'capability:manage_options', $GLOBALS['ran_booster_wp_pusher_migrator_test_events'][0] ?? null );
		self::assertContains( 'database', $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );
		self::assertStringContainsString( 'fixture/fixture.php', $output );
		self::assertSame( 0, $portability->review_calls );
	}

	public function test_native_review_uses_the_shared_semantic_outcome_after_authorization(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'] = array();
		$_POST = $this->review_request( $source );

		ob_start();
		$this->controller->render_panel();
		$output = (string) ob_get_clean();

		self::assertSame(
			array(
				'capability:manage_options',
				'nonce:ran-booster-wp-pusher-migrator-review-v1',
				'database',
			),
			array_slice( $GLOBALS['ran_booster_wp_pusher_migrator_test_events'], 0, 3 )
		);
		self::assertSame( 1, $portability->review_calls );
		self::assertStringContainsString( '<strong>Ready to adopt</strong>', $output );
		self::assertStringContainsString( '>Adopt</button>', $output );
	}

	public function test_native_and_admin_post_share_stale_source_validation_outcome(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source                      = $this->source_package( $database );
		$_POST                       = $this->review_request( $source );
		$_POST['source_fingerprint'] = 'v1:' . str_repeat( 'b', 64 );

		ob_start();
		$this->controller->render_panel();
		$native = (string) ob_get_clean();
		$this->run_handler();

		self::assertStringContainsString( 'The WP Pusher package changed. Review it again.', $native );
		self::assertSame( 'validation_failure', $interaction->outcome?->kind() );
		self::assertSame( 'The WP Pusher package changed. Review it again.', $interaction->outcome->message() );
		self::assertSame( 0, $portability->review_calls );
	}

	public function test_native_apply_preserves_source_row_and_shows_already_managed_state(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );

		ob_start();
		$this->controller->render_panel();
		$output = (string) ob_get_clean();

		self::assertCount( 1, $database->rows );
		self::assertStringContainsString( 'Imported.', $output );
		self::assertStringContainsString( '<strong>Already managed by Booster</strong>', $output );
		self::assertStringContainsString( 'WP Pusher record left untouched.', $output );
		self::assertStringContainsString( 'fixture/fixture.php', $output );
	}

	public function test_native_unverified_apply_retains_typed_failure_and_source_row(): void {
		$database                     = new AdminPostDatabase();
		$portability                  = new AdminPostPortabilityFacade();
		$portability->apply_status    = 'blocked';
		$portability->target_verified = false;
		$interaction                  = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );

		ob_start();
		$this->controller->render_panel();
		$output = (string) ob_get_clean();

		self::assertCount( 1, $database->rows );
		self::assertStringContainsString( 'Target changed.', $output );
		self::assertStringContainsString( 'fixture/fixture.php', $output );
	}

	public function test_review_replaces_only_exact_row_with_checked_import_action(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->review_request( $source );

		$this->run_handler();

		$identity_hash = substr( hash( 'sha256', $source->type . ':' . $source->package ), 0, 40 );
		$target_id     = 'ran-booster-transporter-migration-source-'
			. substr( hash( 'sha256', 'wp-pusher:package-' . $identity_hash ), 0, 32 );
		self::assertSame( 'success', $interaction->outcome?->kind() );
		self::assertSame( 'wp-pusher:check-package', $interaction->outcome->request()->operation() );
		self::assertSame( $target_id, $interaction->outcome->request()->target_element_id() );
		self::assertStringStartsWith( '<tr id="' . $target_id . '">', trim( $interaction->fragment ) );
		self::assertStringContainsString( '<strong>Ready to adopt</strong>', $interaction->fragment );
		self::assertStringContainsString( '>Adopt</button>', $interaction->fragment );
		self::assertStringNotContainsString( '>Check</button>', $interaction->fragment );
		self::assertStringNotContainsString( '<table', $interaction->fragment );
		self::assertSame( $source->fingerprint(), $portability->reviewed_source_fingerprint );
	}

	public function test_private_bitbucket_provider_and_replacement_credential_reach_review_and_apply(): void {
		$database                        = new AdminPostDatabase();
		$database->rows[0]['host']       = 'bb';
		$database->rows[0]['private']    = '1';
		$database->rows[0]['repository'] = 'fixture-workspace/private-plugin';
		$portability                     = new AdminPostPortabilityFacade();
		$interaction                     = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source                 = $this->source_package( $database );
		$_POST                  = $this->review_request( $source );
		$_POST['credential_id'] = 'bitbucket_profile';

		$this->run_handler();

		self::assertSame( 'bb', $portability->candidate?->provider_code );
		self::assertSame( 'fixture-workspace/private-plugin', $portability->candidate->repository );
		self::assertSame( 'bitbucket_profile', $portability->candidate->credential_id );
		self::assertStringContainsString( 'name="credential_id" value="bitbucket_profile"', $interaction->fragment );

		$_POST = $this->apply_request(
			$source,
			'v1:' . str_repeat( 'a', 64 ),
			'bitbucket_profile'
		);

		$this->run_handler();

		self::assertSame( 'bb', $portability->candidate->provider_code );
		self::assertSame( 'bitbucket_profile', $portability->candidate->credential_id );
	}

	public function test_stale_source_fingerprint_fails_locally_without_applying(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source                      = $this->source_package( $database );
		$_POST                       = $this->review_request( $source );
		$_POST['source_fingerprint'] = 'v1:' . str_repeat( 'b', 64 );

		$this->run_handler();

		self::assertSame( 'validation_failure', $interaction->outcome?->kind() );
		self::assertSame( 'The WP Pusher package changed. Review it again.', $interaction->outcome->message() );
		self::assertSame( 0, $portability->review_calls );
		self::assertCount( 1, $database->rows );
	}

	public function test_verified_apply_preserves_exact_source_and_returns_imported_manage_row(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source             = $this->source_package( $database );
		$review_fingerprint = 'v1:' . str_repeat( 'c', 64 );
		$_POST              = $this->apply_request( $source, $review_fingerprint );

		$this->run_handler();

		self::assertSame( 'success', $interaction->outcome?->kind() );
		self::assertSame( 'wp-pusher:import-package', $interaction->outcome->request()->operation() );
		self::assertSame( $review_fingerprint, $portability->expected_review_fingerprint );
		self::assertCount( 1, $database->rows );
		self::assertStringContainsString( 'data-ran-booster-wp-pusher-migration-complete="true"', $interaction->fragment );
		self::assertStringContainsString( '<strong>Adopted</strong>', $interaction->fragment );
		self::assertStringContainsString( 'WP Pusher record left untouched.', $interaction->fragment );
		self::assertStringContainsString( '>Settings</a>', $interaction->fragment );
		self::assertStringContainsString(
			'href="https://example.test/wp-admin/admin.php?page=ran-booster-plugins&amp;package=fixture%2Ffixture.php"',
			$interaction->fragment
		);
		self::assertStringNotContainsString( 'deployment remains off', strtolower( $interaction->fragment ) );
	}

	public function test_apply_does_not_mark_completion_while_another_unmanaged_source_remains(): void {
		$database             = new AdminPostDatabase();
		$remaining            = AdminPostDatabase::fixture_row();
		$remaining['id']      = '2';
		$remaining['package'] = 'other/other.php';
		$database->rows[]     = $remaining;
		$portability          = new AdminPostPortabilityFacade();
		$interaction          = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'f', 64 ) );

		$this->run_handler();

		self::assertCount( 2, $database->rows );
		self::assertStringContainsString( '>Settings</a>', $interaction->fragment );
		self::assertStringNotContainsString( 'data-ran-booster-wp-pusher-migration-complete', $interaction->fragment );
	}

	public function test_completion_readback_failure_does_not_claim_completion(): void {
		$database                             = new AdminPostDatabase();
		$database->fail_on_package_read       = 4;
		$database->package_read_error_message = 'Inventory readback failed.';
		$portability                          = new AdminPostPortabilityFacade();
		$interaction                          = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( '9', 64 ) );

		$this->run_handler();

		self::assertSame( 1, $portability->apply_calls );
		self::assertSame( 'success', $interaction->outcome?->kind() );
		self::assertStringNotContainsString( 'data-ran-booster-wp-pusher-migration-complete', $interaction->fragment );
	}

	public function test_already_managed_apply_returns_already_managed_status(): void {
		$database                  = new AdminPostDatabase();
		$portability               = new AdminPostPortabilityFacade();
		$portability->apply_status = 'unchanged';
		$interaction               = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'e', 64 ) );

		$this->run_handler();

		self::assertStringContainsString( '<strong>Already managed by Booster</strong>', $interaction->fragment );
		self::assertStringContainsString( '>Settings</a>', $interaction->fragment );
	}

	public function test_adopt_requires_install_and_update_capabilities_for_plugins_and_themes(): void {
		$cases = array(
			'plugin missing install_plugins' => array(
				'type'          => '1',
				'package'       => 'fixture/fixture.php',
				'missing_cap'   => 'install_plugins',
				'expected_text' => 'install_plugins and update_plugins',
			),
			'plugin missing update_plugins'  => array(
				'type'          => '1',
				'package'       => 'fixture/fixture.php',
				'missing_cap'   => 'update_plugins',
				'expected_text' => 'install_plugins and update_plugins',
			),
			'theme missing install_themes'   => array(
				'type'          => '2',
				'package'       => 'booster-fixture-theme',
				'missing_cap'   => 'install_themes',
				'expected_text' => 'install_themes and update_themes',
			),
			'theme missing update_themes'    => array(
				'type'          => '2',
				'package'       => 'booster-fixture-theme',
				'missing_cap'   => 'update_themes',
				'expected_text' => 'install_themes and update_themes',
			),
		);

		foreach ( $cases as $label => $case ) {
			$capabilities                         = array(
				'manage_options'  => true,
				'install_plugins' => true,
				'update_plugins'  => true,
				'install_themes'  => true,
				'update_themes'   => true,
			);
			$capabilities[ $case['missing_cap'] ] = false;
			$GLOBALS['ran_booster_wp_pusher_migrator_test_capabilities'] = $capabilities;
			$database       = new AdminPostDatabase();
			$row            = AdminPostDatabase::fixture_row();
			$row['type']    = $case['type'];
			$row['package'] = $case['package'];
			$database->rows = array( $row );
			$portability    = new AdminPostPortabilityFacade();
			$interaction    = new AdminPostInteractionSpy();
			$this->connect_custom(
				$database,
				$portability,
				$interaction,
				null,
				array(),
				array(),
				false,
				null,
				static fn ( string $stylesheet ): object => new FakeTheme( $stylesheet, true )
			);
			$source = $this->source_package( $database );

			// Review omits the Adopt button and displays the missing capability message in both row and outcome.
			$_POST = $this->review_request( $source );
			$this->run_handler();
			self::assertSame( 'success', $interaction->outcome?->kind(), $label );
			self::assertStringContainsString( $case['expected_text'], (string) $interaction->outcome->message(), $label );
			self::assertStringNotContainsString( 'Ready to import.', (string) $interaction->outcome->message(), $label );
			self::assertStringContainsString( $case['expected_text'], $interaction->fragment, $label );
			self::assertStringNotContainsString( '>Adopt</button>', $interaction->fragment, $label );

			// Non-JS panel review also omits Adopt and displays the missing capability message.
			$_POST        = $this->review_request( $source );
			$panel_output = $this->capture_panel();
			self::assertStringContainsString( $case['expected_text'], $panel_output, $label );
			self::assertStringNotContainsString( '>Adopt</button>', $panel_output, $label );

			// Direct apply POST fails closed without invoking PortabilityFacade::apply().
			$_POST = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );
			$this->run_handler();
			self::assertSame( 'validation_failure', $interaction->outcome->kind(), $label );
			self::assertStringContainsString( $case['expected_text'], (string) $interaction->outcome->message(), $label );
			self::assertSame( 0, $portability->apply_calls, $label );
		}
	}

	public function test_managed_row_keeps_settings_link_without_install_or_update_capabilities(): void {
		$GLOBALS['ran_booster_wp_pusher_migrator_test_capabilities'] = array(
			'manage_options'  => true,
			'install_plugins' => false,
			'update_plugins'  => false,
			'install_themes'  => false,
			'update_themes'   => false,
		);
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$portability->managed_packages['plugin:fixture/fixture.php'] = true;
		$this->connect( $database, $portability, $interaction );

		$output = $this->capture_panel();

		self::assertStringContainsString( '<strong>Already managed by Booster</strong>', $output );
		self::assertStringContainsString( '>Settings</a>', $output );
		self::assertStringNotContainsString( 'Cannot adopt', $output );
		self::assertStringNotContainsString( '>Adopt</button>', $output );

		// Enhanced review also preserves Already managed by Booster when is_package_managed() is true.
		$_POST = $this->review_request( $this->source_package( $database ) );
		$this->run_handler();
		self::assertStringContainsString( '<strong>Already managed by Booster</strong>', $interaction->fragment );
		self::assertStringContainsString( '>Settings</a>', $interaction->fragment );
		self::assertStringNotContainsString( '>Adopt</button>', $interaction->fragment );
	}

	public function test_missing_source_returns_conflict_without_replacing_the_row(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source             = $this->source_package( $database );
		$_POST              = $this->review_request( $source );
		$_POST['source_id'] = '999';

		try {
			$this->controller->handle_admin_post();
			self::fail( 'Missing source did not stop.' );
		} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
			self::assertSame( 409, $failure->args['response'] );
		}

		self::assertNull( $interaction->outcome );
		self::assertSame( '', $interaction->fragment );
		self::assertSame( 0, $portability->review_calls );
	}

	public function test_unexpected_source_failure_returns_generic_local_failure(): void {
		$database                    = new AdminPostDatabase();
		$portability                 = new AdminPostPortabilityFacade();
		$portability->review_failure = new RuntimeException( 'SECRET-CANARY /private/source.php' );
		$interaction                 = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->review_request( $source );

		$this->run_handler();

		self::assertSame( 'unexpected_failure', $interaction->outcome?->kind() );
		self::assertSame( 'We could not complete that request. Please try again.', $interaction->outcome->message() );
		self::assertStringNotContainsString( 'SECRET-CANARY', (string) $interaction->outcome->message() );
	}

	/** @return iterable<string, array{mixed, array<string, mixed>, bool}> */
	public static function enqueue_assets_cases(): iterable {
		yield 'standalone transporter page without tab' => array(
			'ran-booster_page_ran-booster-transporter',
			array(),
			true,
		);
		yield 'standalone transporter page with unrelated tab' => array(
			'ran-booster_page_ran-booster-transporter',
			array( 'tab' => 'settings' ),
			true,
		);
		yield 'toplevel page without tab defaults to overview' => array(
			'toplevel_page_ran-booster',
			array(),
			true,
		);
		yield 'toplevel page overview tab' => array(
			'toplevel_page_ran-booster',
			array( 'tab' => 'overview' ),
			true,
		);
		yield 'toplevel page portability tab' => array(
			'toplevel_page_ran-booster',
			array( 'tab' => 'portability' ),
			true,
		);
		yield 'toplevel page settings tab does not enqueue' => array(
			'toplevel_page_ran-booster',
			array( 'tab' => 'settings' ),
			false,
		);
		yield 'unrelated admin hook does not enqueue' => array(
			'plugins.php',
			array( 'tab' => 'overview' ),
			false,
		);
		yield 'unrelated booster submenu does not enqueue' => array(
			'ran-booster_page_ran-booster-plugins',
			array(),
			false,
		);
		yield 'null hook does not enqueue' => array(
			null,
			array(),
			false,
		);
		yield 'integer hook does not enqueue' => array(
			123,
			array(),
			false,
		);
	}

	/** @param array<string, mixed> $query */
	#[DataProvider( 'enqueue_assets_cases' )]
	public function test_enqueue_assets_loads_only_on_supported_admin_screens( mixed $hook, array $query, bool $expected_enqueued ): void {
		$this->connect( new AdminPostDatabase(), new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$_GET = $query;

		$this->controller->enqueue_assets( $hook );

		$styles = $GLOBALS['ran_booster_wp_pusher_migrator_test_enqueued_styles'];
		if ( ! $expected_enqueued ) {
			self::assertSame( array(), $styles );
			return;
		}

		$asset_path = dirname( __DIR__ ) . '/assets/wp-pusher-migrator.css';
		self::assertCount( 1, $styles );
		self::assertSame( 'ran-booster-wp-pusher-migrator', $styles[0]['handle'] );
		self::assertSame(
			'https://example.test/wp-content/plugins/ran-booster-wp-pusher-migrator/assets/wp-pusher-migrator.css',
			$styles[0]['src']
		);
		self::assertSame( array( 'ran-booster-onboarding' ), $styles[0]['deps'] );
		self::assertSame( (string) filemtime( $asset_path ), $styles[0]['ver'] );
		self::assertSame( 'all', $styles[0]['media'] );
	}

	public function test_empty_inventory_skips_option_read_but_retained_row_reads_options(): void {
		$database       = new AdminPostDatabase();
		$database->rows = array();
		$this->connect( $database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$output = $this->capture_panel();
		self::assertStringContainsString( 'No WP Pusher packages were detected.', $output );
		self::assertNotContains( 'option_read', $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );

		$database->rows = array( AdminPostDatabase::fixture_row() );
		$this->capture_panel();
		self::assertContains( 'option_read', $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );
	}

	public function test_overview_prompt_requires_an_unmanaged_retained_row_in_supported_inactive_table(): void {
		$database       = new AdminPostDatabase();
		$database->rows = array();
		$portability    = new AdminPostPortabilityFacade();
		$this->connect( $database, $portability, new AdminPostInteractionSpy() );
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );

		// Valid unmanaged row shows the prompt.
		$database->rows = array( AdminPostDatabase::fixture_row() );
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertStringContainsString( 'WP Pusher', (string) ob_get_clean() );

		// Indeterminate null from is_package_managed() keeps the Overview prompt visible and does not claim completion.
		$portability->managed_packages['plugin:fixture/fixture.php'] = null;
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertStringContainsString( 'WP Pusher', (string) ob_get_clean() );
		self::assertStringNotContainsString( 'completion-panel--visible', $this->capture_panel() );

		// Once Booster manages every retained package, the Overview prompt is suppressed even though WP Pusher rows remain.
		$portability->managed_packages['plugin:fixture/fixture.php'] = true;
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );

		// An unmanaged rejected subdirectory row keeps the prompt visible and completion hidden.
		$rejected_row                 = AdminPostDatabase::fixture_row();
		$rejected_row['id']           = '2';
		$rejected_row['package']      = 'bad/bad.php';
		$rejected_row['repository']   = 'RocketsAreNostalgic/bad-plugin';
		$rejected_row['subdirectory'] = '../invalid';
		$database->rows               = array( AdminPostDatabase::fixture_row(), $rejected_row );

		$portability->managed_packages['plugin:fixture/fixture.php'] = true;
		$portability->managed_packages['plugin:bad/bad.php']         = false;
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertStringContainsString( 'WP Pusher', (string) ob_get_clean() );
		$panel_with_unmanaged_rejected = $this->capture_panel();
		self::assertStringContainsString( '<strong>Cannot adopt</strong>', $panel_with_unmanaged_rejected );
		self::assertStringNotContainsString( 'completion-panel--visible', $panel_with_unmanaged_rejected );

		// Once the rejected package is manually moved into Booster, the prompt clears and completion shows.
		$portability->managed_packages['plugin:bad/bad.php'] = true;
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );
		$panel_with_managed_rejected = $this->capture_panel();
		self::assertStringContainsString( 'completion-panel--visible', $panel_with_managed_rejected );
		self::assertStringContainsString( 'package=bad%2Fbad.php', $panel_with_managed_rejected );
		self::assertStringNotContainsString( '<strong>Cannot adopt</strong>', $panel_with_managed_rejected );
	}

	public function test_overview_prompt_suppresses_errors_and_respects_authority(): void {
		$database                             = new AdminPostDatabase();
		$database->fail_on_package_read       = 1;
		$database->package_read_error_message = 'Database query failed.';
		$this->connect( $database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );

		$database                     = new AdminPostDatabase();
		$database->unsupported_schema = true;
		$this->connect( $database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );

		$this->connect_custom( new AdminPostDatabase(), new AdminPostPortabilityFacade(), new AdminPostInteractionSpy(), null, array( WpPusherSource::PLUGIN ) );
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );

		$this->connect( new AdminPostDatabase(), new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_can_manage'] = false;
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events']     = array();
		ob_start();
		$this->controller->render_overview_prompt();
		self::assertSame( '', (string) ob_get_clean() );
		self::assertNotContains( 'database', $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );
	}

	public function test_render_panel_shows_informational_notice_when_wp_pusher_is_absent(): void {
		$database = new AdminPostDatabase();
		$this->connect_custom( $database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy(), array() );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'] = array();

		ob_start();
		$this->controller->render_panel();
		$output = (string) ob_get_clean();

		self::assertStringContainsString( 'notice-info', $output );
		self::assertStringContainsString( 'No WP Pusher packages were detected. WP Pusher is not installed on this site.', $output );
		self::assertStringNotContainsString( 'notice-error', $output );
		self::assertStringNotContainsString( 'completion-panel--visible', $output );
		self::assertNotContains( 'database', $GLOBALS['ran_booster_wp_pusher_migrator_test_events'] );
	}

	public function test_render_panel_shows_informational_notice_when_inactive_with_no_packages(): void {
		foreach ( array( false, true ) as $table_exists ) {
			$database               = new AdminPostDatabase();
			$database->table_exists = $table_exists;
			$database->rows         = array();
			$this->connect( $database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );

			ob_start();
			$this->controller->render_panel();
			$output = (string) ob_get_clean();

			self::assertStringContainsString( 'notice-info', $output );
			self::assertStringContainsString( 'No WP Pusher packages were detected.', $output );
			self::assertStringNotContainsString( 'notice-error', $output );
			self::assertStringNotContainsString( 'completion-panel--visible', $output );
		}
	}

	public function test_render_panel_maps_each_distinct_read_failure_to_its_own_fixed_message(): void {
		// Active plugin.
		$this->connect_custom(
			new AdminPostDatabase(),
			new AdminPostPortabilityFacade(),
			new AdminPostInteractionSpy(),
			array( WpPusherSource::PLUGIN => array( 'Version' => '3.0.18' ) ),
			array( WpPusherSource::PLUGIN )
		);
		$active_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $active_output );
		self::assertStringContainsString( 'WP Pusher is still active. Deactivate WP Pusher before migrating retained packages.', $active_output );
		self::assertStringNotContainsString( '(code:', $active_output );

		// Multisite.
		$this->connect_custom(
			new AdminPostDatabase(),
			new AdminPostPortabilityFacade(),
			new AdminPostInteractionSpy(),
			array( WpPusherSource::PLUGIN => array( 'Version' => '3.0.18' ) ),
			array(),
			array(),
			true
		);
		$multisite_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $multisite_output );
		self::assertStringContainsString( 'WP Pusher migration supports single-site WordPress only.', $multisite_output );
		self::assertStringNotContainsString( '(code:', $multisite_output );

		// Invalid plugin version metadata.
		$this->connect_custom(
			new AdminPostDatabase(),
			new AdminPostPortabilityFacade(),
			new AdminPostInteractionSpy(),
			array( WpPusherSource::PLUGIN => array( 'Version' => '' ) )
		);
		$metadata_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $metadata_output );
		self::assertStringContainsString( 'WP Pusher is installed, but its version metadata is missing or invalid.', $metadata_output );
		self::assertStringNotContainsString( '(code:', $metadata_output );

		// Unsupported schema.
		$schema_database                     = new AdminPostDatabase();
		$schema_database->unsupported_schema = true;
		$this->connect( $schema_database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$schema_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $schema_output );
		self::assertStringContainsString( 'The retained WP Pusher package table schema is not supported.', $schema_output );
		self::assertStringNotContainsString( '(code:', $schema_output );

		// Duplicate retained rows.
		$dup_database       = new AdminPostDatabase();
		$dup_database->rows = array(
			AdminPostDatabase::fixture_row(),
			array_merge( AdminPostDatabase::fixture_row(), array( 'id' => '2' ) ),
		);
		$this->connect( $dup_database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$dup_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $dup_output );
		self::assertStringContainsString( 'The retained WP Pusher package table contains duplicate package records.', $dup_output );
		self::assertStringNotContainsString( '(code:', $dup_output );

		// Database reader unavailable (closed reason + code).
		$no_reader = new class() {
			public string $prefix = 'wp_';
		};
		$this->connect_custom( $no_reader, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$db_reader_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $db_reader_output );
		self::assertStringContainsString( '(code: db_table_reader_unavailable)', $db_reader_output );

		// Option reader unavailable (closed reason + code).
		$no_options = new class() extends AdminPostDatabase {
			public function __construct() {
				parent::__construct();
				unset( $this->options );
			}
		};
		$this->connect_custom( $no_options, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$option_reader_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $option_reader_output );
		self::assertStringContainsString( '(code: db_option_reader_unavailable)', $option_reader_output );

		// Database query failure: closed reason + code, never SQL text.
		$sql_error_database             = new AdminPostDatabase();
		$sql_error_database->last_error = "SQLSTATE[42S02]: Table 'secret_db.wp_wppusher_packages' doesn't exist in SELECT `id` FROM `wp_wppusher_packages`";
		$this->connect( $sql_error_database, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
		$sql_output = $this->capture_panel();
		self::assertStringContainsString( 'notice-error', $sql_output );
		self::assertStringContainsString( '(code: db_query_failed)', $sql_output );
		self::assertStringNotContainsString( 'SQLSTATE', $sql_output );
		self::assertStringNotContainsString( 'SELECT', $sql_output );
		self::assertStringNotContainsString( 'secret_db', $sql_output );
	}

	public function test_native_apply_of_last_package_shows_completion_panel_instead_of_empty_info(): void {
		$database    = new AdminPostDatabase();
		$portability = new AdminPostPortabilityFacade();
		$interaction = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );

		$output = $this->capture_panel();

		self::assertCount( 1, $database->rows );
		self::assertStringContainsString( 'completion-panel--visible', $output );
		self::assertStringContainsString( 'Migration complete!', $output );
		self::assertStringNotContainsString( 'notice-info', $output );
	}

	public function test_panel_lists_valid_and_rejected_subdirectory_rows_and_keeps_completion_off_while_rejected_remains(): void {
		$database                     = new AdminPostDatabase();
		$valid_row                    = AdminPostDatabase::fixture_row();
		$valid_row['subdirectory']    = 'plugins/foo/';
		$rejected_row                 = AdminPostDatabase::fixture_row();
		$rejected_row['id']           = '2';
		$rejected_row['package']      = 'bad/bad.php';
		$rejected_row['subdirectory'] = '../<script>alert(1)</script>';
		$database->rows               = array( $valid_row, $rejected_row );
		$portability                  = new AdminPostPortabilityFacade();
		$interaction                  = new AdminPostInteractionSpy();
		$this->connect( $database, $portability, $interaction );

		$panel = $this->capture_panel();
		self::assertStringContainsString( '<code>fixture/fixture.php</code>', $panel );
		self::assertStringContainsString( '>Check</button>', $panel );
		self::assertStringContainsString( '<code>bad/bad.php</code>', $panel );
		self::assertStringContainsString(
			'Can&#039;t migrate: subdirectory &quot;../&lt;script&gt;alert(1)&lt;/script&gt;&quot; isn&#039;t a plain relative path.',
			$panel
		);
		self::assertStringNotContainsString( '<script', $panel );
		self::assertStringNotContainsString( 'notice-error', $panel );

		// Adopting the valid trailing-slash row preserves both WP Pusher rows and keeps completion off.
		$source = $this->source_package( $database );
		$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );
		$this->run_handler();

		self::assertSame( 'plugins/foo', $portability->candidate?->subdirectory );
		self::assertCount( 2, $database->rows );
		self::assertStringContainsString( '>Settings</a>', $interaction->fragment );
		self::assertStringNotContainsString( 'data-ran-booster-wp-pusher-migration-complete', $interaction->fragment );
	}

	public function test_fragment_review_and_apply_bound_long_translated_second_read_db_error_and_retain_code(): void {
		$long_db_translation = str_repeat( 'データベース照会エラー・', 14 ) . ' (code: db_query_failed)';
		$compact_translation = 'WP Pusher データにアクセスできませんでした';
		self::assertGreaterThan( 450, strlen( $long_db_translation ) );
		self::assertLessThanOrEqual( 255, strlen( $compact_translation . ' (code: db_query_failed).' ) );

		$borderline_compact = str_repeat( 'x', 240 );
		self::assertLessThanOrEqual( 255, strlen( $borderline_compact ) );
		self::assertGreaterThan( 255, strlen( $borderline_compact . ' (code: db_query_failed).' ) );

		$oversized_compact = str_repeat( 'データベース接続失敗・Éé ', 16 );
		self::assertGreaterThan( 255, strlen( $oversized_compact ) );

		$scenarios = array(
			'compact_multibyte'        => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => $long_db_translation,
					'Could not access WP Pusher data' => $compact_translation,
				),
				'expected'     => $compact_translation . ' (code: db_query_failed).',
			),
			'short_full_omitting_code' => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => 'WP Pusher エラー。',
					'Could not access WP Pusher data' => $compact_translation,
				),
				'expected'     => 'WP Pusher エラー。 (code: db_query_failed).',
			),
			'compact_prose_fits_alone_but_overflows_with_suffix' => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => $long_db_translation,
					'Could not access WP Pusher data' => $borderline_compact,
				),
				'expected'     => 'Could not access WP Pusher data (code: db_query_failed).',
			),
			'ascii_fallback'           => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => $long_db_translation,
					'Could not access WP Pusher data' => $oversized_compact,
				),
				'expected'     => 'Could not access WP Pusher data (code: db_query_failed).',
			),
		);

		foreach ( array( 'review', 'apply' ) as $operation ) {
			foreach ( $scenarios as $name => $scenario ) {
				$GLOBALS['ran_booster_wp_pusher_migrator_test_translations'] = $scenario['translations'];

				$database    = new AdminPostDatabase();
				$portability = new AdminPostPortabilityFacade();
				$interaction = new AdminPostInteractionSpy();
				$this->connect( $database, $portability, $interaction );
				$source                               = $this->source_package( $database );
				$database->fail_on_package_read       = 2;
				$database->package_read_error_message = 'SQLSTATE[42000]: SELECT secret_table';

				$_POST = 'review' === $operation
					? $this->review_request( $source )
					: $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );

				$this->run_handler();

				self::assertSame( 'validation_failure', $interaction->outcome?->kind(), $operation . ':' . $name );
				$message = (string) $interaction->outcome->message();
				self::assertSame( $scenario['expected'], $message, $operation . ':' . $name );
				self::assertLessThanOrEqual( 255, strlen( $message ), $operation . ':' . $name );
				self::assertSame( 1, preg_match( '//u', $message ), $operation . ':' . $name );
				self::assertStringContainsString( '(code: db_query_failed)', $message, $operation . ':' . $name );
				self::assertStringNotContainsString( 'SQLSTATE', $message, $operation . ':' . $name );
				self::assertStringNotContainsString( 'secret_table', $message, $operation . ':' . $name );
				self::assertSame( 0, $portability->review_calls, $operation . ':' . $name );
				self::assertSame( 0, $portability->apply_calls, $operation . ':' . $name );
			}
		}
	}

	public function test_apply_does_not_report_completion_when_installation_disappears_before_post_apply_readback(): void {
		foreach ( array( 'native', 'fragment' ) as $transport ) {
			$second_row            = AdminPostDatabase::fixture_row();
			$second_row['id']      = '2';
			$second_row['package'] = 'other/other.php';
			$database              = new AdminPostDatabase();
			$database->rows        = array( AdminPostDatabase::fixture_row(), $second_row );
			$portability           = new AdminPostPortabilityFacade();
			$interaction           = new AdminPostInteractionSpy();
			$plugins_provider      = static function () use ( $portability ): array {
				return $portability->apply_calls > 0
					? array()
					: array( WpPusherSource::PLUGIN => array( 'Version' => '3.0.18' ) );
			};
			$this->connect_custom( $database, $portability, $interaction, null, array(), array(), false, $plugins_provider );
			$source = $this->source_package( $database );
			$_POST  = $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );

			if ( 'native' === $transport ) {
				$output = $this->capture_panel();
				self::assertCount( 2, $database->rows );
				self::assertSame( 'fixture/fixture.php', $database->rows[0]['package'] );
				self::assertStringContainsString( 'Imported.', $output );
				self::assertStringContainsString( 'No WP Pusher packages were detected. WP Pusher is not installed on this site.', $output );
				self::assertStringNotContainsString( 'completion-panel--visible', $output );
				self::assertStringNotContainsString( 'Migration complete!', $output );
				continue;
			}

			$this->run_handler();
			self::assertCount( 2, $database->rows );
			self::assertSame( 'fixture/fixture.php', $database->rows[0]['package'] );
			self::assertSame( 'success', $interaction->outcome?->kind() );
			self::assertStringContainsString( '>Settings</a>', $interaction->fragment );
			self::assertStringNotContainsString( 'data-ran-booster-wp-pusher-migration-complete', $interaction->fragment );
			self::assertStringNotContainsString( 'Migration complete!', $interaction->fragment );
		}
	}

	public function test_all_response_paths_retain_closed_db_code_with_short_or_empty_translations(): void {
		$variants = array(
			'short_omitting_code' => 'WP Pusher エラー。',
			'empty_translation'   => '',
		);

		foreach ( $variants as $variant => $translated ) {
			$GLOBALS['ran_booster_wp_pusher_migrator_test_translations'] = array(
				'Could not access WP Pusher data: a database query failed' => $translated,
			);

			// Native inventory read failure.
			$inventory_db             = new AdminPostDatabase();
			$inventory_db->last_error = "SQLSTATE[42S02]: SELECT * FROM `wp_wppusher_packages` WHERE secret_col = 'leak'";
			$this->connect( $inventory_db, new AdminPostPortabilityFacade(), new AdminPostInteractionSpy() );
			$_POST            = array();
			$inventory_output = $this->capture_panel();
			self::assertStringContainsString( '(code: db_query_failed)', $inventory_output, 'native_inventory:' . $variant );
			self::assertStringNotContainsString( 'SQLSTATE', $inventory_output, 'native_inventory:' . $variant );
			self::assertStringNotContainsString( 'secret_col', $inventory_output, 'native_inventory:' . $variant );

			// Native review and apply second-read database failures.
			foreach ( array( 'review', 'apply' ) as $operation ) {
				$read_db    = new AdminPostDatabase();
				$read_proxy = new AdminPostPortabilityFacade();
				$this->connect( $read_db, $read_proxy, new AdminPostInteractionSpy() );
				$source                              = $this->source_package( $read_db );
				$read_db->fail_on_package_read       = 2;
				$read_db->package_read_error_message = 'SQLSTATE[42000]: SELECT secret_table';
				$_POST                               = 'review' === $operation
					? $this->review_request( $source )
					: $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );
				$native_output                       = $this->capture_panel();
				self::assertStringContainsString( '(code: db_query_failed)', $native_output, 'native_' . $operation . ':' . $variant );
				self::assertStringNotContainsString( 'SQLSTATE', $native_output, 'native_' . $operation . ':' . $variant );
				self::assertStringNotContainsString( 'secret_table', $native_output, 'native_' . $operation . ':' . $variant );
			}

			// Fragment review and apply second-read database failures.
			foreach ( array( 'review', 'apply' ) as $operation ) {
				$frag_db  = new AdminPostDatabase();
				$frag_spy = new AdminPostInteractionSpy();
				$this->connect( $frag_db, new AdminPostPortabilityFacade(), $frag_spy );
				$source                              = $this->source_package( $frag_db );
				$frag_db->fail_on_package_read       = 2;
				$frag_db->package_read_error_message = 'SQLSTATE[42000]: SELECT secret_table';
				$_POST                               = 'review' === $operation
					? $this->review_request( $source )
					: $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );
				$this->run_handler();
				self::assertSame( 'validation_failure', $frag_spy->outcome?->kind(), 'fragment_' . $operation . ':' . $variant );
				$message = (string) $frag_spy->outcome->message();
				self::assertLessThanOrEqual( 255, strlen( $message ), 'fragment_' . $operation . ':' . $variant );
				self::assertSame( 1, preg_match( '//u', $message ), 'fragment_' . $operation . ':' . $variant );
				self::assertStringContainsString( '(code: db_query_failed)', $message, 'fragment_' . $operation . ':' . $variant );
				self::assertStringNotContainsString( 'SQLSTATE', $message, 'fragment_' . $operation . ':' . $variant );
				self::assertStringNotContainsString( 'secret_table', $message, 'fragment_' . $operation . ':' . $variant );
			}
		}
	}

	public function test_fragment_first_read_db_failure_returns_escaped_bounded_409_with_code(): void {
		$oversized = str_repeat( 'データベース接続失敗・Éé ', 16 );
		$variants  = array(
			'default'         => array(
				'translations' => array(),
				'expected_sub' => '(code: db_query_failed)',
			),
			'short_html'      => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => '<script>WP Pusher エラー</script>',
				),
				'expected_sub' => '&lt;script&gt;WP Pusher エラー&lt;/script&gt; (code: db_query_failed).',
			),
			'empty'           => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => '',
					'Could not access WP Pusher data' => '',
				),
				'expected_sub' => 'Could not access WP Pusher data: a database query failed (code: db_query_failed).',
			),
			'oversized_ascii' => array(
				'translations' => array(
					'Could not access WP Pusher data: a database query failed' => $oversized,
					'Could not access WP Pusher data' => $oversized,
				),
				'expected_sub' => 'Could not access WP Pusher data (code: db_query_failed).',
			),
		);

		foreach ( array( 'review', 'apply' ) as $operation ) {
			foreach ( $variants as $name => $variant ) {
				$GLOBALS['ran_booster_wp_pusher_migrator_test_translations'] = $variant['translations'];

				$database    = new AdminPostDatabase();
				$portability = new AdminPostPortabilityFacade();
				$interaction = new AdminPostInteractionSpy();
				$this->connect( $database, $portability, $interaction );
				$source                               = $this->source_package( $database );
				$database->fail_on_package_read       = 1;
				$database->package_read_error_message = 'SQLSTATE[42000]: SELECT secret_table';
				$_POST                                = 'review' === $operation
					? $this->review_request( $source )
					: $this->apply_request( $source, 'v1:' . str_repeat( 'a', 64 ) );

				try {
					$this->controller->handle_admin_post();
					self::fail( 'First-read database failure did not stop.' );
				} catch ( \Ran_Booster_Wp_Pusher_Migrator_Wp_Die_Exception $failure ) {
					self::assertSame( 409, $failure->args['response'], $operation . ':' . $name );
					$escaped = $failure->getMessage();
					$decoded = htmlspecialchars_decode( $escaped, ENT_QUOTES );
					self::assertStringContainsString( $variant['expected_sub'], $escaped, $operation . ':' . $name );
					self::assertStringContainsString( '(code: db_query_failed)', $escaped, $operation . ':' . $name );
					self::assertStringNotContainsString( '<script', $escaped, $operation . ':' . $name );
					self::assertStringNotContainsString( 'SQLSTATE', $escaped, $operation . ':' . $name );
					self::assertStringNotContainsString( 'secret_table', $escaped, $operation . ':' . $name );
					self::assertLessThanOrEqual( 255, strlen( $decoded ), $operation . ':' . $name );
					self::assertSame( 1, preg_match( '//u', $decoded ), $operation . ':' . $name );
				}

				self::assertCount( 1, $database->rows, $operation . ':' . $name );
				self::assertNull( $interaction->outcome, $operation . ':' . $name );
				self::assertSame( '', $interaction->fragment, $operation . ':' . $name );
				self::assertSame( 0, $portability->review_calls, $operation . ':' . $name );
				self::assertSame( 0, $portability->apply_calls, $operation . ':' . $name );
			}
		}
	}

	private function capture_panel(): string {
		ob_start();
		$this->controller->render_panel();

		return (string) ob_get_clean();
	}

	private function run_handler(): void {
		try {
			$this->controller->handle_admin_post();
			self::fail( 'The administration interaction did not terminate the response.' );
		} catch ( AdminPostResponse $response ) {
			self::assertSame( '', $response->getMessage() );
		}
	}

	private function connect(
		AdminPostDatabase $database,
		AdminPostPortabilityFacade $portability,
		AdminPostInteractionSpy $interaction
	): void {
		$this->connect_custom( $database, $portability, $interaction );
	}

	/**
	 * @param array<string, array<string, mixed>>|null               $plugins
	 * @param array<int, string>                                     $active_plugins
	 * @param array<string, mixed>                                   $network_active_plugins
	 * @param (callable():array<string, array<string, mixed>>)|null  $plugins_provider
	 * @param (callable(string):object)|null                         $theme_provider
	 */
	private function connect_custom(
		object $database,
		AdminPostPortabilityFacade $portability,
		AdminPostInteractionSpy $interaction,
		?array $plugins = null,
		array $active_plugins = array(),
		array $network_active_plugins = array(),
		bool $multisite = false,
		?callable $plugins_provider = null,
		?callable $theme_provider = null
	): void {
		$installed_plugins = $plugins ?? array( WpPusherSource::PLUGIN => array( 'Version' => '3.0.18' ) );
		$source            = new WpPusherSource(
			$database,
			$plugins_provider ?? static fn (): array => $installed_plugins,
			static fn (): array => $active_plugins,
			static fn (): array => $network_active_plugins,
			static fn (): bool => $multisite
		);
		$factory           = new CandidateFactory(
			static fn (): array => array( 'fixture/fixture.php' => array( 'Name' => 'Fixture Plugin' ) ),
			$theme_provider
		);
		$service           = new MigrationService( $source, $factory, $portability );
		$presenter         = new MigrationPresenter( $factory, $interaction );
		$this->controller  = new MigrationRequestController( $service, $source, $presenter, $interaction );
	}

	private function source_package( AdminPostDatabase $database ): WpPusherPackage {
		$source = new WpPusherSource(
			$database,
			static fn (): array => array( WpPusherSource::PLUGIN => array( 'Version' => '3.0.18' ) ),
			static fn (): array => array(),
			static fn (): array => array(),
			static fn (): bool => false
		);

		return $source->packages()[0];
	}

	/** @return array<string, string> */
	private function review_request( WpPusherPackage $source, string $nonce = 'ran-booster-wp-pusher-migrator-review-v1' ): array {
		return array(
			'action'                                => 'ran_booster_wp_pusher_migrator_package',
			'ran_booster_wp_pusher_migrator_action' => 'review',
			'source_id'                             => (string) $source->id,
			'source_fingerprint'                    => $source->fingerprint(),
			'_wpnonce'                              => $nonce,
		);
	}

	/** @return array<string, string> */
	private function apply_request(
		WpPusherPackage $source,
		string $review_fingerprint,
		string $credential_id = ''
	): array {
		return array(
			'action'                                => 'ran_booster_wp_pusher_migrator_package',
			'ran_booster_wp_pusher_migrator_action' => 'apply',
			'source_id'                             => (string) $source->id,
			'source_fingerprint'                    => $source->fingerprint(),
			'review_fingerprint'                    => $review_fingerprint,
			'credential_id'                         => $credential_id,
			'_wpnonce'                              => 'ran-booster-wp-pusher-migrator-apply-v1',
		);
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
final class AdminPostResponse extends RuntimeException {
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
final class AdminPostInteractionSpy implements AdminInteractionFacade, TransporterRowAdminInteractionFacade {

	public ?AdminInteractionOutcome $outcome = null;
	public string $fragment                  = '';

	public function render_form_attributes( AdminInteractionRequest $request ): void {
		echo ' data-test-operation="' . esc_attr( $request->operation() ) . '"';
	}

	public function is_enhanced_request( AdminInteractionRequest $request ): bool {
		unset( $request );

		return true;
	}

	public function respond( AdminInteractionOutcome $outcome ): never {
		$this->outcome = $outcome;
		throw new AdminPostResponse();
	}

	public function respond_with_transporter_row_fragment(
		AdminInteractionOutcome $outcome,
		callable $render_fragment
	): never {
		$this->outcome = $outcome;
		ob_start();
		$render_fragment( $outcome->request()->target_element_id() );
		$this->fragment = (string) ob_get_clean();
		throw new AdminPostResponse();
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
final class AdminPostPortabilityFacade extends PortabilityFacade {

	public int $review_calls                   = 0;
	public int $apply_calls                    = 0;
	public string $reviewed_source_fingerprint = '';
	public string $expected_review_fingerprint = '';
	public string $apply_status                = 'adopted';
	public bool $target_verified               = true;
	public ?RuntimeException $review_failure   = null;
	public ?PortabilityCandidate $candidate    = null;
	/** @var array<string, ?bool> */
	public array $managed_packages = array();

	public function review( PortabilityCandidate $candidate, string $nonce ): PortabilityReviewResult {
		unset( $nonce );
		++$this->review_calls;
		if ( $this->review_failure instanceof RuntimeException ) {
			throw $this->review_failure;
		}
		$this->candidate                   = $candidate;
		$this->reviewed_source_fingerprint = WpPusherPackage::from_row( AdminPostDatabase::fixture_row() )->fingerprint();

		return new PortabilityReviewResult(
			$candidate,
			'adopt',
			'ready',
			'Ready to import.',
			'v1:' . str_repeat( 'a', 64 )
		);
	}

	public function apply(
		PortabilityCandidate $candidate,
		string $expected_fingerprint,
		string $nonce
	): PortabilityApplyResult {
		unset( $nonce );
		++$this->apply_calls;
		$this->candidate                   = $candidate;
		$this->expected_review_fingerprint = $expected_fingerprint;
		if ( $this->target_verified ) {
			$this->managed_packages[ $candidate->type . ':' . $candidate->identifier ] = true;
		}

		return new PortabilityApplyResult(
			$this->apply_status,
			$this->apply_status,
			$this->target_verified ? 'Imported.' : 'Target changed.',
			$this->target_verified
		);
	}

	public function is_package_managed( string $type, string $identifier ): ?bool {
		$key = $type . ':' . $identifier;

		return array_key_exists( $key, $this->managed_packages ) ? $this->managed_packages[ $key ] : false;
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Colocated test double belongs to this fixture load unit; unrelated declarations remain checked.
class AdminPostDatabase {

	public string $prefix     = 'wp_';
	public string $options    = 'wp_options';
	public string $last_error = '';

	/** @var list<array<string, mixed>> */
	public array $rows;
	public bool $table_exists                 = true;
	public bool $unsupported_schema           = false;
	public int $fail_on_package_read          = 0;
	public string $package_read_error_message = '';
	private int $package_read_count           = 0;

	public function __construct() {
		$this->rows = array( self::fixture_row() );
	}

	/** @return array<string, mixed> */
	public static function fixture_row(): array {
		return array(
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
		);
	}

	public function get_var( string $query ): string|int|null {
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'][] = 'database';
		if ( str_starts_with( $query, 'SHOW TABLES' ) ) {
			return $this->table_exists ? 'wp_wppusher_packages' : null;
		}

		if ( 'SELECT 1 FROM `wp_wppusher_packages` LIMIT 1' === $query ) {
			return array() === $this->rows ? null : 1;
		}

		return count( $this->rows );
	}

	/** @return list<array<string, mixed>> */
	public function get_results( string $query, string $output ): array {
		unset( $output );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'][] = 'database';
		if ( str_starts_with( $query, 'SELECT `' ) && $this->fail_on_package_read > 0 ) {
			++$this->package_read_count;
			if ( $this->package_read_count === $this->fail_on_package_read && '' !== $this->package_read_error_message ) {
				$this->last_error = $this->package_read_error_message;

				return array();
			}
		}
		if ( str_starts_with( $query, 'SHOW COLUMNS' ) ) {
			if ( $this->unsupported_schema ) {
				return array(
					array(
						'Field' => 'id',
						'Type'  => 'bigint',
					),
				);
			}

			return array(
				array(
					'Field' => 'id',
					'Type'  => 'mediumint(9)',
				),
				array(
					'Field' => 'package',
					'Type'  => 'varchar(255)',
				),
				array(
					'Field' => 'repository',
					'Type'  => 'varchar(255)',
				),
				array(
					'Field' => 'branch',
					'Type'  => 'varchar(255)',
				),
				array(
					'Field' => 'type',
					'Type'  => 'int',
				),
				array(
					'Field' => 'status',
					'Type'  => 'int',
				),
				array(
					'Field' => 'ptd',
					'Type'  => 'int',
				),
				array(
					'Field' => 'host',
					'Type'  => 'varchar(10)',
				),
				array(
					'Field' => 'private',
					'Type'  => 'int',
				),
				array(
					'Field' => 'subdirectory',
					'Type'  => 'varchar(255)',
				),
			);
		}

		return $this->rows;
	}

	public function prepare( string $query, mixed ...$values ): string {
		unset( $values );

		return $query;
	}

	/** @return list<string> */
	public function get_col( string $query ): array {
		unset( $query );
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'][] = 'database';
		$GLOBALS['ran_booster_wp_pusher_migrator_test_events'][] = 'option_read';

		return array();
	}
}
