<?php

declare(strict_types=1);

namespace RAN\BoosterWpPusherMigrator;

use RAN\AddOn\Portability\PortabilityApplyResult;
use RAN\AddOn\Portability\PortabilityReviewResult;
use RAN\Admin\Interaction\AdminInteractionFacade;
use RAN\Admin\Interaction\AdminInteractionRequest;
use RAN\Admin\Interaction\TransporterRowAdminInteractionFacade;
use RuntimeException;
use Throwable;

/**
 * Builds passive view models and renders migration-owned presentation.
 *
 * @internal
 */
final readonly class MigrationPresenter {
	private const FORM_ACTION       = 'ran-booster-wp-pusher-migrator-review-v1';
	private const APPLY_FORM_ACTION = 'ran-booster-wp-pusher-migrator-apply-v1';
	private const ADMIN_POST_ACTION = 'ran_booster_wp_pusher_migrator_package';

	public function __construct(
		private CandidateFactory $candidates,
		private AdminInteractionFacade&TransporterRowAdminInteractionFacade $admin_interaction
	) {
	}

	public function render_mode(): void {
		require dirname( __DIR__ ) . '/views/migration-mode.php';
	}

	/**
	 * @param list<WpPusherPackage|WpPusherRejectedPackage> $entries
	 * @param array<string, bool>                           $option_presence
	 * @param array<int, bool>                              $managed_packages
	 * @param array<int, bool>                              $adoptable_packages
	 */
	public function render_panel(
		array $entries,
		?PortabilityReviewResult $review,
		?PortabilityApplyResult $apply,
		array $option_presence,
		string $error,
		string $info = '',
		array $managed_packages = array(),
		array $adoptable_packages = array(),
		bool $migration_complete = false
	): void {
		$rows                = $this->rows( $entries, $review, $managed_packages, $adoptable_packages );
		$has_error           = '' !== $error;
		$has_info            = ! $has_error && '' !== $info;
		$legacy_data_present = ! $has_error && ! $has_info && in_array( true, $option_presence, true );
		$apply_visible       = null !== $apply;
		$apply_class         = $apply_visible && $apply->target_verified ? 'notice-success' : 'notice-error';
		$apply_message       = $apply->message ?? '';
		$completion_visible  = ! $has_error && ! $has_info && $migration_complete;
		$admin_interaction   = $this->admin_interaction;
		$plugins_url         = admin_url( 'plugins.php' );
		require dirname( __DIR__ ) . '/views/source-card.php';
	}

	public function render_overview_prompt(): void {
		$migration_url = $this->migration_url();
		require dirname( __DIR__ ) . '/views/overview-prompt.php';
	}

	public function empty_inventory_message( WpPusherInventory $inventory ): string {
		if ( WpPusherInventory::STATUS_NOT_INSTALLED === $inventory->status ) {
			return $this->translated_or_fallback(
				__( 'No WP Pusher packages were detected. WP Pusher is not installed on this site.', 'ran-booster-wp-pusher-migrator' ),
				'No WP Pusher packages were detected. WP Pusher is not installed on this site.'
			);
		}

		return $this->translated_or_fallback(
			__( 'No WP Pusher packages were detected.', 'ran-booster-wp-pusher-migrator' ),
			'No WP Pusher packages were detected.'
		);
	}

	public function source_error_message( Throwable $failure ): string {
		$generic = 'Booster could not read this WP Pusher installation safely. Reload Transporter and try again.';
		if ( ! $failure instanceof WpPusherSourceException ) {
			return $this->translated_or_fallback(
				__( 'Booster could not read this WP Pusher installation safely. Reload Transporter and try again.', 'ran-booster-wp-pusher-migrator' ),
				$generic
			);
		}

		if ( $failure->is_database_error ) {
			$prose = match ( $failure->reason ) {
				WpPusherSourceException::REASON_DB_PREFIX_INVALID => $this->translated_prose_or_fallback(
					__( 'Could not read WP Pusher data: the WordPress database prefix is unavailable or invalid', 'ran-booster-wp-pusher-migrator' ),
					'Could not read WP Pusher data: the WordPress database prefix is unavailable or invalid'
				),
				WpPusherSourceException::REASON_DB_TABLE_READER_UNAVAILABLE => $this->translated_prose_or_fallback(
					__( 'Could not read WP Pusher data: the database table reader is unavailable', 'ran-booster-wp-pusher-migrator' ),
					'Could not read WP Pusher data: the database table reader is unavailable'
				),
				WpPusherSourceException::REASON_DB_SCHEMA_READER_UNAVAILABLE => $this->translated_prose_or_fallback(
					__( 'Could not read WP Pusher data: the database schema reader is unavailable', 'ran-booster-wp-pusher-migrator' ),
					'Could not read WP Pusher data: the database schema reader is unavailable'
				),
				WpPusherSourceException::REASON_DB_READER_UNAVAILABLE => $this->translated_prose_or_fallback(
					__( 'Could not read WP Pusher data: the database package reader is unavailable', 'ran-booster-wp-pusher-migrator' ),
					'Could not read WP Pusher data: the database package reader is unavailable'
				),
				WpPusherSourceException::REASON_DB_OPTION_READER_UNAVAILABLE => $this->translated_prose_or_fallback(
					__( 'Could not read WP Pusher settings: the database option reader is unavailable', 'ran-booster-wp-pusher-migrator' ),
					'Could not read WP Pusher settings: the database option reader is unavailable'
				),
				WpPusherSourceException::REASON_DB_QUERY_FAILED => $this->translated_prose_or_fallback(
					__( 'Could not access WP Pusher data: a database query failed', 'ran-booster-wp-pusher-migrator' ),
					'Could not access WP Pusher data: a database query failed'
				),
				default => $this->translated_prose_or_fallback(
					__( 'Booster could not read this WP Pusher installation safely', 'ran-booster-wp-pusher-migrator' ),
					'Booster could not read this WP Pusher installation safely'
				),
			};

			return $prose . ' (code: ' . $failure->reason . ').';
		}

		return match ( $failure->reason ) {
			WpPusherSourceException::REASON_MULTISITE => $this->translated_or_fallback(
				__( 'WP Pusher migration supports single-site WordPress only.', 'ran-booster-wp-pusher-migrator' ),
				'WP Pusher migration supports single-site WordPress only.'
			),
			WpPusherSourceException::REASON_INVALID_PLUGIN_METADATA => $this->translated_or_fallback(
				__( 'WP Pusher is installed, but its version metadata is missing or invalid.', 'ran-booster-wp-pusher-migrator' ),
				'WP Pusher is installed, but its version metadata is missing or invalid.'
			),
			WpPusherSourceException::REASON_PLUGIN_ACTIVE => $this->translated_or_fallback(
				__( 'WP Pusher is still active. Deactivate WP Pusher before migrating retained packages.', 'ran-booster-wp-pusher-migrator' ),
				'WP Pusher is still active. Deactivate WP Pusher before migrating retained packages.'
			),
			WpPusherSourceException::REASON_UNSUPPORTED_SCHEMA => $this->translated_or_fallback(
				__( 'The retained WP Pusher package table schema is not supported.', 'ran-booster-wp-pusher-migrator' ),
				'The retained WP Pusher package table schema is not supported.'
			),
			WpPusherSourceException::REASON_INVENTORY_LIMIT_EXCEEDED => $this->translated_or_fallback(
				__( 'The retained WP Pusher package table contains more than 128 packages, which is not supported.', 'ran-booster-wp-pusher-migrator' ),
				'The retained WP Pusher package table contains more than 128 packages, which is not supported.'
			),
			WpPusherSourceException::REASON_DUPLICATE_PACKAGES => $this->translated_or_fallback(
				__( 'The retained WP Pusher package table contains duplicate package records.', 'ran-booster-wp-pusher-migrator' ),
				'The retained WP Pusher package table contains duplicate package records.'
			),
			WpPusherSourceException::REASON_MALFORMED_PACKAGE_ROW => $this->translated_or_fallback(
				__( 'The retained WP Pusher package table contains a malformed package record.', 'ran-booster-wp-pusher-migrator' ),
				'The retained WP Pusher package table contains a malformed package record.'
			),
			default => $this->translated_or_fallback(
				__( 'Booster could not read this WP Pusher installation safely. Reload Transporter and try again.', 'ran-booster-wp-pusher-migrator' ),
				$generic
			),
		};
	}

	private function translated_or_fallback( string $translated, string $fallback ): string {
		return '' === trim( $translated ) ? $fallback : $translated;
	}

	private function translated_prose_or_fallback( string $translated, string $fallback ): string {
		$trimmed = rtrim( trim( $translated ), ". \t\n\r\0\x0B" );

		return '' === $trimmed ? $fallback : $trimmed;
	}

	/**
	 * @param list<WpPusherPackage|WpPusherRejectedPackage> $entries
	 * @param array<int, bool>                              $managed_packages
	 * @param array<int, bool>                              $adoptable_packages
	 * @return list<array<string, mixed>>
	 */
	private function rows(
		array $entries,
		?PortabilityReviewResult $review,
		array $managed_packages = array(),
		array $adoptable_packages = array()
	): array {
		$rows = array();
		foreach ( $entries as $entry ) {
			$already_managed = true === ( $managed_packages[ $entry->id ] ?? false );
			if ( $entry instanceof WpPusherRejectedPackage ) {
				$rows[] = $this->rejected_row( $entry, $already_managed );
				continue;
			}
			$rows[] = $this->row(
				$entry,
				null !== $review && $review->candidate->identifier === $entry->package ? $review : null,
				$already_managed,
				$adoptable_packages[ $entry->id ] ?? true
			);
		}
		return $rows;
	}

	/** @return array<string, mixed> */
	public function rejected_row( WpPusherRejectedPackage $rejected, bool $already_managed = false ): array {
		if ( $already_managed ) {
			$status_heading = __( 'Already managed by Booster', 'ran-booster-wp-pusher-migrator' );
			$status_message = __( 'WP Pusher record left untouched.', 'ran-booster-wp-pusher-migrator' );
			$action         = 'manage';
			$manage_url     = $this->manage_url( $rejected );
			$manage_label   = __( 'Settings', 'ran-booster-wp-pusher-migrator' );
		} else {
			$status_heading = __( 'Cannot adopt', 'ran-booster-wp-pusher-migrator' );
			$status_message = match ( $rejected->reason ) {
				WpPusherRejectedPackage::REASON_INVALID_SUBDIRECTORY => sprintf(
					/* translators: %s: stored WP Pusher subdirectory value. */
					__( "Can't migrate: subdirectory \"%s\" isn't a plain relative path.", 'ran-booster-wp-pusher-migrator' ),
					$rejected->display_subdirectory()
				),
				default => __( 'This retained package is unsupported.', 'ran-booster-wp-pusher-migrator' ),
			};
			$action       = 'none';
			$manage_url   = '';
			$manage_label = '';
		}

		return array(
			'package'            => $rejected->package,
			'repository'         => $rejected->repository,
			'migration_url'      => $this->migration_url(),
			'form_action'        => self::FORM_ACTION,
			'apply_form_action'  => self::APPLY_FORM_ACTION,
			'admin_post_action'  => self::ADMIN_POST_ACTION,
			'source_id'          => $rejected->id,
			'source_fingerprint' => '',
			'private'            => false,
			'review_fingerprint' => '',
			'credential_id'      => '',
			'migration_complete' => false,
			'status_heading'     => $status_heading,
			'status_message'     => $status_message,
			'status_strong'      => true,
			'action'             => $action,
			'action_label'       => '',
			'manage_url'         => $manage_url,
			'manage_label'       => $manage_label,
			'form_request'       => null,
			'target_element_id'  => '',
			'error_region_id'    => $this->error_region_id_for_identity( $rejected->type, $rejected->package ),
		);
	}

	/** @return array<string, mixed> */
	public function row(
		WpPusherPackage $source,
		?PortabilityReviewResult $review,
		bool $already_managed = false,
		bool $can_adopt = true
	): array {
		$candidate = null;
		$error     = '';
		try {
			$candidate = $this->candidates->candidate( $source, 1 === $source->is_private ? 'credential_required' : null );
		} catch ( Throwable $failure ) {
			$error = $this->failure_message( $failure ) ?? __( 'This retained package is unsupported.', 'ran-booster-wp-pusher-migrator' );
		}
		$managed    = $already_managed || ( null !== $review && 'managed' === $review->action );
		$actionable = ! $managed && null !== $review && 'adopt' === $review->action;
		$check      = $this->interaction_request( $source, 'check-package' );
		$import     = $this->interaction_request( $source, 'import-package' );

		$status_heading = '';
		$status_message = '';
		$status_strong  = true;
		$action         = 'none';
		$manage_url     = '';
		$manage_label   = '';
		if ( $managed ) {
			$status_heading = __( 'Already managed by Booster', 'ran-booster-wp-pusher-migrator' );
			$status_message = __( 'WP Pusher record left untouched.', 'ran-booster-wp-pusher-migrator' );
			$action         = 'manage';
			$manage_url     = $this->manage_url( $source );
			$manage_label   = __( 'Settings', 'ran-booster-wp-pusher-migrator' );
		} elseif ( '' !== $error ) {
			$status_heading = __( 'Cannot adopt', 'ran-booster-wp-pusher-migrator' );
			$status_message = $error;
		} elseif ( $actionable && ! $can_adopt ) {
			$status_heading = __( 'Cannot adopt', 'ran-booster-wp-pusher-migrator' );
			$status_message = $this->missing_adopt_capabilities_message( $source );
		} elseif ( $actionable ) {
			$status_heading = __( 'Ready to adopt', 'ran-booster-wp-pusher-migrator' );
			$action         = null === $candidate ? 'none' : 'apply';
		} elseif ( null !== $review ) {
			$status_heading = __( 'Cannot adopt', 'ran-booster-wp-pusher-migrator' );
			$status_message = $review->message;
			$action         = null === $candidate ? 'none' : 'check';
		} else {
			$status_heading = __( 'Ready to check', 'ran-booster-wp-pusher-migrator' );
			$status_strong  = false;
			$action         = null === $candidate ? 'none' : 'check';
		}

		return array(
			'package'            => $source->package,
			'repository'         => $source->repository,
			'migration_url'      => $this->migration_url(),
			'form_action'        => self::FORM_ACTION,
			'apply_form_action'  => self::APPLY_FORM_ACTION,
			'admin_post_action'  => self::ADMIN_POST_ACTION,
			'source_id'          => $source->id,
			'source_fingerprint' => $source->fingerprint(),
			'private'            => 1 === $source->is_private,
			'review_fingerprint' => $review->fingerprint ?? '',
			'credential_id'      => $review->candidate->credential_id ?? '',
			'migration_complete' => false,
			'status_heading'     => $status_heading,
			'status_message'     => $status_message,
			'status_strong'      => $status_strong,
			'action'             => $action,
			'action_label'       => __( 'Adopt', 'ran-booster-wp-pusher-migrator' ),
			'manage_url'         => $manage_url,
			'manage_label'       => $manage_label,
			'form_request'       => 'check' === $action ? $check : ( 'apply' === $action ? $import : null ),
			'target_element_id'  => $check->target_element_id(),
			'error_region_id'    => $this->error_region_id( $source ),
		);
	}

	/** @return array<string, mixed> */
	public function imported_row( WpPusherPackage $source, PortabilityApplyResult $result, bool $migration_complete ): array {
		$row                       = $this->row( $source, null, true );
		$row['migration_complete'] = $migration_complete;
		$row['status_heading']     = 'adopted' === $result->status
			? __( 'Adopted', 'ran-booster-wp-pusher-migrator' )
			: __( 'Already managed by Booster', 'ran-booster-wp-pusher-migrator' );
		$row['status_message']     = __( 'WP Pusher record left untouched.', 'ran-booster-wp-pusher-migrator' );
		$row['status_strong']      = true;
		$row['action']             = 'manage';
		$row['form_request']       = null;
		$row['manage_url']         = $this->manage_url( $source );
		$row['manage_label']       = __( 'Settings', 'ran-booster-wp-pusher-migrator' );
		return $row;
	}

	public function missing_adopt_capabilities_message( WpPusherPackage $source ): string {
		if ( 1 === $source->type ) {
			return $this->translated_or_fallback(
				__( 'Cannot adopt plugins: this account or site configuration lacks the install_plugins and update_plugins capabilities.', 'ran-booster-wp-pusher-migrator' ),
				'Cannot adopt plugins: this account or site configuration lacks the install_plugins and update_plugins capabilities.'
			);
		}

		return $this->translated_or_fallback(
			__( 'Cannot adopt themes: this account or site configuration lacks the install_themes and update_themes capabilities.', 'ran-booster-wp-pusher-migrator' ),
			'Cannot adopt themes: this account or site configuration lacks the install_themes and update_themes capabilities.'
		);
	}

	private function manage_url( WpPusherPackage|WpPusherRejectedPackage $source ): string {
		return admin_url( 'admin.php?page=' . ( 1 === $source->type ? 'ran-booster-plugins' : 'ran-booster-themes' ) . '&package=' . rawurlencode( $source->package ) );
	}

	/** @param array<string, mixed> $row */
	public function render_source_row( array $row, string $target_element_id ): void {
		$row['target_element_id'] = $target_element_id;
		$admin_interaction        = $this->admin_interaction;
		require dirname( __DIR__ ) . '/views/source-row.php';
	}

	public function interaction_request( WpPusherPackage $source, string $operation ): AdminInteractionRequest {
		$identity_hash = substr( hash( 'sha256', $source->type . ':' . $source->package ), 0, 40 );
		return AdminInteractionRequest::transporter_migration_source_row(
			'wp-pusher:' . $operation,
			'wp-pusher:package-' . $identity_hash,
			$this->migration_url(),
			$this->error_region_id( $source )
		);
	}

	private function error_region_id( WpPusherPackage $source ): string {
		return $this->error_region_id_for_identity( $source->type, $source->package );
	}

	private function error_region_id_for_identity( int $type, string $package ): string {
		return 'ran-booster-wp-pusher-row-error-' . substr( hash( 'sha256', $type . ':' . $package ), 0, 32 );
	}

	private function migration_url(): string {
		return admin_url( 'admin.php?page=ran-booster&tab=portability#ran-booster-portability-wp-pusher' );
	}

	public function failure_message( Throwable $failure ): ?string {
		if ( $failure instanceof WpPusherSourceException ) {
			return $this->source_error_message( $failure );
		}
		if ( ! $failure instanceof RuntimeException ) {
			return null;
		}
		return in_array(
			$failure->getMessage(),
			array(
				'The WP Pusher package could not be checked.',
				'The WP Pusher package could not be adopted.',
				'The WP Pusher package is no longer available.',
				'Refresh the WP Pusher migration review.',
				'The WP Pusher package changed. Review it again.',
				'GitLab WP Pusher packages are not supported.',
				'Choose an existing Booster credential profile for this private repository.',
				'The Booster credential profile identifier is invalid.',
				'The WP Pusher plugin is not installed.',
				'The WP Pusher theme is not installed.',
			),
			true
		) ? $failure->getMessage() : null;
	}
}
