<?php
/**
 * Module registry: manifests, compatibility, lifecycle and boot (ARCHITECTURE.md §5, MODULE-API.md §4-§5).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core;

use Dextora\Core\Log\Logger;
use Dextora\Core\Modules\Compatibility;
use Dextora\Core\Modules\ManifestValidator;
use Dextora\Core\Settings\Owner;

defined( 'ABSPATH' ) || exit;

/**
 * Accepts module manifests through dextora_register_module() and boots compatible modules.
 *
 * Lifecycle hooks (core API 1.0):
 * - dextora_module_registered( string $id, array $manifest )
 * - dextora_module_upgraded( string $id, string $old_version, string $new_version )
 * - dextora_module_booted( string $id )
 * - dextora_module_boot_failed( string $id, string $reason )
 * - dextora_module_enabled_changed( string $id, bool $enabled )
 */
final class ModuleRegistry {

	/**
	 * Manifest fields that every module must give (MODULE-API.md §4).
	 */
	public const REQUIRED_FIELDS = ManifestValidator::REQUIRED;

	/**
	 * Allowed module id format.
	 */
	public const ID_PATTERN = '/^[a-z0-9-]{2,32}$/D';

	/**
	 * Option with enabled flags and last known versions (autoload on, ARCHITECTURE.md §9).
	 */
	public const OPTION = 'dextora_modules';

	/**
	 * Status values.
	 */
	public const STATUS_REGISTERED        = 'registered';
	public const STATUS_ACTIVE            = 'active';
	public const STATUS_DISABLED          = 'disabled';
	public const STATUS_NEEDS_CORE_UPDATE = Compatibility::NEEDS_CORE_UPDATE;
	public const STATUS_INCOMPATIBLE_API  = Compatibility::INCOMPATIBLE_API;
	public const STATUS_REQUIRES_MISSING  = 'requires_missing';
	public const STATUS_ERROR             = 'error';

	/**
	 * Accepted manifests by module id.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $modules = array();

	/**
	 * Reason codes of rejected manifests by module id (or "" when the id is invalid).
	 *
	 * @var array<string, string>
	 */
	private array $rejected = array();

	/**
	 * Status per accepted module.
	 *
	 * @var array<string, string>
	 */
	private array $status = array();

	/**
	 * Detail per module status (for example the missing "requires" slugs).
	 *
	 * @var array<string, array<int, string>>
	 */
	private array $detail = array();

	/**
	 * Core API version.
	 *
	 * @var string
	 */
	private string $core_api;

	/**
	 * Core logger, or null in tests without a log.
	 *
	 * @var Logger|null
	 */
	private ?Logger $log;

	/**
	 * Version lookup for "requires".
	 *
	 * @var callable(string): ?string
	 */
	private $versions;

	/**
	 * Manifest validator.
	 *
	 * @var ManifestValidator
	 */
	private ManifestValidator $validator;

	/**
	 * Constructor.
	 *
	 * @param string                         $core_api     Core API version.
	 * @param string                         $core_version Core plugin version.
	 * @param Logger|null                    $log          Core logger.
	 * @param callable(string): ?string|null $versions     Version lookup for "requires".
	 */
	public function __construct( string $core_api = '1.0', string $core_version = '0.0.0', ?Logger $log = null, ?callable $versions = null ) {
		$this->core_api  = $core_api;
		$this->log       = $log;
		$this->validator = new ManifestValidator();
		$this->versions  = $versions ?? static function ( string $slug ) use ( $core_version ): ?string {
			return Compatibility::installed_version( $slug, $core_version );
		};
	}

	/**
	 * Sets the core logger (the log service needs the registry first).
	 *
	 * @param Logger $log Core logger.
	 */
	public function set_logger( Logger $log ): void {
		$this->log = $log;
	}

	/**
	 * Registers a module manifest.
	 *
	 * @param array<string, mixed> $manifest Module manifest.
	 * @return bool True when the manifest is accepted.
	 */
	public function register( array $manifest ): bool {
		$id     = isset( $manifest['id'] ) && is_string( $manifest['id'] ) ? $manifest['id'] : '';
		$result = $this->validator->validate( $manifest );

		if ( is_string( $result ) ) {
			$key                    = 'invalid_id' === $result ? '' : $id;
			$this->rejected[ $key ] = $result;
			$this->log_line(
				Logger::ERROR,
				'core.module.rejected',
				array(
					'module' => $id,
					'reason' => $result,
				)
			);
			return false;
		}

		if ( isset( $this->modules[ $id ] ) ) {
			// The first module keeps its id, screen and settings (AC-CORE-13).
			$this->rejected[ $id ] = 'duplicate_id';
			$this->log_line(
				Logger::ERROR,
				'core.module.rejected',
				array(
					'module' => $id,
					'reason' => 'duplicate_id',
				)
			);
			return false;
		}

		foreach ( $this->validator->dropped() as $field => $reason ) {
			$this->log_line(
				Logger::WARNING,
				'core.module.field_dropped',
				array(
					'module' => $id,
					'field'  => $field,
					'reason' => $reason,
				)
			);
		}

		$this->modules[ $id ] = $result;
		$this->status[ $id ]  = self::STATUS_REGISTERED;
		unset( $this->rejected[ $id ] );

		do_action( 'dextora_module_registered', $id, $result );

		return true;
	}

	/**
	 * Boots every accepted module that is enabled and compatible. Runs once per request.
	 *
	 * A module that throws in boot() or upgrade() gets the status "error"; the other modules
	 * keep their function (SR-CORE-14, AC-CORE-17).
	 */
	public function boot_all(): void {
		$state   = $this->state();
		$changed = false;

		foreach ( $this->modules as $id => $manifest ) {
			if ( self::STATUS_REGISTERED !== $this->status[ $id ] ) {
				continue;
			}

			$api = Compatibility::core_api( $this->core_api, (string) $manifest['core_api'] );
			if ( Compatibility::OK !== $api ) {
				$this->status[ $id ] = $api;
				continue;
			}

			$requires = is_array( $manifest['requires'] ?? null ) ? $manifest['requires'] : array();
			$missing  = Compatibility::missing( $requires, $this->versions );
			if ( array() !== $missing ) {
				$this->status[ $id ] = self::STATUS_REQUIRES_MISSING;
				$this->detail[ $id ] = $missing;
				continue;
			}

			if ( false === ( $state[ $id ]['enabled'] ?? true ) ) {
				$this->status[ $id ] = self::STATUS_DISABLED;
				continue;
			}

			$version = (string) $manifest['version'];
			$stored  = (string) ( $state[ $id ]['version'] ?? '' );

			try {
				if ( $stored !== $version ) {
					if ( isset( $manifest['upgrade'] ) && is_callable( $manifest['upgrade'] ) ) {
						call_user_func( $manifest['upgrade'], $stored, $version );
					}
					$state[ $id ] = array(
						'enabled' => true,
						'version' => $version,
					);
					$changed      = true;
					do_action( 'dextora_module_upgraded', $id, $stored, $version );
				}

				call_user_func( $manifest['boot'] );
				$this->status[ $id ] = self::STATUS_ACTIVE;
				do_action( 'dextora_module_booted', $id );
			} catch ( \Throwable $e ) {
				$this->status[ $id ] = self::STATUS_ERROR;
				$this->log_line(
					Logger::ERROR,
					'core.module.boot_failed',
					array(
						'module'    => $id,
						'exception' => get_class( $e ),
						'message'   => $e->getMessage(),
						'where'     => basename( $e->getFile() ) . ':' . $e->getLine(),
					)
				);
				do_action( 'dextora_module_boot_failed', $id, 'exception' );
			}
		}

		if ( $changed ) {
			$this->save_state( $state );
		}
	}

	/**
	 * Turns a module on or off. Takes effect on the next request.
	 *
	 * @param string $id      Module id.
	 * @param bool   $enabled New flag.
	 */
	public function set_enabled( string $id, bool $enabled ): bool {
		if ( ! isset( $this->modules[ $id ] ) ) {
			return false;
		}

		$state = $this->state();
		$was   = $state[ $id ]['enabled'] ?? true;

		$state[ $id ] = array(
			'enabled' => $enabled,
			'version' => (string) ( $state[ $id ]['version'] ?? '' ),
		);
		$this->save_state( $state );

		if ( $was !== $enabled ) {
			$this->log_line(
				Logger::INFO,
				$enabled ? 'core.module.enabled' : 'core.module.disabled',
				array(
					'module'  => $id,
					'user_id' => get_current_user_id(),
				)
			);
			do_action( 'dextora_module_enabled_changed', $id, $enabled );
		}

		return true;
	}

	/**
	 * Returns one manifest.
	 *
	 * @param string $id Module id.
	 * @return array<string, mixed>|null
	 */
	public function get( string $id ): ?array {
		return $this->modules[ $id ] ?? null;
	}

	/**
	 * Returns all accepted manifests.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * Returns the reason codes of rejected manifests.
	 *
	 * @return array<string, string>
	 */
	public function rejected(): array {
		return $this->rejected;
	}

	/**
	 * Status of a module, or null when it is not registered.
	 *
	 * @param string $id Module id.
	 */
	public function status( string $id ): ?string {
		return $this->status[ $id ] ?? null;
	}

	/**
	 * Detail of the status (missing "requires" slugs).
	 *
	 * @param string $id Module id.
	 * @return array<int, string>
	 */
	public function detail( string $id ): array {
		return $this->detail[ $id ] ?? array();
	}

	/**
	 * Module ids that registered with a plugin file.
	 *
	 * @param string $plugin_file Plugin basename.
	 */
	public function id_for_plugin_file( string $plugin_file ): ?string {
		foreach ( $this->modules as $id => $manifest ) {
			if ( $manifest['plugin_file'] === $plugin_file ) {
				return $id;
			}
		}

		return null;
	}

	/**
	 * Display name of a module as plain text (lazy translation, ADR 0013).
	 *
	 * @param string $id Module id.
	 */
	public function name( string $id ): string {
		$manifest = $this->modules[ $id ] ?? null;

		return null === $manifest ? $id : $this->owner_from( $id, $manifest )->name();
	}

	/**
	 * Settings owner of a module, or null when it is not registered.
	 *
	 * @param string $id Module id.
	 */
	public function owner( string $id ): ?Owner {
		$manifest = $this->modules[ $id ] ?? null;

		return null === $manifest ? null : $this->owner_from( $id, $manifest );
	}

	/**
	 * Stored state: enabled flag and last known version per module.
	 *
	 * @return array<string, array{enabled: bool, version: string}>
	 */
	public function state(): array {
		$raw = get_option( self::OPTION, array() );
		$out = array();

		if ( is_array( $raw ) ) {
			foreach ( $raw as $id => $row ) {
				if ( is_string( $id ) && is_array( $row ) ) {
					$out[ $id ] = array(
						'enabled' => ! isset( $row['enabled'] ) || true === $row['enabled'],
						'version' => isset( $row['version'] ) && is_string( $row['version'] ) ? $row['version'] : '',
					);
				}
			}
		}

		return $out;
	}

	/**
	 * Builds the settings owner from a manifest.
	 *
	 * @param string               $id       Module id.
	 * @param array<string, mixed> $manifest Manifest.
	 */
	private function owner_from( string $id, array $manifest ): Owner {
		$settings = isset( $manifest['settings'] ) && is_callable( $manifest['settings'] ) ? $manifest['settings'] : null;
		$secrets  = isset( $manifest['secrets'] ) && is_array( $manifest['secrets'] ) ? array_values( array_filter( $manifest['secrets'], 'is_string' ) ) : array();
		$name     = is_string( $manifest['name'] ) || is_callable( $manifest['name'] ) ? $manifest['name'] : $id;

		return new Owner( $id, $name, (string) $manifest['capability'], $settings, $secrets );
	}

	/**
	 * Writes the state option (autoload on: the only autoloaded core option).
	 *
	 * @param array<string, array{enabled: bool, version: string}> $state State.
	 */
	private function save_state( array $state ): void {
		update_option( self::OPTION, $state, true );
	}

	/**
	 * Writes a core log line when a logger is set.
	 *
	 * @param string               $level   Level.
	 * @param string               $code    Code.
	 * @param array<string, mixed> $context Context.
	 */
	private function log_line( string $level, string $code, array $context ): void {
		if ( null !== $this->log ) {
			$this->log->log( $level, $code, 'Module registry event.', $context );
		}
	}
}
