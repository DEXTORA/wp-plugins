<?php
/**
 * One diagnostic check (MODULE-API.md §10).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Diagnostics;

defined( 'ABSPATH' ) || exit;

/**
 * A read-only check that returns pass, warn or fail, a short text and an optional fix link.
 *
 * Public API for modules: new \Dextora\Core\Diagnostics\Check( $id, $label, $run, $remote, $fix_url ).
 */
final class Check {

	public const PASS = 'pass';
	public const WARN = 'warn';
	public const FAIL = 'fail';

	/**
	 * Allowed statuses.
	 */
	public const STATUSES = array( self::PASS, self::WARN, self::FAIL );

	/**
	 * Allowed id format (module checks get the prefix "<module id>.").
	 */
	public const ID_PATTERN = '/^[a-z0-9_.\-]{1,96}$/';

	/**
	 * Check id.
	 *
	 * @var string
	 */
	private string $id;

	/**
	 * Label for people.
	 *
	 * @var string
	 */
	private string $label;

	/**
	 * Callable that runs the check.
	 *
	 * @var callable
	 */
	private $run;

	/**
	 * True when the check calls an external service (runs only on "Run remote checks").
	 *
	 * @var bool
	 */
	private bool $remote;

	/**
	 * Default fix link.
	 *
	 * @var string
	 */
	private string $fix_url;

	/**
	 * Constructor.
	 *
	 * @param string   $id      Check id.
	 * @param string   $label   Label.
	 * @param callable $run     Returns 'pass'|'warn'|'fail' or array{status, text?, fix_url?}.
	 * @param bool     $remote  True when the check calls an external service.
	 * @param string   $fix_url Fix link (https or admin URL).
	 */
	public function __construct( string $id, string $label, callable $run, bool $remote = false, string $fix_url = '' ) {
		$this->id      = $id;
		$this->label   = $label;
		$this->run     = $run;
		$this->remote  = $remote;
		$this->fix_url = $fix_url;
	}

	/**
	 * Check id.
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * Label.
	 */
	public function label(): string {
		return $this->label;
	}

	/**
	 * True when the check calls an external service.
	 */
	public function is_remote(): bool {
		return $this->remote;
	}

	/**
	 * Returns a copy with another id (module checks get a prefix).
	 *
	 * @param string $id New id.
	 */
	public function with_id( string $id ): self {
		$copy     = clone $this;
		$copy->id = $id;

		return $copy;
	}

	/**
	 * Runs the check. Never throws.
	 *
	 * @return array{id: string, label: string, status: string, text: string, fix_url: string, remote: bool}
	 */
	public function run(): array {
		$status  = self::FAIL;
		$text    = '';
		$fix_url = $this->fix_url;

		try {
			$result = call_user_func( $this->run );

			if ( is_string( $result ) && in_array( $result, self::STATUSES, true ) ) {
				$status = $result;
			} elseif ( is_array( $result ) && isset( $result['status'] ) && is_string( $result['status'] ) && in_array( $result['status'], self::STATUSES, true ) ) {
				$status = $result['status'];
				$text   = isset( $result['text'] ) && is_string( $result['text'] ) ? $result['text'] : '';
				if ( isset( $result['fix_url'] ) && is_string( $result['fix_url'] ) ) {
					$fix_url = $result['fix_url'];
				}
			} else {
				$text = __( 'The check gave no valid result.', 'dextora' );
			}
		} catch ( \Throwable $e ) {
			$status = self::FAIL;
			$text   = __( 'The check could not run. See the log for details.', 'dextora' );
		}

		return array(
			'id'      => $this->id,
			'label'   => wp_strip_all_tags( $this->label ),
			'status'  => $status,
			'text'    => wp_strip_all_tags( $text ),
			'fix_url' => self::clean_url( $fix_url ),
			'remote'  => $this->remote,
		);
	}

	/**
	 * Keeps only https URLs and URLs of this wp-admin.
	 *
	 * @param string $url URL.
	 */
	public static function clean_url( string $url ): string {
		if ( '' === $url ) {
			return '';
		}

		$clean = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( '' === $clean ) {
			return '';
		}

		if ( 0 === strpos( $clean, 'https://' ) ) {
			return $clean;
		}

		$admin = admin_url();

		return ( '' !== $admin && 0 === strpos( $clean, $admin ) ) ? $clean : '';
	}
}
