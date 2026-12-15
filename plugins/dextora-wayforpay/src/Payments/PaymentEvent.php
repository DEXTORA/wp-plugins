<?php
/**
 * A verified status event from a callback or a CHECK_STATUS answer.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Value object. Built only after the signature check (SR-WFP-10). The display fields come
 * from unsigned provider data: they are cleaned text and never drive a decision (SR-WFP-14).
 */
final class PaymentEvent {

	public const SOURCE_CALLBACK = 'callback';
	public const SOURCE_CHECK    = 'check';

	/**
	 * Reference.
	 *
	 * @var string
	 */
	public string $reference;

	/**
	 * Canonical status, or the raw status (cleaned) when unknown.
	 *
	 * @var string
	 */
	public string $status;

	/**
	 * Signed amount in minor units, or null when it does not parse.
	 *
	 * @var int|null
	 */
	public ?int $amount;

	/**
	 * Signed currency (upper case).
	 *
	 * @var string
	 */
	public string $currency;

	/**
	 * Signed reason code.
	 *
	 * @var string
	 */
	public string $reason_code;

	/**
	 * Signed masked card number (cleaned).
	 *
	 * @var string
	 */
	public string $card_mask;

	/**
	 * Unsigned reason text (display only).
	 *
	 * @var string
	 */
	public string $reason;

	/**
	 * Unsigned payment system (display only).
	 *
	 * @var string
	 */
	public string $payment_system;

	/**
	 * Unsigned fee text (display only).
	 *
	 * @var string
	 */
	public string $fee;

	/**
	 * Refunded amount in minor units (CHECK_STATUS answer only), or null.
	 *
	 * @var int|null
	 */
	public ?int $refund_amount;

	/**
	 * Mode of the key that verified the event.
	 *
	 * @var string
	 */
	public string $mode;

	/**
	 * Source: callback or check.
	 *
	 * @var string
	 */
	public string $source;

	/**
	 * Builds an event from verified provider data.
	 *
	 * @param array<string, mixed> $data   Verified data.
	 * @param string               $mode   Key mode.
	 * @param string               $source Source.
	 */
	public static function from_verified( array $data, string $mode, string $source ): self {
		$event                 = new self();
		$event->reference      = is_string( $data['orderReference'] ?? null ) ? $data['orderReference'] : '';
		$canonical             = StatusMap::canonical( $data['transactionStatus'] ?? null );
		$event->status         = '' !== $canonical ? $canonical : Text::cut( Text::display( $data['transactionStatus'] ?? '' ), 40 );
		$event->amount         = Amount::to_minor( $data['amount'] ?? null );
		$event->currency       = is_string( $data['currency'] ?? null ) ? strtoupper( Text::cut( $data['currency'], 3 ) ) : '';
		$event->reason_code    = Text::cut( Text::display( $data['reasonCode'] ?? '' ), 10 );
		$event->card_mask      = Text::card_mask( $data['cardPan'] ?? '' );
		$event->reason         = Text::display( $data['reason'] ?? '' );
		$event->payment_system = Text::cut( Text::display( $data['paymentSystem'] ?? '' ), 40 );
		$event->fee            = Text::cut( Text::display( $data['fee'] ?? '' ), 20 );
		$event->refund_amount  = array_key_exists( 'refundAmount', $data ) ? Amount::to_minor( $data['refundAmount'] ) : null;
		$event->mode           = $mode;
		$event->source         = $source;

		return $event;
	}
}
