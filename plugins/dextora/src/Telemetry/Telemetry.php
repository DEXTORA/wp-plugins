<?php
/**
 * Opt-in anonymous telemetry (TELEMETRY.md, ADR 0007).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Telemetry;

use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Repository;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Support\Errors;

defined( 'ABSPATH' ) || exit;

/**
 * Consent state, weekly schedule and the send of the anonymous payload.
 *
 * The build switch BUILD_ENABLED stays false until the plugins privacy policy and the
 * receiving endpoint exist (ROADMAP phase 1 exit criterion 4, ADR 0009 C2, SR-CORE-25).
 * While it is false, the code makes no request and stores no consent.
 *
 * @security-critical
 */
final class Telemetry {

	/**
	 * Weekly WP-Cron hook.
	 */
	public const HOOK = 'dextora_telemetry_send';

	/**
	 * Consent state option (autoload off).
	 */
	public const OPTION = 'dextora_telemetry';

	/**
	 * Option with the exact last sent payload (autoload off, SR-CORE-43).
	 */
	public const REPORT_OPTION = 'dextora_telemetry_last_report';

	/**
	 * Hard switch of this build. Do not change it before the owner confirms the privacy policy
	 * and the endpoint (TELEMETRY.md §5).
	 */
	public const BUILD_ENABLED = false;

	/**
	 * Receiving endpoint (HTTPS). Empty until the owner decides it (TELEMETRY.md §4).
	 */
	public const ENDPOINT = '';

	/**
	 * Request timeout in seconds (TELEMETRY.md §4).
	 */
	public const TIMEOUT = 5;

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	private ModuleRegistry $modules;

	/**
	 * Log table access.
	 *
	 * @var Repository
	 */
	private Repository $log_repository;

	/**
	 * Core logger.
	 *
	 * @var Logger
	 */
	private Logger $log;

	/**
	 * Core plugin version.
	 *
	 * @var string
	 */
	private string $core_version;

	/**
	 * Build switch.
	 *
	 * @var bool
	 */
	private bool $build_enabled;

	/**
	 * Endpoint URL.
	 *
	 * @var string
	 */
	private string $endpoint;

	/**
	 * Constructor.
	 *
	 * @param ModuleRegistry $modules        Module registry.
	 * @param Repository     $log_repository Log table access (error counts).
	 * @param Logger         $log            Core logger.
	 * @param string         $core_version   Core plugin version.
	 * @param bool           $build_enabled  Build switch (Telemetry::BUILD_ENABLED in production).
	 * @param string         $endpoint       Endpoint (Telemetry::ENDPOINT in production).
	 */
	public function __construct( ModuleRegistry $modules, Repository $log_repository, Logger $log, string $core_version, bool $build_enabled, string $endpoint ) {
		$this->modules        = $modules;
		$this->log_repository = $log_repository;
		$this->log            = $log;
		$this->core_version   = $core_version;
		$this->build_enabled  = $build_enabled;
		$this->endpoint       = $endpoint;
	}

	/**
	 * Tells whether this build can send at all: switch on and an HTTPS endpoint.
	 */
	public function available(): bool {
		if ( ! $this->build_enabled || 0 !== strpos( $this->endpoint, 'https://' ) ) {
			return false;
		}

		$host = wp_parse_url( $this->endpoint, PHP_URL_HOST );

		return is_string( $host ) && '' !== $host;
	}

	/**
	 * Tells whether telemetry sends: available, consent given, not forced off by the host.
	 *
	 * The filter "dextora_telemetry_enabled" can only force off; any value other than false
	 * is ignored (SR-CORE-27).
	 */
	public function is_active(): bool {
		if ( ! $this->available() || true !== $this->state()['enabled'] ) {
			return false;
		}

		return false !== apply_filters( 'dextora_telemetry_enabled', true );
	}

	/**
	 * Stored consent state. consent_by stays local and is never sent.
	 *
	 * @return array{enabled: bool, consent_at: string, consent_by: int, site_id: string, last_sent_at: string}
	 */
	public function state(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();

		$text = static function ( string $key ) use ( $raw ): string {
			return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? $raw[ $key ] : '';
		};

		return array(
			'enabled'      => isset( $raw['enabled'] ) && true === $raw['enabled'],
			'consent_at'   => $text( 'consent_at' ),
			'consent_by'   => isset( $raw['consent_by'] ) && is_int( $raw['consent_by'] ) ? $raw['consent_by'] : 0,
			'site_id'      => $text( 'site_id' ),
			'last_sent_at' => $text( 'last_sent_at' ),
		);
	}

	/**
	 * Explicit "Allow". While telemetry is not available, nothing is stored.
	 *
	 * @param int $user_id User who clicked "Allow".
	 * @return true|\WP_Error
	 */
	public function allow( int $user_id ) {
		if ( ! $this->available() ) {
			return Errors::make(
				'dextora_telemetry_unavailable',
				__( 'Usage data sharing is not available in this version.', 'dextora' ),
				409
			);
		}

		$state               = $this->state();
		$state['enabled']    = true;
		$state['consent_at'] = gmdate( 'Y-m-d H:i:s' );
		$state['consent_by'] = $user_id;
		$state['site_id']    = wp_generate_uuid4();
		$this->save( $state );

		$this->log_consent( $user_id, 'allow' );
		$this->sync_schedule();

		return true;
	}

	/**
	 * "No, thanks" or opt-out. The event is removed at once; a new opt-in makes a new site id.
	 *
	 * @param int $user_id User who clicked.
	 */
	public function deny( int $user_id ): void {
		$state               = $this->state();
		$state['enabled']    = false;
		$state['site_id']    = '';
		$state['consent_at'] = gmdate( 'Y-m-d H:i:s' );
		$state['consent_by'] = $user_id;
		$this->save( $state );

		wp_clear_scheduled_hook( self::HOOK );
		$this->log_consent( $user_id, 'deny' );
	}

	/**
	 * Keeps the weekly event only while telemetry is active. Makes no request.
	 */
	public function sync_schedule(): void {
		$scheduled = false !== wp_next_scheduled( self::HOOK );

		if ( $this->is_active() ) {
			if ( ! $scheduled ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::HOOK );
			}
			return;
		}

		if ( $scheduled ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Weekly cron callback: one fire-and-forget POST, no retries (TELEMETRY.md §4, SR-CORE-44).
	 */
	public function send(): bool {
		if ( ! $this->is_active() ) {
			wp_clear_scheduled_hook( self::HOOK );
			return false;
		}

		$state = $this->state();
		if ( '' === $state['site_id'] ) {
			return false;
		}

		$payload = ( new PayloadBuilder( $this->modules, $this->log_repository, $this->core_version ) )->build( $state['site_id'] );
		$json    = PayloadBuilder::encode( $payload );
		if ( null === $json ) {
			return false;
		}

		wp_safe_remote_post( $this->endpoint, $this->request_args( $json ) );

		$state['last_sent_at'] = gmdate( 'Y-m-d H:i:s' );
		$this->save( $state );
		update_option( self::REPORT_OPTION, $json, false );

		return true;
	}

	/**
	 * Arguments of the POST request. The user agent has no site URL.
	 *
	 * @param string $json JSON body.
	 * @return array{timeout: int, blocking: bool, redirection: int, headers: array<string, string>, user-agent: string, body: string}
	 */
	public function request_args( string $json ): array {
		return array(
			'timeout'     => self::TIMEOUT,
			'blocking'    => false,
			'redirection' => 0,
			'headers'     => array( 'Content-Type' => 'application/json' ),
			'user-agent'  => 'DEXTORA/' . $this->core_version,
			'body'        => $json,
		);
	}

	/**
	 * The exact last sent payload, or null (SR-CORE-43).
	 */
	public function last_payload(): ?string {
		$value = get_option( self::REPORT_OPTION, null );

		return is_string( $value ) ? $value : null;
	}

	/**
	 * Stores the consent state (autoload off).
	 *
	 * @param array{enabled: bool, consent_at: string, consent_by: int, site_id: string, last_sent_at: string} $state State.
	 */
	private function save( array $state ): void {
		update_option( self::OPTION, $state, false );
	}

	/**
	 * Log line for a consent change (SR-CORE-06).
	 *
	 * @param int    $user_id User id.
	 * @param string $choice  "allow" or "deny".
	 */
	private function log_consent( int $user_id, string $choice ): void {
		$this->log->info(
			'core.telemetry.consent',
			'Telemetry consent changed.',
			array(
				'user_id' => $user_id,
				'choice'  => $choice,
			)
		);
	}
}
