<?php
/**
 * Status map on orders (spec §6): SR-WFP-11, SR-WFP-13 … SR-WFP-17, SR-WFP-27.
 * T-WFP-18, T-WFP-20, T-WFP-21, T-WFP-22, T-WFP-23, T-WFP-24, T-WFP-25, T-WFP-51 (unit part).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Brain\Monkey\Functions;
use Dextora\WayForPay\Payments\PaymentEvent;
use Dextora\WayForPay\Payments\StatusApplier;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Tests\Unit\Support\FakeLock;
use Dextora\WayForPay\Tests\Unit\Support\FakeOrder;
use Dextora\WayForPay\Tests\Unit\TestCase;

final class StatusApplierTest extends TestCase {

	/**
	 * Order.
	 *
	 * @var FakeOrder
	 */
	private FakeOrder $order;

	/**
	 * Lock double.
	 *
	 * @var FakeLock
	 */
	private FakeLock $lock;

	/**
	 * Scheduled checks.
	 *
	 * @var array<int, array<int, int>>
	 */
	private array $scheduled = array();

	protected function setUp(): void {
		parent::setUp();

		$this->order                                = new FakeOrder();
		$this->order->meta[ Keys::META_REFERENCE ]  = '101-2000';
		$this->order->meta[ Keys::META_REFERENCES ] = array( '101-1000', '101-2000' );
		$this->order->meta[ Keys::META_MODE ]       = 'live';
		$this->lock                                 = new FakeLock();
		$this->scheduled                            = array();
		$this->options['admin_email']               = 'admin@example.com';
		$order                                      = $this->order;

		Functions\when( 'wc_get_order' )->alias(
			static function ( $id ) use ( $order ) {
				return 101 === (int) $id ? $order : false;
			}
		);
	}

	private function applier(): StatusApplier {
		return new StatusApplier(
			$this->lock,
			function ( int $id, int $delay ): void {
				$this->scheduled[] = array( $id, $delay );
			}
		);
	}

	/**
	 * Verified event.
	 *
	 * @param array<string, mixed> $over Field overrides.
	 * @param string               $mode Mode.
	 */
	private function event( array $over = array(), string $mode = 'live', string $source = PaymentEvent::SOURCE_CALLBACK ): PaymentEvent {
		return PaymentEvent::from_verified(
			array_merge(
				array(
					'orderReference'    => '101-2000',
					'transactionStatus' => 'Approved',
					'amount'            => '1547.36',
					'currency'          => 'UAH',
					'reasonCode'        => '1100',
					'cardPan'           => '41****8217',
				),
				$over
			),
			$mode,
			$source
		);
	}

	public function test_approved_completes_once_and_duplicates_change_nothing(): void {
		$applier = $this->applier();

		$this->assertSame( StatusApplier::CHANGED, $applier->apply( 101, $this->event() ) );
		$this->assertSame( 'processing', $this->order->status );
		$this->assertSame( 1, $this->order->completes );
		$this->assertSame( '101-2000', $this->order->transaction_id );
		$notes = count( $this->order->notes );

		$this->assertSame( StatusApplier::DUPLICATE, $applier->apply( 101, $this->event() ) );
		$this->assertSame( 1, $this->order->completes );
		$this->assertCount( $notes, $this->order->notes );
		$this->assertSame( $this->lock->taken, $this->lock->released );
		$this->assertSame( 'dextora_wayforpay_payment_approved', $this->actions[0][0] ?? '' );
	}

	public function test_amount_or_currency_mismatch_puts_the_order_on_hold(): void {
		foreach ( array( array( 'amount' => '1.00' ), array( 'currency' => 'USD' ), array( 'amount' => 'abc' ) ) as $over ) {
			$this->setUp();
			$this->assertSame( StatusApplier::CHANGED, $this->applier()->apply( 101, $this->event( $over ) ) );
			$this->assertSame( 'on-hold', $this->order->status );
			$this->assertSame( 0, $this->order->completes );
			$this->assertStringContainsString( 'amount mismatch', implode( ' ', $this->order->notes ) );
			$this->assertCount( 1, $this->mails );
		}
	}

	public function test_final_status_never_moves_back(): void {
		$this->applier()->apply( 101, $this->event() );

		foreach ( array( 'Declined', 'Expired', 'Pending', 'InProcessing' ) as $status ) {
			$this->assertSame( StatusApplier::NOTED, $this->applier()->apply( 101, $this->event( array( 'transactionStatus' => $status ) ) ) );
			$this->assertSame( 'processing', $this->order->status, $status );
		}
	}

	public function test_declined_and_expired_fail_a_pending_order(): void {
		$this->assertSame(
			StatusApplier::CHANGED,
			$this->applier()->apply(
				101,
				$this->event(
					array(
						'transactionStatus' => 'Declined',
						'reasonCode'        => '1006',
					)
				)
			)
		);
		$this->assertSame( 'failed', $this->order->status );
		$this->assertStringContainsString( '1006', implode( ' ', $this->order->notes ) );

		$this->order->status = 'pending';
		$this->assertSame( StatusApplier::CHANGED, $this->applier()->apply( 101, $this->event( array( 'transactionStatus' => 'Expired' ) ) ) );
		$this->assertSame( 'failed', $this->order->status );
	}

	public function test_anti_fraud_pending_puts_on_hold(): void {
		$this->assertSame( StatusApplier::CHANGED, $this->applier()->apply( 101, $this->event( array( 'transactionStatus' => 'Pending' ) ) ) );
		$this->assertSame( 'on-hold', $this->order->status );
		$this->assertStringContainsString( 'Anti-fraud', implode( ' ', $this->order->notes ) );
	}

	public function test_late_payment_after_failed(): void {
		$this->order->status = 'failed';
		$this->applier()->apply( 101, $this->event() );

		$this->assertSame( 'processing', $this->order->status );
		$this->assertStringContainsString( 'late payment', implode( ' ', $this->order->notes ) );
	}

	public function test_second_payment_on_a_paid_order_is_a_note_and_an_email(): void {
		$this->order->status = 'processing';
		$this->assertSame( StatusApplier::NOTED, $this->applier()->apply( 101, $this->event() ) );
		$this->assertSame( 0, $this->order->completes );
		$this->assertStringContainsString( 'duplicate payment', implode( ' ', $this->order->notes ) );
		$this->assertCount( 1, $this->mails );
	}

	public function test_earlier_attempt_never_completes_the_payment(): void {
		$this->assertSame( StatusApplier::CHANGED, $this->applier()->apply( 101, $this->event( array( 'orderReference' => '101-1000' ) ) ) );
		$this->assertSame( 'on-hold', $this->order->status );
		$this->assertSame( 0, $this->order->completes );
		$this->assertCount( 1, $this->mails );
	}

	public function test_foreign_reference_mode_or_gateway_is_ignored(): void {
		$this->assertSame( StatusApplier::IGNORED, $this->applier()->apply( 101, $this->event( array( 'orderReference' => '101-3000' ) ) ) );
		$this->assertSame( StatusApplier::IGNORED, $this->applier()->apply( 101, $this->event( array(), 'test' ) ) );
		$this->assertSame( StatusApplier::IGNORED, $this->applier()->apply( 999, $this->event() ) );
		$this->order->payment_method = 'bacs';
		$this->assertSame( StatusApplier::IGNORED, $this->applier()->apply( 101, $this->event() ) );
		$this->assertSame( 'pending', $this->order->status );
		$this->assertSame( array(), $this->order->notes );
	}

	public function test_locked_order_is_not_touched(): void {
		$this->lock->free = false;
		$this->assertSame( StatusApplier::LOCKED, $this->applier()->apply( 101, $this->event() ) );
		$this->assertSame( 'pending', $this->order->status );
	}

	public function test_refund_events(): void {
		$this->applier()->apply( 101, $this->event() );

		$this->assertSame( StatusApplier::NOTED, $this->applier()->apply( 101, $this->event( array( 'transactionStatus' => 'Refunded' ) ) ) );
		$this->assertSame( 'processing', $this->order->status );
		$this->assertSame( array( array( 101, 60 ) ), $this->scheduled );

		$this->assertSame(
			StatusApplier::CHANGED,
			$this->applier()->apply(
				101,
				$this->event(
					array(
						'transactionStatus' => 'Voided',
						'refundAmount'      => 1547.36,
					),
					'live',
					PaymentEvent::SOURCE_CHECK
				)
			)
		);
		$this->assertSame( 'refunded', $this->order->status );
	}

	public function test_partial_refund_from_status_check_is_a_note(): void {
		$this->applier()->apply( 101, $this->event() );
		$this->order->meta[ Keys::META_REFUND_UNKNOWN ] = '123';

		$this->assertSame(
			StatusApplier::NOTED,
			$this->applier()->apply(
				101,
				$this->event(
					array(
						'transactionStatus' => 'Refunded',
						'refundAmount'      => 100,
					),
					'live',
					PaymentEvent::SOURCE_CHECK
				)
			)
		);
		$this->assertSame( 'processing', $this->order->status );
		$this->assertArrayNotHasKey( Keys::META_REFUND_UNKNOWN, $this->order->meta );
	}

	public function test_unknown_status_is_a_note_only(): void {
		$this->assertSame( StatusApplier::NOTED, $this->applier()->apply( 101, $this->event( array( 'transactionStatus' => 'Paid<script>' ) ) ) );
		$this->assertSame( 'pending', $this->order->status );
		$this->assertStringNotContainsString( '<script>', implode( ' ', $this->order->notes ) );
	}

	public function test_history_is_kept_and_limited(): void {
		for ( $i = 0; $i < 25; $i++ ) {
			$this->applier()->apply( 101, $this->event( array( 'transactionStatus' => 0 === $i % 2 ? 'InProcessing' : 'Pending' ) ) );
		}

		$history = $this->order->meta[ Keys::META_HISTORY ];
		$this->assertCount( 20, $history );
		$this->assertSame( 'callback', $history[19]['source'] );
		$this->assertArrayHasKey( 'request', $history[19] );
		$this->assertSame( '41******8217', $this->order->meta[ Keys::META_CARD_MASK ] );
	}

	public function test_test_mode_notes_are_marked(): void {
		$this->order->meta[ Keys::META_MODE ] = 'test';
		$this->applier()->apply( 101, $this->event( array(), 'test' ) );

		$this->assertStringStartsWith( 'TEST: ', $this->order->notes[0] );
	}
}
