<?php
/**
 * Owner of a settings schema: a module or the core (MODULE-API.md §6).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the id, name, capability and schema source of one settings owner.
 *
 * Capabilities come only from manifests or the core, never from a setting (threat model 1-E).
 */
final class Owner {

	/**
	 * Module id, or "core".
	 *
	 * @var string
	 */
	private string $id;

	/**
	 * Display name or a callable that returns it (lazy translation, ADR 0013).
	 *
	 * @var string|callable
	 */
	private $name;

	/**
	 * Capability of the owner screens.
	 *
	 * @var string
	 */
	private string $capability;

	/**
	 * Schema source.
	 *
	 * @var callable|null
	 */
	private $schema_source;

	/**
	 * Field ids stored as secrets.
	 *
	 * @var array<int, string>
	 */
	private array $secret_keys;

	/**
	 * Built schema.
	 *
	 * @var Schema|null
	 */
	private ?Schema $schema = null;

	/**
	 * Reason code when the schema is not valid.
	 *
	 * @var string
	 */
	private string $schema_error = '';

	/**
	 * Constructor.
	 *
	 * @param string             $id            Module id or "core".
	 * @param string|callable    $name          Name or a callable that returns it.
	 * @param string             $capability    Capability.
	 * @param callable|null      $schema_source Callable that returns the raw schema.
	 * @param array<int, string> $secret_keys   Field ids stored as secrets.
	 */
	public function __construct( string $id, $name, string $capability, ?callable $schema_source, array $secret_keys = array() ) {
		$this->id            = $id;
		$this->name          = $name;
		$this->capability    = $capability;
		$this->schema_source = $schema_source;
		$this->secret_keys   = $secret_keys;
	}

	/**
	 * Id.
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * Display name as plain text.
	 */
	public function name(): string {
		$name = $this->name;

		if ( is_callable( $name ) ) {
			try {
				$name = call_user_func( $name );
			} catch ( \Throwable $e ) {
				$name = $this->id;
			}
		}

		return is_string( $name ) && '' !== $name ? wp_strip_all_tags( $name ) : $this->id;
	}

	/**
	 * Capability.
	 */
	public function capability(): string {
		return $this->capability;
	}

	/**
	 * Field ids stored as secrets.
	 *
	 * @return array<int, string>
	 */
	public function secret_keys(): array {
		return $this->secret_keys;
	}

	/**
	 * Builds the schema once. Null when the owner has no schema or it is not valid.
	 */
	public function schema(): ?Schema {
		if ( null !== $this->schema || '' !== $this->schema_error ) {
			return $this->schema;
		}

		if ( null === $this->schema_source ) {
			$this->schema_error = 'no_schema';
			return null;
		}

		try {
			$raw = call_user_func( $this->schema_source );
		} catch ( \Throwable $e ) {
			$this->schema_error = 'schema.exception';
			return null;
		}

		if ( ! is_array( $raw ) ) {
			$this->schema_error = 'schema.type';
			return null;
		}

		try {
			$this->schema = Schema::from_array( $raw, $this->capability, $this->secret_keys );
		} catch ( \InvalidArgumentException $e ) {
			$this->schema_error = $e->getMessage();
		}

		return $this->schema;
	}

	/**
	 * Reason code when schema() returned null.
	 */
	public function schema_error(): string {
		return $this->schema_error;
	}
}
