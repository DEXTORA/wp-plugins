<?php
/**
 * Business fields in the block checkout: Additional Checkout Fields API (spec §4.2) [S7].
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Checkout;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Location "order" (values are saved on the order only; decision recorded in the spec §4.2).
 *
 * Server checks (SR-B2B-04): validate_callback per field, the location hook for the cross-field
 * rules, and a last check in woocommerce_store_api_checkout_update_order_from_request that answers
 * 400 for a direct Store API request. The JSON Schema rules (required/hidden) are UX only.
 */
final class BlockCheckout {

	/**
	 * Checks.
	 *
	 * @var BusinessInput
	 */
	private BusinessInput $input;

	/**
	 * Settings provider.
	 *
	 * @var callable(): array<string, mixed>
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param BusinessInput $input    Checks.
	 * @param callable      $settings Settings provider.
	 * @phpstan-param callable(): array<string, mixed> $settings
	 */
	public function __construct( BusinessInput $input, callable $settings ) {
		$this->input    = $input;
		$this->settings = $settings;
	}

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_init', array( $this, 'register_fields' ), 10, 0 );
		add_action( 'woocommerce_blocks_validate_location_order_fields', array( $this, 'validate_order_fields' ), 10, 3 );
		add_action( 'woocommerce_blocks_validate_location_address_fields', array( $this, 'validate_address_fields' ), 10, 3 );
		add_action( 'woocommerce_set_additional_field_value', array( $this, 'mirror' ), 10, 4 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'update_order' ), 10, 2 );
	}

	/**
	 * Registers the fields.
	 */
	public function register_fields(): void {
		$settings = ( $this->settings )();
		if ( true !== $settings['fields_enabled'] || ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'       => Keys::FIELD_IS_BUSINESS,
				'label'    => __( 'I buy as a business', 'dextora-ua-b2b' ),
				'location' => 'order',
				'type'     => 'checkbox',
			)
		);

		woocommerce_register_additional_checkout_field(
			array(
				'id'                => Keys::FIELD_TAX_CODE,
				'label'             => __( 'EDRPOU or RNOKPP', 'dextora-ua-b2b' ),
				'location'          => 'order',
				'type'              => 'text',
				'required'          => self::when_business( true ),
				'hidden'            => self::when_business( false ),
				'attributes'        => array(
					'autocomplete' => 'off',
					'maxLength'    => 14,
				),
				'sanitize_callback' => array( self::class, 'sanitize_code' ),
				'validate_callback' => array( $this, 'validate_tax_code' ),
			)
		);

		if ( true === $settings['vat_field'] ) {
			woocommerce_register_additional_checkout_field(
				array(
					'id'                => Keys::FIELD_VAT_NUMBER,
					'label'             => __( 'VAT payer number', 'dextora-ua-b2b' ),
					'location'          => 'order',
					'type'              => 'text',
					'required'          => false,
					'hidden'            => self::when_business( false ),
					'attributes'        => array(
						'autocomplete' => 'off',
						'maxLength'    => 16,
					),
					'sanitize_callback' => array( self::class, 'sanitize_code' ),
					'validate_callback' => array( $this, 'validate_vat_number' ),
				)
			);
		}
	}

	/**
	 * JSON Schema rule on the document object: the switch is on (true) or not on (false).
	 *
	 * @param bool $on Rule for "switch on".
	 * @return array<string, mixed>
	 */
	public static function when_business( bool $on ): array {
		$is_on = array(
			'properties' => array(
				Keys::FIELD_IS_BUSINESS => array( 'const' => true ),
			),
			'required'   => array( Keys::FIELD_IS_BUSINESS ),
		);

		return array(
			'checkout' => array(
				'properties' => array(
					'additional_fields' => $on ? $is_on : array( 'not' => $is_on ),
				),
			),
		);
	}

	/**
	 * Sanitize callback: keeps a string, trimmed. The checks run later.
	 *
	 * @param mixed $value Value.
	 */
	public static function sanitize_code( $value ): string {
		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * Per-field check of the tax code.
	 *
	 * @param mixed $value Value.
	 * @return \WP_Error|null
	 */
	public function validate_tax_code( $value ) {
		if ( '' === $value || null === $value ) {
			return null;
		}

		return null === $this->input->tax_code( $value )
			? new \WP_Error( 'dextora_ua_b2b_tax_code', Messages::text( BusinessInput::ERR_TAX_INVALID ) )
			: null;
	}

	/**
	 * Per-field check of the VAT number (format; the EDRPOU rule runs in the location check).
	 *
	 * @param mixed $value Value.
	 * @return \WP_Error|null
	 */
	public function validate_vat_number( $value ) {
		if ( '' === $value || null === $value ) {
			return null;
		}

		return null === $this->input->vat_number( $value, '' )
			? new \WP_Error( 'dextora_ua_b2b_vat_number', Messages::text( BusinessInput::ERR_VAT_INVALID ) )
			: null;
	}

	/**
	 * Cross-field rules of the order location (switch on → tax code required and valid; VAT rule).
	 *
	 * @param mixed $errors WP_Error.
	 * @param mixed $fields Posted values of the location.
	 * @param mixed $group  Group.
	 */
	public function validate_order_fields( $errors, $fields, $group = 'other' ): void {
		unset( $group );
		if ( ! $errors instanceof \WP_Error || ! is_array( $fields ) ) {
			return;
		}

		$settings = ( $this->settings )();
		if ( true !== $settings['fields_enabled'] ) {
			return;
		}

		$result = $this->input->check(
			array(
				'is_business' => $fields[ Keys::FIELD_IS_BUSINESS ] ?? false,
				// The company is checked with the billing address in update_order(); here only the codes.
				'company'     => 'checked-later',
				'tax_code'    => $fields[ Keys::FIELD_TAX_CODE ] ?? '',
				'vat_number'  => $fields[ Keys::FIELD_VAT_NUMBER ] ?? '',
			),
			true === $settings['vat_field']
		);

		foreach ( array(
			'tax_code'   => Keys::FIELD_TAX_CODE,
			'vat_number' => Keys::FIELD_VAT_NUMBER,
		) as $field => $key ) {
			if ( isset( $result['errors'][ $field ] ) ) {
				$errors->add( 'dextora_ua_b2b_' . $field, Messages::text( $result['errors'][ $field ] ), array( 'key' => $key ) );
			}
		}
	}

	/**
	 * Phone check of the billing address (billing country UA).
	 *
	 * @param mixed $errors WP_Error.
	 * @param mixed $fields Posted address values.
	 * @param mixed $group  "billing" or "shipping".
	 */
	public function validate_address_fields( $errors, $fields, $group = 'billing' ): void {
		if ( ! $errors instanceof \WP_Error || ! is_array( $fields ) || 'billing' !== $group ) {
			return;
		}

		$settings = ( $this->settings )();
		if ( 'off' === $settings['phone_check'] || 'UA' !== ( $fields['country'] ?? '' ) ) {
			return;
		}

		$phone = $fields['phone'] ?? '';
		if ( is_string( $phone ) && '' !== trim( $phone ) && null === $this->input->phone( $phone ) ) {
			$errors->add( 'dextora_ua_b2b_phone', Messages::text( BusinessInput::ERR_PHONE_INVALID ), array( 'key' => 'phone' ) );
		}
	}

	/**
	 * Mirror of the WooCommerce field copy to the canonical keys (spec §4.2, SR-B2B-05).
	 * Only valid values pass; update_order() decides the final state at checkout.
	 *
	 * @param mixed $key       Field id.
	 * @param mixed $value     Value.
	 * @param mixed $group     Group.
	 * @param mixed $wc_object Order or customer.
	 */
	public function mirror( $key, $value, $group, $wc_object ): void {
		unset( $group );
		if ( ! $wc_object instanceof \WC_Order || ! is_string( $key ) ) {
			return;
		}

		switch ( $key ) {
			case Keys::FIELD_IS_BUSINESS:
				$on = BusinessInput::truthy( $value );
				$wc_object->update_meta_data( Keys::META_IS_BUSINESS, $on ? 'yes' : 'no' );
				if ( ! $on ) {
					$wc_object->delete_meta_data( Keys::META_TAX_CODE );
					$wc_object->delete_meta_data( Keys::META_VAT_NUMBER );
				}
				break;
			case Keys::FIELD_TAX_CODE:
				$code = $this->input->tax_code( $value );
				if ( null !== $code ) {
					$wc_object->update_meta_data( Keys::META_TAX_CODE, $code );
				}
				break;
			case Keys::FIELD_VAT_NUMBER:
				$vat = $this->input->vat_number( $value, '' );
				if ( null !== $vat ) {
					$wc_object->update_meta_data( Keys::META_VAT_NUMBER, $vat );
				}
				break;
		}
	}

	/**
	 * Last check of a Store API checkout and the final canonical values (AC-B2B-10).
	 *
	 * @param mixed $order   Order.
	 * @param mixed $request WP_REST_Request.
	 * @throws RouteException HTTP 400 with a fixed text when a value is not valid.
	 */
	public function update_order( $order, $request ): void {
		if ( ! $order instanceof \WC_Order || ! $request instanceof \WP_REST_Request ) {
			return;
		}

		$settings = ( $this->settings )();
		$fields   = $request->get_param( 'additional_fields' );
		$fields   = is_array( $fields ) ? $fields : array();
		$billing  = $request->get_param( 'billing_address' );
		$billing  = is_array( $billing ) ? $billing : array();

		if ( true === $settings['fields_enabled'] ) {
			$result = $this->input->check(
				array(
					'is_business' => $fields[ Keys::FIELD_IS_BUSINESS ] ?? false,
					'company'     => $billing['company'] ?? $order->get_billing_company(),
					'tax_code'    => $fields[ Keys::FIELD_TAX_CODE ] ?? '',
					'vat_number'  => $fields[ Keys::FIELD_VAT_NUMBER ] ?? '',
				),
				true === $settings['vat_field']
			);

			// The first error answers the request (the per-field checks already ran).
			foreach ( $result['errors'] as $field => $code ) {
				throw new RouteException( esc_html( 'dextora_ua_b2b_' . $field ), esc_html( Messages::text( $code ) ), 400 );
			}

			OrderData::store( $order, $result['values'] );
			if ( ! $result['values']['is_business'] ) {
				OrderData::clear_block_copies( $order );
			}
			OrderData::remember( $order, $result['values'] );
		}

		if ( 'off' !== $settings['phone_check'] && 'UA' === ( $billing['country'] ?? '' ) ) {
			$raw = $billing['phone'] ?? '';
			if ( is_string( $raw ) && '' !== trim( $raw ) ) {
				$phone = $this->input->phone( $raw );
				if ( null === $phone ) {
					throw new RouteException( 'dextora_ua_b2b_phone', esc_html( Messages::text( BusinessInput::ERR_PHONE_INVALID ) ), 400 );
				}
				$order->set_billing_phone( $phone );
			}
		}
	}
}
