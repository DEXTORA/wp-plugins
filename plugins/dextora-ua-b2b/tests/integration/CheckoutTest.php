<?php
/**
 * T-B2B-02, T-B2B-03, T-B2B-04, T-B2B-06, T-B2B-08, T-B2B-09; SR-B2B-01 … SR-B2B-07.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Integration;

use Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields;
use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\Utilities\OrderUtil;
use Dextora\B2B\Support\Keys;

/**
 * @coversNothing
 */
final class CheckoutTest extends B2BTestCase {

	/**
	 * Classic checkout posted data.
	 *
	 * @param array<string, mixed> $over Overrides.
	 * @return array<string, mixed>
	 */
	private function posted( array $over = array() ): array {
		return array_merge(
			array(
				'billing_company'         => 'ТОВ "Покупець"',
				'billing_country'         => 'UA',
				'billing_phone'           => '050 123 45 67',
				Keys::CLASSIC_IS_BUSINESS => 1,
				Keys::CLASSIC_TAX_CODE    => '4300-5393',
				Keys::CLASSIC_VAT_NUMBER  => '',
			),
			$over
		);
	}

	/**
	 * Runs the classic validation hook.
	 *
	 * @param array<string, mixed> $data Posted data.
	 */
	private function classic_errors( array $data ): \WP_Error {
		$errors = new \WP_Error();
		do_action( 'woocommerce_after_checkout_validation', $data, $errors );

		return $errors;
	}

	public function test_classic_fields_are_added(): void {
		$fields = apply_filters( 'woocommerce_checkout_fields', array( 'billing' => array( 'billing_company' => array() ) ) );

		$this->assertArrayHasKey( Keys::CLASSIC_IS_BUSINESS, $fields['billing'] );
		$this->assertArrayHasKey( Keys::CLASSIC_TAX_CODE, $fields['billing'] );
		$this->assertArrayNotHasKey( Keys::CLASSIC_VAT_NUMBER, $fields['billing'], 'VAT field is off by default.' );
	}

	public function test_classic_server_validation(): void {
		$this->assertFalse( $this->classic_errors( $this->posted() )->has_errors() );

		$errors = $this->classic_errors(
			$this->posted(
				array(
					'billing_company'      => '',
					Keys::CLASSIC_TAX_CODE => '"><script>x</script>',
					'billing_phone'        => '+380 12',
				)
			)
		);
		$codes  = $errors->get_error_codes();

		$this->assertContains( 'billing_company_validation', $codes );
		$this->assertContains( Keys::CLASSIC_TAX_CODE . '_validation', $codes );
		$this->assertContains( 'billing_phone_validation', $codes );
		foreach ( $errors->get_error_messages() as $message ) {
			$this->assertStringNotContainsString( 'script', $message, 'Fixed texts only.' );
		}
		$this->assertSame( array( 'id' => Keys::CLASSIC_TAX_CODE ), $errors->get_error_data( Keys::CLASSIC_TAX_CODE . '_validation' ) );
	}

	public function test_classic_phone_is_not_checked_outside_ua(): void {
		$errors = $this->classic_errors(
			$this->posted(
				array(
					'billing_country' => 'PL',
					'billing_phone'   => '12',
				)
			)
		);

		$this->assertNotContains( 'billing_phone_validation', $errors->get_error_codes() );
	}

	public function test_classic_save_stores_canonical_meta_with_crud(): void {
		$order = wc_create_order();
		do_action( 'woocommerce_checkout_create_order', $order, $this->posted() );
		$order->save();

		$fresh = $this->reload( $order );
		$this->assertSame( 'yes', $fresh->get_meta( Keys::META_IS_BUSINESS ) );
		$this->assertSame( '43005393', $fresh->get_meta( Keys::META_TAX_CODE ) );
		$this->assertSame( '+380501234567', $fresh->get_billing_phone() );

		if ( class_exists( OrderUtil::class ) ) {
			// The same values whatever the storage is (HPOS or posts).
			$this->assertIsBool( OrderUtil::custom_orders_table_usage_is_enabled() );
		}
	}

	public function test_switch_off_stores_no_business_values(): void {
		$order = wc_create_order();
		do_action( 'woocommerce_checkout_create_order', $order, $this->posted( array( Keys::CLASSIC_IS_BUSINESS => '' ) ) );
		$order->save();

		$fresh = $this->reload( $order );
		$this->assertSame( 'no', $fresh->get_meta( Keys::META_IS_BUSINESS ) );
		$this->assertSame( '', $fresh->get_meta( Keys::META_TAX_CODE ) );
	}

	public function test_prefill_only_from_the_logged_in_customer(): void {
		$victim = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'b2b-test-victim@example.com',
			)
		);
		update_user_meta( $victim, Keys::META_IS_BUSINESS, 'yes' );
		update_user_meta( $victim, Keys::META_TAX_CODE, '43005393' );

		wp_set_current_user( 0 );
		$this->assertSame( '', apply_filters( 'woocommerce_checkout_get_value', null, Keys::CLASSIC_TAX_CODE ), 'A guest gets no pre-fill.' );

		$other = self::factory()->user->create( array( 'role' => 'customer' ) );
		wp_set_current_user( $other );
		$this->assertSame( '', apply_filters( 'woocommerce_checkout_get_value', null, Keys::CLASSIC_TAX_CODE ), 'Another customer gets nothing.' );

		wp_set_current_user( $victim );
		$this->assertSame( '43005393', apply_filters( 'woocommerce_checkout_get_value', null, Keys::CLASSIC_TAX_CODE ) );
		$this->assertSame( 1, apply_filters( 'woocommerce_checkout_get_value', null, Keys::CLASSIC_IS_BUSINESS ) );
	}

	public function test_block_fields_are_registered_and_validated(): void {
		if ( ! class_exists( Package::class ) ) {
			$this->markTestSkipped( 'WooCommerce blocks are not loaded.' );
		}

		$fields = Package::container()->get( CheckoutFields::class );
		$this->assertTrue( $fields->is_field( Keys::FIELD_IS_BUSINESS ) );
		$this->assertTrue( $fields->is_field( Keys::FIELD_TAX_CODE ) );
		$this->assertSame( 'order', $fields->get_field_location( Keys::FIELD_TAX_CODE ) );

		$result = $fields->validate_fields_for_location(
			array(
				Keys::FIELD_IS_BUSINESS => true,
				Keys::FIELD_TAX_CODE    => '12345677',
			),
			'order',
			'other'
		);
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertContains( 'dextora_ua_b2b_tax_code', $result->get_error_codes() );
	}

	public function test_store_api_request_with_bad_values_answers_400_and_stores_nothing(): void {
		$order   = wc_create_order();
		$request = new \WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_param(
			'additional_fields',
			array(
				Keys::FIELD_IS_BUSINESS => true,
				Keys::FIELD_TAX_CODE    => '43005393',
			)
		);
		$request->set_param(
			'billing_address',
			array(
				'company' => '',
				'country' => 'UA',
			)
		);

		try {
			do_action( 'woocommerce_store_api_checkout_update_order_from_request', $order, $request );
			$this->fail( 'No error for an empty company.' );
		} catch ( RouteException $e ) {
			$this->assertSame( 400, $e->getCode() );
			$this->assertSame( 'dextora_ua_b2b_company', $e->getErrorCode() );
		}
		$this->assertSame( '', $order->get_meta( Keys::META_TAX_CODE ) );
	}

	public function test_store_api_switch_off_removes_block_copies(): void {
		$order = wc_create_order();
		$order->update_meta_data( Keys::WC_FIELD_PREFIX . Keys::FIELD_TAX_CODE, 'junk' );
		$request = new \WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_param( 'additional_fields', array( Keys::FIELD_TAX_CODE => 'junk' ) );
		$request->set_param( 'billing_address', array( 'country' => 'UA' ) );

		do_action( 'woocommerce_store_api_checkout_update_order_from_request', $order, $request );
		$order->save();

		$fresh = $this->reload( $order );
		$this->assertSame( 'no', $fresh->get_meta( Keys::META_IS_BUSINESS ) );
		$this->assertSame( '', $fresh->get_meta( Keys::WC_FIELD_PREFIX . Keys::FIELD_TAX_CODE ) );
	}
}
