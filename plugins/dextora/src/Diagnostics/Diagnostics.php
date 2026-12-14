<?php
/**
 * Diagnostics runner: core and module checks (ARCHITECTURE.md §11, MODULE-API.md §10).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Diagnostics;

use Dextora\Core\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Collects the checks and runs them. Remote checks run only on an explicit request (SR-CORE-24).
 */
final class Diagnostics {

	/**
	 * Core plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Core plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Core checks plus the checks of every registered module.
	 *
	 * @return array<int, Check>
	 */
	public function checks(): array {
		$checks = ( new CoreChecks( $this->plugin ) )->all();

		foreach ( $this->plugin->modules()->all() as $id => $manifest ) {
			if ( ! isset( $manifest['diagnostics'] ) || ! is_callable( $manifest['diagnostics'] ) ) {
				continue;
			}

			foreach ( $this->module_checks( (string) $id, $manifest['diagnostics'] ) as $check ) {
				$checks[] = $check;
			}
		}

		return $checks;
	}

	/**
	 * Runs the local checks, and the remote checks only when $remote is true.
	 *
	 * @param bool $remote Run the remote checks too ("Run remote checks" click).
	 * @return array<int, array{id: string, label: string, status: string, text: string, fix_url: string, remote: bool}>
	 */
	public function run( bool $remote = false ): array {
		$results = array();

		foreach ( $this->checks() as $check ) {
			if ( $check->is_remote() && ! $remote ) {
				continue;
			}
			$results[] = $check->run();
		}

		return $results;
	}

	/**
	 * Checks of one module. A broken diagnostics callable becomes one failing check.
	 *
	 * @param string   $id       Module id.
	 * @param callable $source   Manifest "diagnostics" callable.
	 * @return array<int, Check>
	 */
	private function module_checks( string $id, callable $source ): array {
		try {
			$list = call_user_func( $source );
		} catch ( \Throwable $e ) {
			$list = null;
		}

		$valid = is_array( $list );
		$out   = array();

		if ( $valid ) {
			foreach ( $list as $check ) {
				if ( ! $check instanceof Check || 1 !== preg_match( Check::ID_PATTERN, $check->id() ) ) {
					$valid = false;
					break;
				}
				$out[] = $check->with_id( $id . '.' . $check->id() );
			}
		}

		if ( $valid ) {
			return $out;
		}

		return array(
			new Check(
				$id . '.diagnostics',
				/* translators: %s: module id. */
				(string) sprintf( __( 'Diagnostics of module %s', 'dextora' ), $id ),
				static function (): array {
					return array(
						'status' => Check::FAIL,
						'text'   => __( 'The module diagnostics could not run.', 'dextora' ),
					);
				}
			),
		);
	}
}
