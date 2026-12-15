<?php
/**
 * T-WFP-52 (SR-WFP-03, spec §16 W-1): the WayForPay sandbox accepts the signatures of the module.
 *
 * Contract test against the public sandbox. It runs only when both environment variables are set:
 *   DEXTORA_WFP_SANDBOX_ACCOUNT, DEXTORA_WFP_SANDBOX_KEY
 * Use the public test merchant of the WayForPay docs [S44] (by link; the values are not copied
 * into this repository, SECURITY.md §9 rule 14). Never use real merchant keys here.
 *
 *   DEXTORA_WFP_SANDBOX_ACCOUNT=... DEXTORA_WFP_SANDBOX_KEY=... vendor/bin/phpunit --group sandbox
 *
 * Expected answers (sandbox, checked 2026-12-15):
 * - Purchase with behavior=offline: a JSON "url" on secure.wayforpay.com (valid signature);
 *   the reason code 1113 "Invalid signature" with a wrong key.
 * - CHECK_STATUS for an unknown reference: reason code 1127 "Order Not Found" with a
 *   merchantSignature that verifies with the callback field order.
 *
 * @package Dextora\WayForPay
 * @group sandbox
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Dextora\WayForPay\Payments\PurchaseBuilder;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Support\Config;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Tests\Unit\Support\FakeOrder;
use Dextora\WayForPay\Tests\Unit\Support\FakeProductItem;
use Dextora\WayForPay\Tests\Unit\TestCase;

/**
 * Contract tests (network).
 *
 * @group sandbox
 */
final class SandboxContractTest extends TestCase {

	/**
	 * Sandbox account.
	 *
	 * @var string
	 */
	private string $account = '';

	/**
	 * Sandbox key.
	 *
	 * @var string
	 */
	private string $key = '';

	protected function setUp(): void {
		parent::setUp();

		$this->account = (string) getenv( 'DEXTORA_WFP_SANDBOX_ACCOUNT' );
		$this->key     = (string) getenv( 'DEXTORA_WFP_SANDBOX_KEY' );
		if ( '' === $this->account || '' === $this->key ) {
			$this->markTestSkipped( 'Sandbox credentials not set (DEXTORA_WFP_SANDBOX_ACCOUNT, DEXTORA_WFP_SANDBOX_KEY).' );
		}
	}

	/**
	 * POST to the sandbox; JSON answer.
	 *
	 * @param string $url  URL.
	 * @param string $body Body.
	 * @param string $type Content type.
	 * @return array<string, mixed>
	 */
	private static function post( string $url, string $body, string $type ): array {
		$context = stream_context_create(
			array(
				'http' => array(
					'method'        => 'POST',
					'header'        => 'Content-Type: ' . $type,
					'content'       => $body,
					'timeout'       => 20,
					'ignore_errors' => true,
				),
			)
		);
		$raw     = file_get_contents( $url, false, $context );
		$data    = json_decode( (string) $raw, true );

		return is_array( $data ) ? $data : array();
	}

	private function config_with( string $key ): Config {
		return new Config(
			array(
				'merchant_account' => $this->account,
				'test_mode'        => false,
				'merchant_domain'  => 'www.market.ua',
			),
			static function () use ( $key ): string {
				return $key;
			}
		);
	}

	public function test_purchase_signature_is_accepted(): void {
		$order           = new FakeOrder();
		$order->order_id = random_int( 100000, 999999 );
		$order->lines    = array(
			new FakeProductItem( 'Процесор Intel Core i5-4670 3.4GHz', '1000.00', 1 ),
			new FakeProductItem( "Пам'ять Kingston DDR3-1600 4096MB PC3-12800", '547.36', 1 ),
		);

		foreach ( array(
			'valid'   => $this->key,
			'invalid' => $this->key . 'x',
		) as $case => $key ) {
			$fields = ( new PurchaseBuilder( $this->config_with( $key ) ) )->build( $order, $order->order_id . '-' . ( time() + ( 'valid' === $case ? 0 : 1 ) ), 'live', 'EN' );
			$this->assertNotNull( $fields );
			$answer = self::post( Keys::URL_PAY_OFFLINE, http_build_query( $fields ), 'application/x-www-form-urlencoded' );

			if ( 'valid' === $case ) {
				$this->assertIsString( $answer['url'] ?? null, (string) json_encode( $answer ) );
				$this->assertStringStartsWith( 'https://secure.wayforpay.com/', $answer['url'] );
			} else {
				$this->assertSame( 1113, (int) ( $answer['reasonCode'] ?? 0 ) );
			}
		}
	}

	public function test_check_status_request_and_answer_signatures(): void {
		$request                      = array(
			'transactionType' => 'CHECK_STATUS',
			'merchantAccount' => $this->account,
			'orderReference'  => '1-' . time(),
			'apiVersion'      => 1,
		);
		$request['merchantSignature'] = Signature::sign( $request, Signature::CHECK, $this->key );

		$answer = self::post( Keys::URL_API, (string) json_encode( $request ), 'application/json' );

		$this->assertSame( 1127, (int) ( $answer['reasonCode'] ?? 0 ) );
		$this->assertTrue( Signature::equals( Signature::sign( $answer, Signature::CALLBACK, $this->key ), $answer['merchantSignature'] ?? null ) );
	}
}
