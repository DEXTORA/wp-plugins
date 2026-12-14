<?php
/**
 * Core settings: log retention, debug mode, data on uninstall (UI.md §3 "Settings (core)").
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

use Dextora\Core\Support\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Schema and typed getters of the core settings (option dextora_core_settings).
 */
final class CoreSettings {

	/**
	 * Option with the UTC timestamp when debug mode ends (autoload off).
	 */
	public const DEBUG_UNTIL_OPTION = 'dextora_debug_until';

	/**
	 * Debug mode switches itself off after this time (ARCHITECTURE.md §10).
	 */
	public const DEBUG_SECONDS = DAY_IN_SECONDS;

	/**
	 * Settings owner of the core.
	 *
	 * @var Owner
	 */
	private Owner $owner;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->owner = new Owner(
			Ids::CORE,
			static function (): string {
				return 'DEXTORA';
			},
			'manage_options',
			array( self::class, 'schema' )
		);
	}

	/**
	 * Settings owner.
	 */
	public function owner(): Owner {
		return $this->owner;
	}

	/**
	 * Schema of the core settings. Called after init only (I18N.md rule 4).
	 *
	 * @return array<string, mixed>
	 */
	public static function schema(): array {
		return array(
			'sections' => array(
				array(
					'id'     => 'log',
					'title'  => __( 'Event log', 'dextora' ),
					'fields' => array(
						array(
							'id'      => 'log_retention_days',
							'type'    => 'number',
							'label'   => __( 'Keep log lines for (days)', 'dextora' ),
							'help'    => __( 'From 7 to 90 days.', 'dextora' ),
							'default' => 30,
							'min'     => 7,
							'max'     => 90,
						),
						array(
							'id'      => 'debug',
							'type'    => 'toggle',
							'label'   => __( 'Debug mode', 'dextora' ),
							'help'    => __( 'Writes debug lines. Switches itself off after 24 hours.', 'dextora' ),
							'default' => false,
						),
					),
				),
				array(
					'id'     => 'data',
					'title'  => __( 'Data', 'dextora' ),
					'fields' => array(
						array(
							'id'      => 'delete_data_on_uninstall',
							'type'    => 'toggle',
							'label'   => __( 'Delete data on uninstall', 'dextora' ),
							'help'    => __( 'When on, uninstall also deletes the event log table. When off, the log table is kept.', 'dextora' ),
							'default' => false,
						),
					),
				),
			),
		);
	}

	/**
	 * Log retention in days, 7-90.
	 */
	public function retention_days(): int {
		$value = $this->raw( 'log_retention_days' );

		return is_int( $value ) ? max( 7, min( 90, $value ) ) : 30;
	}

	/**
	 * Tells whether the uninstall drops the log table.
	 */
	public function delete_data_on_uninstall(): bool {
		return true === $this->raw( 'delete_data_on_uninstall' );
	}

	/**
	 * Tells whether debug mode is on and not expired.
	 */
	public function debug_active(): bool {
		if ( true !== $this->raw( 'debug' ) ) {
			return false;
		}

		$until = get_option( self::DEBUG_UNTIL_OPTION, 0 );

		return is_numeric( $until ) && (int) $until > time();
	}

	/**
	 * Hook "dextora_settings_saved": starts or stops the debug timer.
	 *
	 * @param string               $owner_id Owner id.
	 * @param array<string, mixed> $values   New values.
	 * @param array<string, mixed> $old      Old values.
	 */
	public function on_saved( string $owner_id, array $values, array $old ): void {
		if ( Ids::CORE !== $owner_id || ( $values['debug'] ?? false ) === ( $old['debug'] ?? false ) ) {
			return;
		}

		if ( true === ( $values['debug'] ?? false ) ) {
			update_option( self::DEBUG_UNTIL_OPTION, time() + self::DEBUG_SECONDS, false );
		} else {
			delete_option( self::DEBUG_UNTIL_OPTION );
		}
	}

	/**
	 * Raw stored value without the schema (no translation call, safe before init).
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	private function raw( string $key ) {
		$stored = get_option( Ids::settings_option( Ids::CORE ), array() );

		return is_array( $stored ) && array_key_exists( $key, $stored ) ? $stored[ $key ] : null;
	}
}
