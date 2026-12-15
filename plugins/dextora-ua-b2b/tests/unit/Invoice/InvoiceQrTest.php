<?php
/**
 * T-B2B-07 (amount from the stored order), T-B2B-19 (constant prefix), T-B2B-20 (control
 * characters), T-B2B-21 (decoded QR equals the invoice text), T-B2B-22 (over-long payload).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

use Dextora\B2B\Invoice\InvoiceBuilder;
use Dextora\B2B\Invoice\InvoiceData;
use Dextora\B2B\Invoice\Money;
use Dextora\B2B\Invoice\QrFactory;
use Dextora\B2B\SettingsSchema;
use Dextora\B2B\Support\Keys;
use Dextora\B2B\Tests\Unit\TestCase;
use Dextora\B2B\Tests\Unit\Support\FakeOrder;
use Dextora\B2B\Tests\Unit\Support\FakeItem;
use Dextora\B2B\Tests\Unit\Support\FakeProduct;
use Dextora\Core\Lib\Qr\NbuQr;
use Dextora\Core\Lib\VendorAutoload;
use Dextora\Core\Vendor\chillerlan\QRCode\QRCode;

/**
 * @covers \Dextora\B2B\Invoice\InvoiceBuilder
 * @covers \Dextora\B2B\Invoice\InvoiceData
 * @covers \Dextora\B2B\Invoice\QrFactory
 */
final class InvoiceQrTest extends TestCase {

	/**
	 * Settings.
	 *
	 * @param array<string, mixed> $over Overrides.
	 * @return array<string, mixed>
	 */
	private function settings( array $over = array() ): array {
		return array_merge(
			SettingsSchema::DEFAULTS,
			array(
				'supplier_name'  => 'ТОВ "Тест-Постачальник"',
				'supplier_code'  => '00032106',
				'supplier_iban'  => 'UA213223130000026007233566001',
				'supplier_bank'  => 'АТ "Тестбанк"',
				'invoice_prefix' => 'INV-',
			),
			$over
		);
	}

	private function order(): FakeOrder {
		$order                                 = new FakeOrder();
		$order->props['total']                 = '3194.72';
		$order->props['total_tax']             = '0';
		$order->props['shipping_total']        = '100.00';
		$order->props['billing']               = array(
			'company'    => '<img src="https://attacker.example/x"> ТОВ "Покупець"',
			'first_name' => 'Іван',
			'last_name'  => 'Петренко',
			'city'       => 'Київ',
			'phone'      => '+380501234567',
		);
		$order->meta[ Keys::META_IS_BUSINESS ] = 'yes';
		$order->meta[ Keys::META_TAX_CODE ]    = '43005393';
		$product                               = new FakeProduct();
		$product->attrs['unit']                = 'кг';
		$order->items['line_item']             = array(
			new FakeItem(
				array(
					'name'    => "Товар\r\nз переносом",
					'qty'     => 2,
					'total'   => '3094.72',
					'product' => $product,
				)
			),
		);

		return $order;
	}

	/**
	 * Invoice data.
	 *
	 * @param FakeOrder|null        $order    Order.
	 * @param array<string, mixed> $settings Setting overrides.
	 */
	private function data( ?FakeOrder $order = null, array $settings = array() ): InvoiceData {
		return ( new InvoiceBuilder() )->build( $order ?? $this->order(), $this->settings( $settings ), 'INV-7', '2026-12-15' );
	}

	public function test_builder_uses_stored_totals_in_minor_units(): void {
		$data = $this->data();

		self::assertSame( 319472, $data->total );
		self::assertSame( 'UAH', $data->currency );
		self::assertSame( '2026-12-18', $data->valid_until );
		self::assertSame( 'Оплата за рахунком № INV-7 від 15.12.2026, без ПДВ', $data->purpose );
		self::assertSame( '43005393', $data->buyer['code'] );
		self::assertSame( 'Товар з переносом', $data->lines[0]['name'] );
		self::assertSame( 'кг', $data->lines[0]['unit'] );
		self::assertSame( 154736, $data->lines[0]['price'] );
		self::assertSame( 'Доставка', $data->lines[1]['name'] );
		self::assertSame( $data->total, array_sum( array_column( $data->lines, 'sum' ) ) );
	}

	public function test_private_person_gets_no_codes(): void {
		$order                                 = $this->order();
		$order->meta[ Keys::META_IS_BUSINESS ] = 'no';

		$data = $this->data( $order );

		self::assertSame( 'Іван Петренко', $data->buyer['name'] );
		self::assertSame( '', $data->buyer['code'] );
	}

	public function test_qr_equals_invoice_text_after_decode(): void {
		$data                    = $this->data();
		list( $payload, $error ) = ( new QrFactory( new NbuQr() ) )->build( $data, $this->settings() );

		self::assertSame( '', $error );
		self::assertNotNull( $payload );
		self::assertStringStartsWith( 'https://bank.gov.ua/qr/', $payload->url() );

		$fields = $payload->fields();
		self::assertSame( $data->supplier['name'], $fields['recipient'] );
		self::assertSame( $data->supplier['iban'], $fields['iban'] );
		self::assertSame( $data->supplier['code'], $fields['recipient_code'] );
		self::assertSame( $data->purpose, $fields['purpose'] );
		self::assertSame( 'UAH3194.72', $fields['amount'] );
		self::assertSame( Money::format( $data->total ), str_replace( '.', ',', number_format( 3194.72, 2, '.', ' ' ) ) );

		VendorAutoload::ensure();
		$image = ( new QrFactory( new NbuQr() ) )->image( $payload );
		self::assertNotNull( $image );
		self::assertSame( 'png', $image[1] );
		$decoded = (string) ( new QRCode() )->readFromBlob( $image[0] );
		self::assertSame( $payload->url(), $decoded );

		$bytes = sodium_base642bin( substr( $decoded, strlen( 'https://bank.gov.ua/qr/' ) ), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING );
		$lines = explode( "\n", (string) iconv( 'windows-1251', 'UTF-8', $bytes ) );
		self::assertSame( 'BCD', $lines[0] );
		self::assertSame( $data->supplier['name'], $lines[5] );
		self::assertSame( $data->supplier['iban'], $lines[6] );
		self::assertSame( 'UAH3194.72', $lines[7] );
		self::assertSame( $data->supplier['code'], $lines[8] );
		self::assertSame( $data->purpose, $lines[11] );
	}

	public function test_format_003_uses_number_and_validity(): void {
		list( $payload, $error ) = ( new QrFactory( new NbuQr() ) )->build(
			$this->data(),
			$this->settings(
				array(
					'qr_format'           => '003',
					'qr_category_purpose' => 'SUPP/SUPP',
				)
			)
		);

		self::assertSame( '', $error );
		self::assertNotNull( $payload );
		self::assertStringStartsWith( 'https://qr.bank.gov.ua/', $payload->url() );
		self::assertSame( 'INV-7', $payload->fields()['reference'] );
		self::assertSame( '261218235959', $payload->fields()['valid_until'] );
	}

	public function test_format_003_without_category_gets_no_qr(): void {
		list( $payload, $error ) = ( new QrFactory( new NbuQr() ) )->build( $this->data(), $this->settings( array( 'qr_format' => '003' ) ) );

		self::assertNull( $payload );
		self::assertStringStartsWith( 'category_purpose:', $error );
	}

	public function test_control_characters_never_shift_fields(): void {
		$data            = $this->data( null, array( 'supplier_name' => "ТОВ\nIBAN UA00\r\nТест" ) );
		list( $payload ) = ( new QrFactory( new NbuQr() ) )->build( $data, $this->settings( array( 'supplier_name' => "ТОВ\nIBAN UA00\r\nТест" ) ) );

		self::assertNotNull( $payload );
		$lines = explode( "\n", (string) iconv( 'windows-1251', 'UTF-8', $payload->bytes() ) );
		// 13 elements, each ends with LF (element 13 is empty): 14 parts after the split.
		self::assertCount( 14, $lines );
		self::assertSame( 'ТОВ IBAN UA00 Тест', $lines[5] );
		self::assertSame( 'UA213223130000026007233566001', $lines[6] );
		self::assertSame( 'ТОВ IBAN UA00 Тест', $payload->fields()['recipient'] );
	}

	public function test_non_uah_gets_no_qr(): void {
		$order                    = $this->order();
		$order->props['currency'] = 'USD';

		list( $payload, $error ) = ( new QrFactory( new NbuQr() ) )->build( $this->data( $order ), $this->settings() );

		self::assertNull( $payload );
		self::assertSame( QrFactory::ERROR_CURRENCY, $error );
	}

	public function test_disabled_qr(): void {
		list( $payload, $error ) = ( new QrFactory( new NbuQr() ) )->build( $this->data(), $this->settings( array( 'qr_enabled' => false ) ) );

		self::assertNull( $payload );
		self::assertSame( QrFactory::ERROR_DISABLED, $error );
	}

	public function test_over_long_payload_is_not_cut(): void {
		$long = 'Оплата {number} ' . str_repeat( 'довгий текст ', 30 );
		$data = $this->data( null, array( 'payment_purpose' => $long ) );

		list( $payload, $error ) = ( new QrFactory( new NbuQr() ) )->build( $data, $this->settings( array( 'payment_purpose' => $long ) ) );

		self::assertNull( $payload );
		self::assertNotSame( '', $error );
		self::assertStringContainsString( 'довгий текст довгий текст', $data->purpose, 'The invoice keeps the full purpose.' );
	}

	public function test_hashes_change_with_payee_and_content(): void {
		$a = InvoiceBuilder::payee_hash( $this->settings() );
		self::assertNotSame( $a, InvoiceBuilder::payee_hash( $this->settings( array( 'supplier_iban' => 'UA903052992990004149123456789' ) ) ) );

		$order                 = $this->order();
		$before                = InvoiceBuilder::content_hash( $this->data( $order ) );
		$order->props['total'] = '1.00';
		self::assertNotSame( $before, InvoiceBuilder::content_hash( $this->data( $order ) ) );
	}
}
