<?php

declare(strict_types=1);

namespace RAN\BoosterWpPusherMigrator;

use RAN\AddOn\Portability\PortabilityApplyResult;
use RAN\AddOn\Portability\PortabilityReviewResult;
use RAN\Admin\Interaction\AdminInteractionFacade;
use RAN\Admin\Interaction\AdminInteractionOutcome;
use RAN\Admin\Interaction\TransporterRowAdminInteractionFacade;
use LogicException;
use RuntimeException;
use Throwable;

/**
 * Owns feature hooks, request authority, inventory, operations, and transports.
 *
 * @internal
 */
final readonly class MigrationRequestController {
	private const FORM_ACTION                   = 'ran-booster-wp-pusher-migrator-review-v1';
	private const APPLY_FORM_ACTION             = 'ran-booster-wp-pusher-migrator-apply-v1';
	private const ADMIN_POST_ACTION             = 'ran_booster_wp_pusher_migrator_package';
	private const MAX_INTERACTION_MESSAGE_BYTES = 255;

	public function __construct(
		private MigrationService $migration,
		private WpPusherSource $source,
		private MigrationPresenter $presenter,
		private AdminInteractionFacade&TransporterRowAdminInteractionFacade $admin_interaction
	) {
	}

	public function register(): void {
		add_action( 'ran_booster_portability_render_migration_modes', array( $this, 'render_mode' ), 20 );
		add_action( 'ran_booster_portability_render_migration_flows', array( $this, 'render_panel' ), 20 );
		add_action( 'ran_booster_overview_render_migration_prompt', array( $this, 'render_overview_prompt' ), 20 );
		add_action( 'admin_post_' . self::ADMIN_POST_ACTION, array( $this, 'handle_admin_post' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
	}

	public function render_mode(): void {
		if ( current_user_can( 'manage_options' ) ) {
			$this->presenter->render_mode();
		}
	}

	public function render_panel(): void {
		$request   = is_array( $_POST ) ? wp_unslash( $_POST ) : array();
		$operation = $this->request_operation( $request );
		$submitted = $this->is_submitted_request( $request );
		if ( $submitted && ! in_array( $operation, array( 'review', 'apply' ), true ) ) {
			$this->invalid_operation();
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( $submitted ) {
			check_admin_referer( 'review' === $operation ? self::FORM_ACTION : self::APPLY_FORM_ACTION );
		}

		$outcome = null;
		try {
			$outcome             = $submitted ? $this->operation_outcome( $operation, $request ) : null;
			$error               = null !== $outcome && 'success' !== $outcome['kind'] && null === $outcome['apply']
				? ( 'unexpected_failure' === $outcome['kind']
					? __( 'Booster could not safely process this WP Pusher package. Reload Transporter and try again.', 'ran-booster-wp-pusher-migrator' )
					: $outcome['message'] )
				: '';
			$inventory           = '' === $error ? $this->migration->inventory() : WpPusherInventory::empty_inventory();
			$option_presence     = '' === $error && ! $inventory->is_empty() ? $this->source->option_presence() : array();
			$apply               = $outcome['apply'] ?? null;
			$managed_packages    = '' === $error ? $this->managed_packages_map( $inventory ) : array();
			$adoptable_packages  = '' === $error ? $this->adoptable_packages_map( $inventory ) : array();
			$migration_complete  = '' === $error && $this->is_inventory_migration_complete( $inventory, $managed_packages );
			$apply_completed_all = null !== $apply
				&& $apply->target_verified
				&& $migration_complete;
			$info                = '' === $error && $inventory->is_empty() && ! $apply_completed_all
				? $this->presenter->empty_inventory_message( $inventory )
				: '';
			$this->presenter->render_panel(
				$inventory->entries,
				$outcome['review'] ?? null,
				$apply,
				$option_presence,
				$error,
				$info,
				$managed_packages,
				$adoptable_packages,
				$migration_complete
			);
		} catch ( Throwable $failure ) {
			$this->presenter->render_panel(
				array(),
				null,
				$outcome['apply'] ?? null,
				array(),
				$this->presenter->source_error_message( $failure )
			);
		}
	}

	public function render_overview_prompt(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		try {
			$inventory = $this->migration->inventory();
			if ( $inventory->is_empty() || $this->is_inventory_migration_complete( $inventory ) ) {
				return;
			}
		} catch ( Throwable ) {
			return;
		}
		$this->presenter->render_overview_prompt();
	}

	public function enqueue_assets( mixed $hook ): void {
		if ( 'toplevel_page_ran-booster' === $hook ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted navigation state.
			$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] )
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted navigation state.
				? sanitize_key( wp_unslash( $_GET['tab'] ) )
				: 'overview';
			if ( ! in_array( $tab, array( 'overview', 'portability' ), true ) ) {
				return;
			}
		} elseif ( 'ran-booster_page_ran-booster-transporter' !== $hook ) {
			return;
		}

		$path = dirname( __DIR__ ) . '/assets/wp-pusher-migrator.css';
		$url  = plugins_url( 'assets/wp-pusher-migrator.css', dirname( __DIR__ ) . '/ran-booster-wp-pusher-migrator.php' );
		wp_enqueue_style(
			'ran-booster-wp-pusher-migrator',
			$url,
			array( 'ran-booster-onboarding' ),
			file_exists( $path ) ? (string) filemtime( $path ) : null
		);
	}

	public function handle_admin_post(): void {
		$request   = is_array( $_POST ) ? wp_unslash( $_POST ) : array();
		$operation = $this->request_operation( $request );
		if ( ! in_array( $operation, array( 'review', 'apply' ), true ) ) {
			$this->invalid_operation();
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You are not allowed to migrate WP Pusher packages.', 'ran-booster-wp-pusher-migrator' ),
				esc_html__( 'Migration unavailable', 'ran-booster-wp-pusher-migrator' ),
				array( 'response' => 403 )
			);
		}
		check_admin_referer( 'review' === $operation ? self::FORM_ACTION : self::APPLY_FORM_ACTION );

		$outcome = $this->operation_outcome( $operation, $request );
		$source  = $outcome['source'];
		if ( ! $source instanceof WpPusherPackage ) {
			$die_message = $outcome['failure'] instanceof WpPusherSourceException
				? $this->bounded_validation_failure_message( $outcome['message'], $outcome['failure'] )
				: __( 'Booster could not safely process this WP Pusher package. Reload Transporter and try again.', 'ran-booster-wp-pusher-migrator' );
			wp_die(
				esc_html( $die_message ),
				esc_html__( 'Migration request failed', 'ran-booster-wp-pusher-migrator' ),
				array( 'response' => 409 )
			);
		}

		$request_model       = $this->presenter->interaction_request(
			$source,
			'review' === $operation ? 'check-package' : 'import-package'
		);
		$interaction_outcome = match ( $outcome['kind'] ) {
			'success' => AdminInteractionOutcome::success( $request_model, $outcome['message'] ),
			'validation_failure' => AdminInteractionOutcome::validation_failure(
				$request_model,
				$this->bounded_validation_failure_message( $outcome['message'], $outcome['failure'] )
			),
			default => AdminInteractionOutcome::unexpected_failure( $request_model ),
		};
		$row = null;
		if ( 'success' === $outcome['kind'] ) {
			if ( 'review' === $operation ) {
				$row = $this->presenter->row(
					$source,
					$outcome['review'],
					true === $this->migration->is_package_managed( $source ),
					$this->can_adopt_package( $source )
				);
			} else {
				if ( null === $outcome['apply'] ) {
					throw new LogicException( 'A successful migration apply requires its result.' );
				}
				$row = $this->presenter->imported_row(
					$source,
					$outcome['apply'],
					$outcome['migration_complete']
				);
			}
		}

		$this->admin_interaction->respond_with_transporter_row_fragment(
			$interaction_outcome,
			fn ( string $target_element_id ): mixed => is_array( $row )
				? $this->presenter->render_source_row( $row, $target_element_id )
				: null
		);
	}

	/**
	 * @param array<string, mixed> $request Authorized request values.
	 * @return array{kind:'success'|'validation_failure'|'unexpected_failure',message:string,failure:?Throwable,source:WpPusherPackage|null,review:PortabilityReviewResult|null,apply:?PortabilityApplyResult,migration_complete:bool}
	 */
	private function operation_outcome( string $operation, array $request ): array {
		$outcome = array(
			'kind'               => 'success',
			'message'            => '',
			'failure'            => null,
			'source'             => null,
			'review'             => null,
			'apply'              => null,
			'migration_complete' => false,
		);
		try {
			$source             = $this->package( $this->migration->packages(), isset( $request['source_id'] ) ? absint( $request['source_id'] ) : 0 );
			$outcome['source']  = $source;
			$credential_id      = $this->request_value( $request, 'credential_id' );
			$credential_id      = '' === $credential_id ? null : $credential_id;
			$source_fingerprint = $this->request_value( $request, 'source_fingerprint' );
			if ( 'review' === $operation ) {
				$nonce              = wp_create_nonce( $this->migration->nonce_action( 'review', $source, $credential_id ) );
				$outcome['review']  = $this->migration->review( $source->id, $source_fingerprint, $credential_id, $nonce );
				$outcome['message'] = 'adopt' === $outcome['review']->action && ! $this->can_adopt_package( $source )
					? $this->presenter->missing_adopt_capabilities_message( $source )
					: $outcome['review']->message;
				return $outcome;
			}

			if ( ! $this->can_adopt_package( $source ) ) {
				$outcome['kind']    = 'validation_failure';
				$outcome['message'] = $this->presenter->missing_adopt_capabilities_message( $source );
				return $outcome;
			}

			$review_fingerprint            = $this->request_value( $request, 'review_fingerprint' );
			$nonce                         = wp_create_nonce( $this->migration->nonce_action( 'apply', $source, $credential_id, $review_fingerprint ) );
			$result                        = $this->migration->apply( $source->id, $source_fingerprint, $credential_id, $review_fingerprint, $nonce );
			$outcome['apply']              = $result;
			$outcome['migration_complete'] = $result->target_verified && $this->migration_complete();
			$outcome['message']            = $result->message;
			$outcome['kind']               = $result->target_verified ? 'success' : 'validation_failure';
		} catch ( Throwable $failure ) {
			$failure_message    = $this->presenter->failure_message( $failure );
			$outcome['failure'] = $failure;
			$outcome['message'] = $failure_message ?? '';
			$outcome['kind']    = null !== $failure_message || $failure instanceof WpPusherSourceException
				? 'validation_failure'
				: 'unexpected_failure';
		}
		return $outcome;
	}

	private function bounded_validation_failure_message( string $message, ?Throwable $failure ): string {
		$database_code = $failure instanceof WpPusherSourceException && $failure->is_database_error
			? $failure->reason
			: null;
		if ( null !== $database_code ) {
			$code_suffix = '(code: ' . $database_code . ')';
			if ( $this->is_bounded_interaction_message( $message ) && str_contains( $message, $code_suffix ) ) {
				return $message;
			}

			$compact_prose = rtrim( trim( __( 'Could not access WP Pusher data', 'ran-booster-wp-pusher-migrator' ) ), ". \t\n\r\0\x0B" );
			$compact       = '' === $compact_prose
				? ''
				: $compact_prose . ' ' . $code_suffix . '.';
			if ( $this->is_bounded_interaction_message( $compact ) ) {
				return $compact;
			}

			return 'Could not access WP Pusher data ' . $code_suffix . '.';
		}

		if ( $this->is_bounded_interaction_message( $message ) ) {
			return $message;
		}

		if ( $failure instanceof WpPusherSourceException ) {
			$fallback = $failure->getMessage();
			if ( $this->is_bounded_interaction_message( $fallback ) ) {
				return $fallback;
			}
		}

		$compact = __( 'Booster could not safely process this WP Pusher package. Reload Transporter and try again.', 'ran-booster-wp-pusher-migrator' );
		if ( $this->is_bounded_interaction_message( $compact ) ) {
			return $compact;
		}

		return 'Booster could not safely process this WP Pusher package. Reload Transporter and try again.';
	}

	private function is_bounded_interaction_message( string $message ): bool {
		return '' !== trim( $message )
			&& strlen( $message ) <= self::MAX_INTERACTION_MESSAGE_BYTES
			&& 1 === preg_match( '//u', $message )
			&& 1 !== preg_match( '/[\x00-\x1F\x7F]/', $message );
	}

	/** @param list<WpPusherPackage> $packages */
	private function package( array $packages, int $source_id ): WpPusherPackage {
		foreach ( $packages as $package ) {
			if ( $source_id === $package->id ) {
				return $package;
			}
		}
		throw new RuntimeException( 'The WP Pusher package is no longer available.' );
	}

	private function migration_complete(): bool {
		try {
			$inventory = $this->migration->inventory();
			return $this->is_inventory_migration_complete( $inventory );
		} catch ( Throwable ) {
			return false;
		}
	}

	/**
	 * @param array<int, bool>|null $managed_packages
	 */
	private function is_inventory_migration_complete( WpPusherInventory $inventory, ?array $managed_packages = null ): bool {
		if ( WpPusherInventory::STATUS_NOT_INSTALLED === $inventory->status ) {
			return false;
		}
		if ( WpPusherInventory::STATUS_EMPTY === $inventory->status ) {
			return true;
		}

		$managed = $managed_packages ?? $this->managed_packages_map( $inventory );
		foreach ( $inventory->entries as $entry ) {
			if ( $entry instanceof WpPusherRejectedPackage ) {
				return false;
			}
			if ( true !== ( $managed[ $entry->id ] ?? false ) ) {
				return false;
			}
		}

		return true;
	}

	/** @return array<int, bool> */
	private function managed_packages_map( WpPusherInventory $inventory ): array {
		$managed = array();
		foreach ( $inventory->entries as $entry ) {
			if ( $entry instanceof WpPusherPackage ) {
				$managed[ $entry->id ] = true === $this->migration->is_package_managed( $entry );
			}
		}

		return $managed;
	}

	/** @return array<int, bool> */
	private function adoptable_packages_map( WpPusherInventory $inventory ): array {
		$adoptable = array();
		foreach ( $inventory->entries as $entry ) {
			if ( $entry instanceof WpPusherPackage ) {
				$adoptable[ $entry->id ] = $this->can_adopt_package( $entry );
			}
		}

		return $adoptable;
	}

	private function can_adopt_package( WpPusherPackage $source ): bool {
		return 1 === $source->type
			? current_user_can( 'install_plugins' ) && current_user_can( 'update_plugins' )
			: current_user_can( 'install_themes' ) && current_user_can( 'update_themes' );
	}

	/** @param array<string, mixed> $request */
	private function request_operation( array $request ): string {
		return $this->request_value( $request, 'ran_booster_wp_pusher_migrator_action', true );
	}

	/** @param array<string, mixed> $request */
	private function request_value( array $request, string $key, bool $sanitize_key = false ): string {
		if ( ! isset( $request[ $key ] ) || ! is_scalar( $request[ $key ] ) ) {
			return '';
		}
		return $sanitize_key ? sanitize_key( (string) $request[ $key ] ) : sanitize_text_field( (string) $request[ $key ] );
	}

	/** @param array<string, mixed> $request */
	private function is_submitted_request( array $request ): bool {
		return array_key_exists( 'ran_booster_wp_pusher_migrator_action', $request )
			|| ( isset( $request['action'] ) && is_scalar( $request['action'] )
				&& self::ADMIN_POST_ACTION === sanitize_key( (string) $request['action'] ) );
	}

	private function invalid_operation(): never {
		wp_die(
			esc_html__( 'Choose a valid WP Pusher migration action.', 'ran-booster-wp-pusher-migrator' ),
			esc_html__( 'Invalid migration request', 'ran-booster-wp-pusher-migrator' ),
			array( 'response' => 400 )
		);
	}
}
