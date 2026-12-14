<?php
/**
 * Event log service of one module (MODULE-API.md §8, ARCHITECTURE.md §10).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Log;

use Dextora\Core\Support\RequestId;

defined( 'ABSPATH' ) || exit;

/**
 * Writes redacted log lines for one module id.
 *
 * The module id comes from the instance, never from the call (SR-CORE-41).
 *
 * @security-critical
 */
final class Logger {

	public const DEBUG   = 'debug';
	public const INFO    = 'info';
	public const WARNING = 'warning';
	public const ERROR   = 'error';

	/**
	 * Allowed levels.
	 */
	public const LEVELS = array( self::DEBUG, self::INFO, self::WARNING, self::ERROR );

	/**
	 * Allowed code format.
	 */
	public const CODE_PATTERN = '/^[a-z0-9_.\-]{1,64}$/D';

	/**
	 * Seconds for the throttle of public events (threat model 6-D).
	 */
	public const THROTTLE_SECONDS = 60;

	/**
	 * Module id.
	 *
	 * @var string
	 */
	private string $module;

	/**
	 * Log table access.
	 *
	 * @var Repository
	 */
	private Repository $repository;

	/**
	 * Redactor.
	 *
	 * @var Redactor
	 */
	private Redactor $redactor;

	/**
	 * Tells whether debug lines are written.
	 *
	 * @var callable(): bool
	 */
	private $debug_enabled;

	/**
	 * Constructor.
	 *
	 * @param string           $module        Module id.
	 * @param Repository       $repository    Log table access.
	 * @param Redactor         $redactor      Redactor.
	 * @param callable(): bool $debug_enabled Debug mode check.
	 */
	public function __construct( string $module, Repository $repository, Redactor $redactor, callable $debug_enabled ) {
		$this->module        = $module;
		$this->repository    = $repository;
		$this->redactor      = $redactor;
		$this->debug_enabled = $debug_enabled;
	}

	/**
	 * Module id of this logger.
	 */
	public function module(): string {
		return $this->module;
	}

	/**
	 * Writes a debug line (only in debug mode).
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public function debug( string $code, string $message, array $context = array() ): int {
		return $this->log( self::DEBUG, $code, $message, $context );
	}

	/**
	 * Writes an info line.
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public function info( string $code, string $message, array $context = array() ): int {
		return $this->log( self::INFO, $code, $message, $context );
	}

	/**
	 * Writes a warning line.
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public function warning( string $code, string $message, array $context = array() ): int {
		return $this->log( self::WARNING, $code, $message, $context );
	}

	/**
	 * Writes an error line.
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public function error( string $code, string $message, array $context = array() ): int {
		return $this->log( self::ERROR, $code, $message, $context );
	}

	/**
	 * Writes a line for an event that anonymous visitors can cause (callbacks, public forms).
	 * One line per IP, module and code per minute (threat model 6-D, SR-CORE-21).
	 *
	 * @param string       $level   Level.
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 * @param string       $ip      Client IP (REMOTE_ADDR, SR-CORE-34).
	 * @return int Row id, or 0 when throttled or not written.
	 */
	public function public_event( string $level, string $code, string $message, array $context, string $ip ): int {
		$key = 'dextora_lt_' . md5( $ip . '|' . $this->module . '|' . $code );

		if ( false !== get_transient( $key ) ) {
			return 0;
		}

		set_transient( $key, 1, self::THROTTLE_SECONDS );

		return $this->log( $level, $code, $message, $context );
	}

	/**
	 * Writes a line. Never throws: a failed log write must not break a request.
	 *
	 * @param string       $level   Level.
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context; the key "order_id" goes to its own column.
	 * @return int Row id, or 0 when nothing was written.
	 */
	public function log( string $level, string $code, string $message, array $context = array() ): int {
		if ( ! in_array( $level, self::LEVELS, true ) ) {
			$level = self::ERROR;
		}

		if ( self::DEBUG === $level && ! ( $this->debug_enabled )() ) {
			return 0;
		}

		if ( 1 !== preg_match( self::CODE_PATTERN, $code ) ) {
			$code = 'invalid_code';
		}

		$order_id = 0;
		if ( isset( $context['order_id'] ) && is_int( $context['order_id'] ) && $context['order_id'] > 0 ) {
			$order_id = $context['order_id'];
			unset( $context['order_id'] );
		}

		$clean_message = $this->redactor->message( $message );
		$clean_context = $this->redactor->context( $context );
		$request_id    = RequestId::get();

		try {
			$id = $this->repository->insert(
				array(
					'created_at' => gmdate( 'Y-m-d H:i:s' ),
					'level'      => $level,
					'module'     => $this->module,
					'code'       => $code,
					'message'    => $clean_message,
					'context'    => $this->redactor->encode( $clean_context ),
					'order_id'   => $order_id,
					'request_id' => $request_id,
				)
			);

			// Keep the cap between the daily cleanup runs (SR-CORE-21).
			if ( $id > 0 && 0 === $id % Repository::BATCH ) {
				$this->repository->enforce_cap();
			}
		} catch ( \Throwable $e ) {
			$id = 0;
		}

		$this->mirror( $level, $code, $clean_message, $request_id, $order_id );

		return $id;
	}

	/**
	 * Sends the line to the WooCommerce logger when WooCommerce is active (ARCHITECTURE.md §10).
	 *
	 * @param string $level      Level.
	 * @param string $code       Code.
	 * @param string $message    Redacted message.
	 * @param string $request_id Request id.
	 * @param int    $order_id   Order id or 0.
	 */
	private function mirror( string $level, string $code, string $message, string $request_id, int $order_id ): void {
		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		try {
			$context = array(
				'source'     => 'dextora-' . $this->module,
				'code'       => $code,
				'request_id' => $request_id,
			);
			if ( $order_id > 0 ) {
				$context['order_id'] = $order_id;
			}

			wc_get_logger()->log( $level, $code . ': ' . $message, $context );
		} catch ( \Throwable $e ) {
			// The WooCommerce logger is optional; ignore its failures.
			return;
		}
	}
}
