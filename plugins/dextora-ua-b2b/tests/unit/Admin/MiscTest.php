<?php
/**
 * T-B2B-39 (list filter uses meta query args), 7-R (masked recipient), T-B2B-06 (unit part:
 * block rules and the Store API last check), SR-B2B-02 for block copies.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Admin;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Brain\Monkey\Functions;
use Dextora\B2B\Admin\OrderActions;
use Dextora\B2B\Admin\OrdersList;
use Dextora\B2B\Checkout\BlockCheckout;
use Dextora\B2B\Checkout\BusinessInput;
use Dextora\B2B\SettingsSchema;
use Dextora\B2B\Support\Keys;
use Dextora\B2B\Tests\Unit\TestCase;
use Dextora\B2B\Tests\Unit\Support\FakeOrder;
use Dextora\Core\Lib\Validate\Validators;

/**
 * @covers \Dextora\B2B\Admin\OrdersList
 * @covers \Dextora\B2B\Admin\OrderActions
 * @covers \Dextora\B2B\Checkout\BlockCheckout
 * @covers \Dextora\B2B\Checkout\OrderData
 */
final class MiscTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'get_current_user_id' )->justReturn( 0 );
	}

	public function test_orders_filter_clause(): void {
		self::assertSame(
			array(
				'key'   => Keys::META_IS_BUSINESS,
				'value' => 'yes',
			),
			OrdersList::meta_clause()
		);
		self::assertSame( array( 'x' => 1 ), ( new OrdersList() )->query_args( array( 'x' => 1 ) ), 'No filter without the select.' );
	}

	public function test_mask(): void {
		self::assertSame( 'j***@example.com', OrderActions::mask( 'john@example.com' ) );
		self::assertSame( '***', OrderActions::mask( 'invalid' ) );
		self::assertSame( '***', OrderActions::mask( '@example.com' ) );
	}

	public function test_block_rules(): void {
		$on  = BlockCheckout::when_business( true );
		$off = BlockCheckout::when_business( false );

		self::assertSame( array( 'const' => true ), $on['checkout']['properties']['additional_fields']['properties'][ Keys::FIELD_IS_BUSINESS ] );
		self::assertSame( array( Keys::FIELD_IS_BUSINESS ), $on['checkout']['properties']['additional_fields']['required'] );
		self::assertArrayHasKey( 'not', $off['checkout']['properties']['additional_fields'] );
	}

	/**
	 * Block checkout with settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	private function block( array $settings = array() ): BlockCheckout {
		$values = array_merge( SettingsSchema::DEFAULTS, $settings );

		return new BlockCheckout(
			new BusinessInput( new Validators() ),
			static function () use ( $values ): array {
				return $values;
			}
		);
	}

	/**
	 * Store API request.
	 *
	 * @param array<string, mixed> $fields  Additional fields.
	 * @param array<string, mixed> $billing Billing address.
	 */
	private function request( array $fields, array $billing ): \WP_REST_Request {
		$request = new \WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_param( 'additional_fields', $fields );
		$request->set_param( 'billing_address', $billing );

		return $request;
	}

	/**
	 * Bad Store API values.
	 *
	 * @return array<string, array{0: array<string, mixed>, 1: array<string, string>, 2: string}>
	 */
	public function store_api_cases(): array {
		return array(
			'invalid code'    => array(
				array(
					Keys::FIELD_IS_BUSINESS => true,
					Keys::FIELD_TAX_CODE    => '12345677',
				),
				array( 'company' => 'ACME' ),
				'dextora_ua_b2b_tax_code',
			),
			'no company'      => array(
				array(
					Keys::FIELD_IS_BUSINESS => true,
					Keys::FIELD_TAX_CODE    => '43005393',
				),
				array( 'company' => '' ),
				'dextora_ua_b2b_company',
			),
			'no code'         => array( array( Keys::FIELD_IS_BUSINESS => true ), array( 'company' => 'ACME' ), 'dextora_ua_b2b_tax_code' ),
			'bad phone in UA' => array(
				array(),
				array(
					'country' => 'UA',
					'phone'   => '+380 12',
				),
				'dextora_ua_b2b_phone',
			),
		);
	}

	/**
	 * @dataProvider store_api_cases
	 *
	 * @param array<string, mixed>  $fields  Additional fields.
	 * @param array<string, string> $billing Billing address.
	 * @param string                $code    Error code.
	 */
	public function test_store_api_request_with_bad_values_is_a_400( array $fields, array $billing, string $code ): void {
		$order = new FakeOrder();

		try {
			$this->block()->update_order( $order, $this->request( $fields, $billing ) );
			self::fail( 'No exception.' );
		} catch ( RouteException $e ) {
			self::assertSame( $code, $e->getErrorCode() );
			self::assertSame( 400, $e->getCode() );
		}
		self::assertArrayNotHasKey( Keys::META_TAX_CODE, $order->meta );
	}

	public function test_store_api_valid_and_switch_off(): void {
		$order = new FakeOrder();
		$this->block()->update_order(
			$order,
			$this->request(
				array(
					Keys::FIELD_IS_BUSINESS => true,
					Keys::FIELD_TAX_CODE    => '4300 5393',
				),
				array(
					'company' => 'ACME',
					'country' => 'UA',
					'phone'   => '050 123 45 67',
				)
			)
		);
		self::assertSame( 'yes', $order->meta[ Keys::META_IS_BUSINESS ] );
		self::assertSame( '43005393', $order->meta[ Keys::META_TAX_CODE ] );
		self::assertSame( '+380501234567', $order->props['billing']['phone'] );

		$off = new FakeOrder();
		$off->meta[ Keys::WC_FIELD_PREFIX . Keys::FIELD_TAX_CODE ] = 'junk';
		$this->block()->update_order( $off, $this->request( array( Keys::FIELD_TAX_CODE => 'junk' ), array() ) );
		self::assertSame( 'no', $off->meta[ Keys::META_IS_BUSINESS ] );
		self::assertArrayNotHasKey( Keys::META_TAX_CODE, $off->meta );
		self::assertArrayNotHasKey( Keys::WC_FIELD_PREFIX . Keys::FIELD_TAX_CODE, $off->meta, 'The WooCommerce copy is removed.' );
	}

	public function test_location_validation_and_mirror(): void {
		$errors = new \WP_Error();
		$this->block( array( 'vat_field' => true ) )->validate_order_fields(
			$errors,
			array(
				Keys::FIELD_IS_BUSINESS => true,
				Keys::FIELD_TAX_CODE    => '43005393',
				Keys::FIELD_VAT_NUMBER  => '000321012345',
			)
		);
		self::assertSame( array( 'dextora_ua_b2b_vat_number' ), $errors->get_error_codes() );

		$order = new FakeOrder();
		$block = $this->block();
		$block->mirror( Keys::FIELD_TAX_CODE, 'bad', 'other', $order );
		self::assertArrayNotHasKey( Keys::META_TAX_CODE, $order->meta, 'Invalid values are not mirrored.' );
		$block->mirror( Keys::FIELD_TAX_CODE, '43005393', 'other', $order );
		self::assertSame( '43005393', $order->meta[ Keys::META_TAX_CODE ] );
		$block->mirror( Keys::FIELD_IS_BUSINESS, false, 'other', $order );
		self::assertArrayNotHasKey( Keys::META_TAX_CODE, $order->meta );
		self::assertNull( $block->validate_tax_code( '43005393' ) );
		self::assertInstanceOf( \WP_Error::class, $block->validate_tax_code( '43005394' ) );
	}
}
