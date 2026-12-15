<?php
/**
 * WayForPay transactionStatus → module action (spec §6) [S41].
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Pure map. Statuses are compared case-insensitively (the refund example uses lower case [S42]).
 */
final class StatusMap {

	public const PAID       = 'paid';
	public const PROCESSING = 'processing';
	public const ON_HOLD    = 'on_hold';
	public const FAILED     = 'failed';
	public const REFUNDED   = 'refunded';
	public const NOTE       = 'note';
	public const UNKNOWN    = 'unknown';

	/**
	 * Canonical status names by lower-case key.
	 */
	public const STATUSES = array(
		'approved'            => 'Approved',
		'inprocessing'        => 'InProcessing',
		'pending'             => 'Pending',
		'waitingauthcomplete' => 'WaitingAuthComplete',
		'declined'            => 'Declined',
		'expired'             => 'Expired',
		'refunded'            => 'Refunded',
		'voided'              => 'Voided',
		'refundinprocessing'  => 'RefundInProcessing',
	);

	/**
	 * Actions by canonical status.
	 *
	 * Expired → Failed: owner default of open question 8 (2026-12-15).
	 */
	private const ACTIONS = array(
		'Approved'            => self::PAID,
		'InProcessing'        => self::PROCESSING,
		'Pending'             => self::ON_HOLD,
		'WaitingAuthComplete' => self::ON_HOLD,
		'Declined'            => self::FAILED,
		'Expired'             => self::FAILED,
		'Refunded'            => self::REFUNDED,
		'Voided'              => self::REFUNDED,
		'RefundInProcessing'  => self::NOTE,
	);

	/**
	 * Canonical name of a status, or "" when unknown.
	 *
	 * @param mixed $status Raw status.
	 */
	public static function canonical( $status ): string {
		if ( ! is_string( $status ) ) {
			return '';
		}

		return self::STATUSES[ strtolower( trim( $status ) ) ] ?? '';
	}

	/**
	 * Action of a status.
	 *
	 * @param mixed $status Raw status.
	 */
	public static function action( $status ): string {
		$canonical = self::canonical( $status );

		return '' === $canonical ? self::UNKNOWN : self::ACTIONS[ $canonical ];
	}
}
