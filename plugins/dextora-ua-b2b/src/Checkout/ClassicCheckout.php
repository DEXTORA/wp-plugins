<?php
/**
 * Business fields in the classic (shortcode) checkout (spec §4.1).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Checkout;

use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Fields through woocommerce_checkout_fields; server validation in
 * woocommerce_after_checkout_validation; save with WC_Order CRUD in woocommerce_checkout_create_order.
 * The script only shows and hides fields and formats the phone; the server decides (SR-B2B-03).
 */
final class ClassicCheckout {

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
		add_filter( 'woocommerce_checkout_fields', array( $this, 'fields' ), 20, 1 );
		add_filter( 'woocommerce_checkout_get_value', array( $this, 'get_value' ), 10, 2 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 10, 0 );
	}

	/**
	 * Adds the business fields to the billing group.
	 *
	 * @param mixed $fields Checkout fields.
	 * @return mixed
	 */
	public function fields( $fields ) {
		$settings = ( $this->settings )();
		if ( ! is_array( $fields ) || ! isset( $fields['billing'] ) || ! is_array( $fields['billing'] ) || true !== $settings['fields_enabled'] ) {
			return $fields;
		}

		// The company name is needed when the switch is on: keep the field even when it is hidden in the Customizer.
		if ( ! isset( $fields['billing']['billing_company'] ) ) {
			$fields['billing']['billing_company'] = array(
				'label'    => __( 'Company name', 'dextora-ua-b2b' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 30,
			);
		}

		$fields['billing'][ Keys::CLASSIC_IS_BUSINESS ] = array(
			'type'     => 'checkbox',
			'label'    => __( 'I buy as a business', 'dextora-ua-b2b' ),
			'required' => false,
			'class'    => array( 'form-row-wide', 'dextora-ua-b2b-switch' ),
			'priority' => 25,
		);

		$fields['billing'][ Keys::CLASSIC_TAX_CODE ] = array(
			'type'              => 'text',
			'label'             => __( 'EDRPOU or RNOKPP', 'dextora-ua-b2b' ),
			'required'          => false,
			'class'             => array( 'form-row-wide', 'dextora-ua-b2b-field' ),
			'priority'          => 31,
			'custom_attributes' => array(
				'inputmode' => 'numeric',
				'maxlength' => '14',
			),
		);

		if ( true === $settings['vat_field'] ) {
			$fields['billing'][ Keys::CLASSIC_VAT_NUMBER ] = array(
				'type'              => 'text',
				'label'             => __( 'VAT payer number', 'dextora-ua-b2b' ),
				'required'          => false,
				'class'             => array( 'form-row-wide', 'dextora-ua-b2b-field' ),
				'priority'          => 32,
				'custom_attributes' => array(
					'inputmode' => 'numeric',
					'maxlength' => '16',
				),
			);
		}

		return $fields;
	}

	/**
	 * Pre-fill from the logged-in customer's meta only (SR-B2B-06).
	 *
	 * @param mixed $value Value from other filters.
	 * @param mixed $input Field key.
	 * @return mixed
	 */
	public function get_value( $value, $input ) {
		if ( ! in_array( $input, array( Keys::CLASSIC_IS_BUSINESS, Keys::CLASSIC_TAX_CODE, Keys::CLASSIC_VAT_NUMBER ), true ) ) {
			return $value;
		}

		$prefill = OrderData::prefill();
		switch ( $input ) {
			case Keys::CLASSIC_IS_BUSINESS:
				return $prefill['is_business'] ? 1 : 0;
			case Keys::CLASSIC_TAX_CODE:
				return $prefill['tax_code'];
			default:
				return $prefill['vat_number'];
		}
	}

	/**
	 * Server validation (SR-B2B-01, SR-B2B-03, SR-B2B-07).
	 *
	 * @param mixed $data   Posted data (sanitised by WooCommerce).
	 * @param mixed $errors WP_Error.
	 */
	public function validate( $data, $errors ): void {
		if ( ! is_array( $data ) || ! $errors instanceof \WP_Error ) {
			return;
		}

		$settings = ( $this->settings )();

		if ( true === $settings['fields_enabled'] ) {
			$result = $this->input->check( self::business_input( $data ), true === $settings['vat_field'] );
			$keys   = array(
				'company'    => 'billing_company',
				'tax_code'   => Keys::CLASSIC_TAX_CODE,
				'vat_number' => Keys::CLASSIC_VAT_NUMBER,
			);
			foreach ( $result['errors'] as $field => $code ) {
				$key = $keys[ $field ] ?? $field;
				$errors->add( $key . '_validation', Messages::text( $code ), array( 'id' => $key ) );
			}
		}

		$phone = $this->phone( $data, $settings );
		if ( false === $phone ) {
			$errors->add( 'billing_phone_validation', Messages::text( BusinessInput::ERR_PHONE_INVALID ), array( 'id' => 'billing_phone' ) );
		}
	}

	/**
	 * Saves the checked values on the order (SR-B2B-05) and for the pre-fill.
	 *
	 * @param mixed $order Order.
	 * @param mixed $data  Posted data.
	 */
	public function save( $order, $data ): void {
		if ( ! $order instanceof \WC_Order || ! is_array( $data ) ) {
			return;
		}

		$settings = ( $this->settings )();

		if ( true === $settings['fields_enabled'] ) {
			$result = $this->input->check( self::business_input( $data ), true === $settings['vat_field'] );
			if ( array() === $result['errors'] ) {
				OrderData::store( $order, $result['values'] );
				OrderData::remember( $order, $result['values'] );
			}
		}

		$phone = $this->phone( $data, $settings );
		if ( is_string( $phone ) ) {
			$order->set_billing_phone( $phone );
		}
	}

	/**
	 * Script for the switch and the phone mask: classic checkout page only.
	 */
	public function enqueue(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout' ) ) ) {
			return;
		}

		$settings = ( $this->settings )();
		wp_enqueue_script(
			'dextora-ua-b2b-checkout',
			plugins_url( 'assets/js/checkout-classic.js', \Dextora\B2B\FILE ),
			array(),
			\Dextora\B2B\VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'dextora-ua-b2b-checkout',
			'dextoraUaB2bCheckout',
			array(
				'switchId' => Keys::CLASSIC_IS_BUSINESS,
				'fields'   => array( Keys::CLASSIC_TAX_CODE, Keys::CLASSIC_VAT_NUMBER, 'billing_company' ),
				'mask'     => 'validate_mask' === $settings['phone_check'] ? '1' : '0',
			)
		);
	}

	/**
	 * Business input from the posted data.
	 *
	 * @param array<mixed> $data Posted data.
	 * @return array<string, mixed>
	 */
	private static function business_input( array $data ): array {
		return array(
			'is_business' => $data[ Keys::CLASSIC_IS_BUSINESS ] ?? false,
			'company'     => $data['billing_company'] ?? '',
			'tax_code'    => $data[ Keys::CLASSIC_TAX_CODE ] ?? '',
			'vat_number'  => $data[ Keys::CLASSIC_VAT_NUMBER ] ?? '',
		);
	}

	/**
	 * Phone check for the billing country UA.
	 *
	 * @param array<mixed>         $data     Posted data.
	 * @param array<string, mixed> $settings Settings.
	 * @return string|bool|null Normalised phone, false when not valid, null when not checked.
	 */
	private function phone( array $data, array $settings ) {
		if ( 'off' === $settings['phone_check'] || 'UA' !== ( $data['billing_country'] ?? '' ) ) {
			return null;
		}

		$raw = $data['billing_phone'] ?? '';
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return null;
		}

		$phone = $this->input->phone( $raw );

		return null === $phone ? false : $phone;
	}
}
