<?php

declare(strict_types=1);

namespace RAN\BoosterWpPusherMigrator;

use RAN\AddOn\Portability\PortabilityFacade;
use RAN\Admin\Interaction\AdminInteractionFacade;
use RAN\Admin\Interaction\TransporterRowAdminInteractionFacade;

/** Request-local lifecycle and exact Core facade composition root. */
final class Plugin {
	private const REQUIRED_PORTABILITY_API_VERSION       = 6;
	private const REQUIRED_ADMIN_INTERACTION_API_VERSION = 3;

	private ?PortabilityFacade $portability                 = null;
	private ?AdminInteractionFacade $admin_interaction      = null;
	private ?MigrationRequestController $request_controller = null;

	public function register(): void {
		add_action( 'ran_booster_portability_ready', array( $this, 'connect' ), 10, 1 );
		add_action( 'ran_booster_admin_interaction_ready', array( $this, 'capture_admin_interaction' ), 10, 1 );
		add_action( 'admin_notices', array( $this, 'render_compatibility_notice' ) );
	}

	public function connect( mixed $portability ): void {
		if ( null !== $this->portability
			|| ! defined( 'RAN_BOOSTER_PORTABILITY_API_VERSION' )
			|| self::REQUIRED_PORTABILITY_API_VERSION !== RAN_BOOSTER_PORTABILITY_API_VERSION
			|| self::REQUIRED_PORTABILITY_API_VERSION !== PortabilityFacade::API_VERSION
			|| ! $portability instanceof PortabilityFacade ) {
			return;
		}

		$this->portability = $portability;
		$this->compose();
	}

	public function capture_admin_interaction( mixed $facade ): void {
		if ( null !== $this->admin_interaction
			|| ! defined( 'RAN_BOOSTER_ADMIN_INTERACTION_API_VERSION' )
			|| self::REQUIRED_ADMIN_INTERACTION_API_VERSION !== constant( 'RAN_BOOSTER_ADMIN_INTERACTION_API_VERSION' )
			|| self::REQUIRED_ADMIN_INTERACTION_API_VERSION !== AdminInteractionFacade::API_VERSION
			|| ! interface_exists( TransporterRowAdminInteractionFacade::class )
			|| ! $facade instanceof AdminInteractionFacade
			|| ! $facade instanceof TransporterRowAdminInteractionFacade ) {
			return;
		}

		$this->admin_interaction = $facade;
		$this->compose();
	}

	public function render_compatibility_notice(): void {
		if ( null !== $this->request_controller || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		?>
		<div class="notice notice-error"><p><?php echo wp_kses( $this->compatibility_notice_html(), array( 'a' => array( 'href' => array() ) ) ); ?></p></div>
		<?php
	}

	private function compatibility_notice_html(): string {
		$booster_plugins_link = $this->notice_link(
			admin_url( 'plugins.php?s=' . rawurlencode( 'RAN Booster' ) ),
			__( 'Plugins', 'ran-booster-wp-pusher-migrator' )
		);

		if ( ! defined( 'RAN_BOOSTER_PORTABILITY_API_VERSION' )
			|| ( defined( 'RAN_BOOSTER_RUNTIME_MODE' ) && 'single_site_supported' !== constant( 'RAN_BOOSTER_RUNTIME_MODE' ) ) ) {
			return sprintf(
				/* translators: %s: link to the Plugins screen filtered to RAN Booster. */
				__( "RAN Booster Migrator for WP Pusher could not load because RAN Booster isn't running. Open %s to check RAN Booster.", 'ran-booster-wp-pusher-migrator' ),
				$booster_plugins_link
			);
		}

		$help_link = $this->notice_link(
			admin_url( 'admin.php?page=ran-booster&tab=documentation#ran-booster-fix-addon-paused' ),
			__( 'How to fix a paused add-on', 'ran-booster-wp-pusher-migrator' )
		);

		$newer_gates = array();
		$older_gates = array();

		$this->classify_api_gate(
			'Portability API',
			constant( 'RAN_BOOSTER_PORTABILITY_API_VERSION' ),
			self::REQUIRED_PORTABILITY_API_VERSION,
			$newer_gates,
			$older_gates
		);

		$interaction_version = defined( 'RAN_BOOSTER_ADMIN_INTERACTION_API_VERSION' )
			? constant( 'RAN_BOOSTER_ADMIN_INTERACTION_API_VERSION' )
			: null;
		$this->classify_api_gate(
			'Admin Interaction API',
			$interaction_version,
			self::REQUIRED_ADMIN_INTERACTION_API_VERSION,
			$newer_gates,
			$older_gates
		);

		if ( array() !== $newer_gates ) {
			if ( array() === $older_gates ) {
				return sprintf(
					/* translators: 1: mismatched API gate details, 2: link to Plugins filtered to RAN Booster Migrator for WP Pusher, 3: link to RAN Booster Documentation paused add-on help. */
					__( 'RAN Booster Migrator for WP Pusher needs an update to work with this RAN Booster release (%1$s). Open %2$s to update RAN Booster Migrator for WP Pusher. %3$s', 'ran-booster-wp-pusher-migrator' ),
					esc_html( implode( ', ', $newer_gates ) ),
					$this->notice_link(
						admin_url( 'plugins.php?s=' . rawurlencode( 'RAN Booster Migrator for WP Pusher' ) ),
						__( 'Plugins', 'ran-booster-wp-pusher-migrator' )
					),
					$help_link
				);
			}

			return sprintf(
				/* translators: 1: mismatched API gate details, 2: link to the Plugins screen filtered to RAN Booster, 3: link to RAN Booster Documentation paused add-on help. */
				__( 'RAN Booster Migrator for WP Pusher needs a compatible RAN Booster release before migration features can load (%1$s). Open %2$s to check RAN Booster. %3$s', 'ran-booster-wp-pusher-migrator' ),
				esc_html( implode( ', ', array_merge( $newer_gates, $older_gates ) ) ),
				$booster_plugins_link,
				$help_link
			);
		}

		if ( array() !== $older_gates ) {
			return sprintf(
				/* translators: 1: mismatched API gate details, 2: link to the Plugins screen filtered to RAN Booster, 3: link to RAN Booster Documentation paused add-on help. */
				__( 'RAN Booster needs an update to work with RAN Booster Migrator for WP Pusher (%1$s). Open %2$s to update RAN Booster. %3$s', 'ran-booster-wp-pusher-migrator' ),
				esc_html( implode( ', ', $older_gates ) ),
				$booster_plugins_link,
				$help_link
			);
		}

		return sprintf(
			/* translators: 1: link to the Plugins screen filtered to RAN Booster, 2: link to RAN Booster Documentation paused add-on help. */
			__( 'RAN Booster Migrator for WP Pusher needs a compatible RAN Booster release before migration features can load. Open %1$s to check RAN Booster. %2$s', 'ran-booster-wp-pusher-migrator' ),
			$booster_plugins_link,
			$help_link
		);
	}

	/**
	 * @param list<string> $newer_gates
	 * @param list<string> $older_gates
	 */
	private function classify_api_gate(
		string $gate_name,
		mixed $core_version,
		int $required_version,
		array &$newer_gates,
		array &$older_gates
	): void {
		if ( null === $core_version ) {
			$older_gates[] = sprintf(
				/* translators: 1: API gate name, 2: required API version number. */
				__( '%1$s missing; requires %2$d', 'ran-booster-wp-pusher-migrator' ),
				$gate_name,
				$required_version
			);

			return;
		}

		if ( ! is_int( $core_version ) || $required_version === $core_version ) {
			return;
		}

		$detail = sprintf(
			/* translators: 1: API gate name, 2: detected Core API version number, 3: required API version number. */
			__( '%1$s %2$d; requires %3$d', 'ran-booster-wp-pusher-migrator' ),
			$gate_name,
			$core_version,
			$required_version
		);

		if ( $core_version > $required_version ) {
			$newer_gates[] = $detail;
		} else {
			$older_gates[] = $detail;
		}
	}

	private function notice_link( string $url, string $label ): string {
		return sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $url ),
			esc_html( $label )
		);
	}

	private function compose(): void {
		if ( null !== $this->request_controller
			|| null === $this->portability
			|| ! $this->admin_interaction instanceof TransporterRowAdminInteractionFacade ) {
			return;
		}

		$source     = new WpPusherSource();
		$candidates = new CandidateFactory();
		$migration  = new MigrationService( $source, $candidates, $this->portability );
		$presenter  = new MigrationPresenter( $candidates, $this->admin_interaction, $this->portability );

		$this->request_controller = new MigrationRequestController(
			$migration,
			$source,
			$presenter,
			$this->admin_interaction
		);
		$this->request_controller->register();
	}
}
