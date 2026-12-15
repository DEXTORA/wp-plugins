<?php
/**
 * Callback checks before any order lookup (SR-WFP-09, SR-WFP-10, SR-WFP-11, SR-WFP-18, SR-WFP-19).
 * T-WFP-17, T-WFP-19, T-WFP-27, T-WFP-30, T-WFP-31 (unit part; the integration suite repeats them
 * with WordPress and WooCommerce).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Dextora\WayForPay\Payments\CallbackProcessor;
use Dextora\WayForPay\Payments\PaymentEvent;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Payments\StatusApplier;
use Dextora\WayForPay\Support\RateLimiter;
use Dextora\WayForPay\Tests\Unit\Support\FakeLock;
use Dextora\WayForPay\Tests\Unit\TestCase;

final class CallbackProcessorTest extends TestCase {

	/**
	 * Events that reached the applier.
	 *
	 * @var array<int, array{0: int, 1: PaymentEvent}>
	 */
	private array $applied = array();

	/**
	 * Result of the fake applier.
	 *
	 * @var string
	 */
	private string $result = StatusApplier::CHANGED;

	private function processor(): CallbackProcessor {
		$test          = $this;
		$applier       = new class( new FakeLock(), static function (): void {} ) extends StatusApplier {
			/**
			 * Owner test.
			 *
			 * @var callable
			 */
			public $sink;

			public function apply( int $order_id, PaymentEvent $event ): string {
				return ( $this->sink )( $order_id, $event );
			}
		};
		$applier->sink = function ( int $order_id, PaymentEvent $event ) use ( $test ): string {
			$test->applied[] = array( $order_id, $event );
			return $test->result;
		};

		return new CallbackProcessor( $this->config(), new RateLimiter(), $applier );
	}

	/**
	 * Signed callback body.
	 *
	 * @param array<string, mixed> $over Overrides.
	 * @param string               $key  Key.
	 */
	private function body( array $over = array(), string $key = 'live-key-made-up' ): string {
		$data                      = array_merge(
			array(
				'merchantAccount'   => 'live_shop',
				'orderReference'    => '101-1797291852',
				'amount'            => 1547.36,
				'currency'          => 'UAH',
				'authCode'          => '541963',
				'cardPan'           => '41****8217',
				'transactionStatus' => 'Approved',
				'reasonCode'        => 1100,
				'email'             => 'buyer@example.com',
				'recToken'          => 'tok',
			),
			$over
		);
		$data['merchantSignature'] = $over['merchantSignature'] ?? Signature::sign( $data, Signature::CALLBACK, $key );

		return (string) json_encode( $data );
	}

	public function test_valid_callback_is_applied_and_answered_with_a_signed_accept(): void {
		$result = $this->processor()->handle( 'POST', $this->body(), '198.51.100.1' );

		$this->assertSame( 200, $result['status'] );
		$this->assertCount( 1, $this->applied );
		$this->assertSame( 101, $this->applied[0][0] );
		$this->assertSame( 'live', $this->applied[0][1]->mode );
		$this->assertSame( 154736, $this->applied[0][1]->amount );

		$body = $result['body'];
		$this->assertSame( 'accept', $body['status'] );
		$this->assertSame( '101-1797291852', $body['orderReference'] );
		$this->assertIsInt( $body['time'] );
		$this->assertSame( Signature::sign( $body, Signature::ANSWER, 'live-key-made-up' ), $body['signature'] );
		$this->assertStringNotContainsString( 'live-key-made-up', (string) json_encode( $body ) );
	}

	public function test_bad_missing_and_foreign_signatures_are_rejected_without_accept(): void {
		$cases = array(
			'wrong key'              => $this->body( array(), 'other-key' ),
			'missing'                => $this->body( array( 'merchantSignature' => '' ) ),
			'tampered amount'        => str_replace( '1547.36', '1.36', $this->body() ),
			'unknown account'        => $this->body( array( 'merchantAccount' => 'someone_else' ) ),
			'test key, live account' => $this->body( array(), 'test-key-made-up' ),
		);

		foreach ( $cases as $name => $body ) {
			$result = $this->processor()->handle( 'POST', $body, '198.51.100.2' );
			$this->assertSame( 400, $result['status'], $name );
			$this->assertArrayNotHasKey( 'signature', $result['body'], $name );
		}
		$this->assertSame( array(), $this->applied );
	}

	public function test_test_account_verifies_only_with_the_test_key(): void {
		$result = $this->processor()->handle( 'POST', $this->body( array( 'merchantAccount' => 'test_shop' ), 'test-key-made-up' ), '198.51.100.3' );

		$this->assertSame( 200, $result['status'] );
		$this->assertSame( 'test', $this->applied[0][1]->mode );
	}

	public function test_body_limits_and_parse_errors(): void {
		$p = $this->processor();

		$this->assertSame( 405, $p->handle( 'GET', $this->body(), '198.51.100.4' )['status'] );
		$this->assertSame( 400, $p->handle( 'POST', str_repeat( ' ', CallbackProcessor::MAX_BODY + 1 ), '198.51.100.4' )['status'] );
		$this->assertSame( 400, $p->handle( 'POST', 'merchantAccount=live_shop', '198.51.100.4' )['status'] );
		$this->assertSame( 400, $p->handle( 'POST', str_repeat( '[', 512 ) . str_repeat( ']', 512 ), '198.51.100.4' )['status'] );
		$this->assertSame( 400, $p->handle( 'POST', '["a","b"]', '198.51.100.4' )['status'] );
		$this->assertSame( 400, $p->handle( 'POST', 'O:8:"stdClass":0:{}', '198.51.100.4' )['status'] );
		$this->assertSame( array(), $this->applied );
	}

	public function test_invalid_callbacks_get_429_after_the_limit_but_valid_ones_pass(): void {
		$p  = $this->processor();
		$ip = '198.51.100.5';
		for ( $i = 0; $i < RateLimiter::LIMITS['callback']; $i++ ) {
			$this->assertSame( 400, $p->handle( 'POST', '{}', $ip )['status'] );
		}

		$this->assertSame( 429, $p->handle( 'POST', '{}', $ip )['status'] );
		$this->assertSame( 200, $p->handle( 'POST', $this->body(), $ip )['status'] );
	}

	public function test_unknown_reference_format_gets_accept_without_order_lookup(): void {
		$result = $this->processor()->handle( 'POST', $this->body( array( 'orderReference' => 'DH783023' ) ), '198.51.100.6' );

		$this->assertSame( 200, $result['status'] );
		$this->assertSame( 'accept', $result['body']['status'] );
		$this->assertSame( array(), $this->applied );
	}

	public function test_locked_order_gets_503_and_no_accept(): void {
		$this->result = StatusApplier::LOCKED;
		$result       = $this->processor()->handle( 'POST', $this->body(), '198.51.100.7' );

		$this->assertSame( 503, $result['status'] );
		$this->assertArrayNotHasKey( 'signature', $result['body'] );
	}

	public function test_integer_amount_with_two_decimals_variant(): void {
		$data                      = array(
			'merchantAccount'   => 'live_shop',
			'orderReference'    => '101-5',
			'amount'            => '100.00',
			'currency'          => 'UAH',
			'authCode'          => '',
			'cardPan'           => '',
			'transactionStatus' => 'Approved',
			'reasonCode'        => '1100',
		);
		$data['merchantSignature'] = Signature::sign( $data, Signature::CALLBACK, 'live-key-made-up' );
		$data['amount']            = 100;

		$result = $this->processor()->handle( 'POST', (string) json_encode( $data ), '198.51.100.8' );

		$this->assertSame( 200, $result['status'] );
		$this->assertSame( 10000, $this->applied[0][1]->amount );
	}

	public function test_unsigned_fields_are_cleaned_and_rec_token_is_not_kept(): void {
		$this->processor()->handle( 'POST', $this->body( array( 'reason' => '<script>x</script>Ok' ) ), '198.51.100.9' );

		$event = $this->applied[0][1];
		$this->assertSame( 'xOk', $event->reason );
		$this->assertObjectNotHasProperty( 'rec_token', $event );
		$this->assertSame( '41******8217', $event->card_mask );
	}

	public function test_diagnostics_probe_echoes_only_a_hex_token(): void {
		$token = str_repeat( 'ab', 16 );
		$this->assertSame( array( 'probe' => $token ), $this->processor()->handle( 'POST', '{"dextora_probe":"' . $token . '"}', '198.51.100.10' )['body'] );
		$this->assertSame( 400, $this->processor()->handle( 'POST', '{"dextora_probe":"<x>"}', '198.51.100.10' )['status'] );
	}
}
