<?php
/**
 * Refund and CHECK_STATUS: SR-WFP-23 … SR-WFP-28. T-WFP-35 … T-WFP-42 (unit part).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Brain\Monkey\Functions;
use Dextora\WayForPay\Payments\RefundService;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Payments\StatusApplier;
use Dextora\WayForPay\Payments\StatusChecker;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Tests\Unit\Support\FakeHttp;
use Dextora\WayForPay\Tests\Unit\Support\FakeLock;
use Dextora\WayForPay\Tests\Unit\Support\FakeOrder;
use Dextora\WayForPay\Tests\Unit\TestCase;

final class RefundAndCheckTest extends TestCase {

	/**
	 * Order.
	 *
	 * @var FakeOrder
	 */
	private FakeOrder $order;

	/**
	 * HTTP double.
	 *
	 * @var FakeHttp
	 */
	private FakeHttp $http;

	/**
	 * Lock double.
	 *
	 * @var FakeLock
	 */
	private FakeLock $lock;

	/**
	 * Capability answer.
	 *
	 * @var bool
	 */
	private bool $can = true;

	/**
	 * Capabilities asked.
	 *
	 * @var array<int, string>
	 */
	private array $caps = array();

	protected function setUp(): void {
		parent::setUp();

		$this->order                                = new FakeOrder();
		$this->order->status                        = 'processing';
		$this->order->transaction_id                = '101-2000';
		$this->order->refunded                      = '100.00';
		$this->order->meta[ Keys::META_REFERENCE ]  = '101-2000';
		$this->order->meta[ Keys::META_REFERENCES ] = array( '101-2000' );
		$this->order->meta[ Keys::META_MODE ]       = 'live';
		$this->http                                 = new FakeHttp();
		$this->lock                                 = new FakeLock();
		$this->can                                  = true;
		$this->caps                                 = array();
		$order                                      = $this->order;

		Functions\when( 'wc_get_order' )->alias(
			static function ( $id ) use ( $order ) {
				return 101 === (int) $id ? $order : false;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $cap ) {
				$this->caps[] = (string) $cap;
				return $this->can;
			}
		);
		Functions\when( 'as_schedule_single_action' )->justReturn( 1 );
	}

	/**
	 * Service.
	 *
	 * @param array<string, mixed> $over Setting overrides.
	 */
	private function refunds( array $over = array() ): RefundService {
		return new RefundService( $this->config( $over ), $this->http, $this->lock );
	}

	/**
	 * Signed REFUND answer.
	 *
	 * @param string $status Status.
	 * @param string $code   Reason code.
	 * @return array<string, mixed>
	 */
	private function answer( string $status, string $code = '1100' ): array {
		$answer                      = array(
			'merchantAccount'   => 'live_shop',
			'orderReference'    => '101-2000',
			'transactionStatus' => $status,
			'reason'            => 'Ok',
			'reasonCode'        => $code,
		);
		$answer['merchantSignature'] = Signature::sign( $answer, Signature::REFUND_ANSWER, 'live-key-made-up' );

		return $answer;
	}

	public function test_refund_success_with_lower_case_status(): void {
		$this->http->answers = array( $this->answer( 'refunded' ) );

		$this->assertTrue( $this->refunds()->refund( 101, '100.00', 'Broken' ) );

		$request = $this->http->requests[0];
		$this->assertTrue( $request['json'] );
		$this->assertSame( Keys::URL_API, $request['url'] );
		$this->assertSame( 'REFUND', $request['body']['transactionType'] );
		$this->assertSame( '100.00', $request['body']['amount'] );
		$this->assertSame( 'Broken', $request['body']['comment'] );
		$this->assertSame( Signature::sign( $request['body'], Signature::REFUND, 'live-key-made-up' ), $request['body']['merchantSignature'] );
		$this->assertStringContainsString( 'User #7', implode( ' ', $this->order->notes ) );
		$this->assertSame( 1, $this->lock->released );
		$this->assertSame( array( 'edit_shop_orders' ), $this->caps );
	}

	public function test_refund_in_processing_counts_as_done_with_a_warning(): void {
		$this->http->answers = array( $this->answer( 'RefundInProcessing' ) );

		$this->assertTrue( $this->refunds()->refund( 101, '10.00', '' ) );
		$this->assertStringContainsString( 'in processing', implode( ' ', $this->order->notes ) );
	}

	public function test_declined_or_unknown_status_gives_an_error(): void {
		foreach ( array( 'Declined', 'Approved', 'Whatever' ) as $status ) {
			$this->http->answers = array( $this->answer( $status, '1112' ) );
			$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '10.00', '' ), $status );
		}
	}

	public function test_no_answer_or_unsigned_answer_blocks_the_next_refund(): void {
		$this->http->answers = array( null );
		$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '10.00', '' ) );
		$this->assertArrayHasKey( Keys::META_REFUND_UNKNOWN, $this->order->meta );

		$this->http->answers = array( $this->answer( 'Refunded' ) );
		$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '10.00', '' ) );
		$this->assertCount( 1, $this->http->requests );

		unset( $this->order->meta[ Keys::META_REFUND_UNKNOWN ] );
		$unsigned                      = $this->answer( 'Refunded' );
		$unsigned['merchantSignature'] = 'x';
		$this->http->answers           = array( $unsigned );
		$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '10.00', '' ) );
		$this->assertArrayHasKey( Keys::META_REFUND_UNKNOWN, $this->order->meta );
	}

	public function test_permission_amount_and_lock_checks_come_before_any_call(): void {
		$this->can = false;
		$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '10.00', '' ) );
		$this->can = true;

		foreach ( array( '0', '-1', 'abc' ) as $amount ) {
			$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, $amount, '' ), $amount );
		}

		$this->order->refunded = '2000.00';
		$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '10.00', '' ) );
		$this->order->refunded = '0';

		$this->lock->free = false;
		$this->assertInstanceOf( \WP_Error::class, $this->refunds()->refund( 101, '12.00', 'locked' ) );

		$this->assertSame( array(), $this->http->requests );
	}

	public function test_admin_only_refunds_setting(): void {
		$this->http->answers = array( $this->answer( 'Refunded' ) );
		$this->refunds( array( 'refunds_admin_only' => true ) )->refund( 101, '10.00', '' );

		$this->assertSame( array( 'manage_options' ), $this->caps );
	}

	public function test_refund_comment_is_cleaned(): void {
		$this->http->answers = array( $this->answer( 'Refunded' ) );
		$this->refunds()->refund( 101, '10.00', "a;b\n<i>c</i>" . str_repeat( 'x', 400 ) );

		$comment = $this->http->requests[0]['body']['comment'];
		$this->assertStringStartsWith( 'a b c', $comment );
		$this->assertSame( 255, mb_strlen( $comment ) );
	}

	/**
	 * Signed CHECK_STATUS answer (callback field order).
	 *
	 * @param array<string, mixed> $over Overrides.
	 * @return array<string, mixed>
	 */
	private function status_answer( array $over = array() ): array {
		$answer                      = array_merge(
			array(
				'merchantAccount'   => 'live_shop',
				'orderReference'    => '101-2000',
				'amount'            => 1547.36,
				'currency'          => 'UAH',
				'authCode'          => '1',
				'cardPan'           => '41****8217',
				'transactionStatus' => 'Approved',
				'reasonCode'        => 1100,
				'refundAmount'      => 0,
			),
			$over
		);
		$answer['merchantSignature'] = Signature::sign( $answer, Signature::CALLBACK, 'live-key-made-up' );

		return $answer;
	}

	private function checker(): StatusChecker {
		return new StatusChecker( $this->config(), $this->http, new StatusApplier( $this->lock, static function (): void {} ) );
	}

	public function test_check_status_applies_a_signed_answer(): void {
		$this->order->status         = 'pending';
		$this->order->transaction_id = '';
		$this->http->answers         = array( $this->status_answer() );

		$this->assertSame( StatusChecker::OK, $this->checker()->check( $this->order ) );
		$this->assertSame( 'processing', $this->order->status );
		$this->assertSame( 'CHECK_STATUS', $this->http->requests[0]['body']['transactionType'] );
		$this->assertSame( Signature::sign( $this->http->requests[0]['body'], Signature::CHECK, 'live-key-made-up' ), $this->http->requests[0]['body']['merchantSignature'] );
	}

	public function test_check_status_rejects_unsigned_or_foreign_answers(): void {
		$this->order->status = 'pending';

		$bad                      = $this->status_answer();
		$bad['merchantSignature'] = 'x';
		$foreign                  = $this->status_answer( array( 'orderReference' => '101-9' ) );
		$this->http->answers      = array( $bad, $foreign, null );

		foreach ( array( 'bad signature', 'foreign reference', 'no answer' ) as $case ) {
			$this->assertSame( StatusChecker::ERROR, $this->checker()->check( $this->order ), $case );
		}
		$this->assertSame( 'pending', $this->order->status );
	}

	public function test_check_status_not_found(): void {
		$this->http->answers = array(
			$this->status_answer(
				array(
					'transactionStatus' => 'Declined',
					'reasonCode'        => 1127,
					'amount'            => '',
					'currency'          => '',
				)
			),
		);

		$this->assertSame( StatusChecker::NOT_FOUND, $this->checker()->check( $this->order ) );
	}

	public function test_scheduled_checks_stop_after_three_and_for_old_orders(): void {
		$this->order->status  = 'pending';
		$this->order->created = time();
		$scheduled            = array();
		Functions\when( 'as_schedule_single_action' )->alias(
			static function ( $time, $hook, $args ) use ( &$scheduled ) {
				$scheduled[] = array( $time - time(), $hook, $args );
				return 1;
			}
		);

		for ( $i = 0; $i < 4; $i++ ) {
			$this->http->answers = array(
				$this->status_answer(
					array(
						'transactionStatus' => 'InProcessing',
						'reasonCode'        => $i,
					)
				),
			);
			$this->checker()->run_scheduled( 101 );
		}

		$this->assertCount( 2, $scheduled );
		$this->assertEqualsWithDelta( 2 * HOUR_IN_SECONDS, $scheduled[0][0], 2 );
		$this->assertEqualsWithDelta( DAY_IN_SECONDS, $scheduled[1][0], 2 );
		$this->assertSame( Keys::HOOK_CHECK, $scheduled[0][1] );

		$this->order->created                     = time() - 8 * DAY_IN_SECONDS;
		$this->order->meta['_dextora_wfp_checks'] = '0';
		$before                                   = count( $this->http->requests );
		$this->checker()->run_scheduled( 101 );
		$this->assertCount( $before, $this->http->requests );
	}
}
