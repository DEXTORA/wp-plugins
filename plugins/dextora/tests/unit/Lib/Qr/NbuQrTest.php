<?php
/**
 * Tests of the NBU QR payload builder (SR-CORE-46, T-CORE-55; SR-B2B-16, T-B2B-19/20/22).
 *
 * Golden values: the expected links were computed independently with a Python
 * script that follows NBU Resolution No. 97 [S20] (cp1251 / UTF-8 bytes, LF line
 * ends, RFC 4648 Base64URL without padding). Codes and IBANs are synthetic.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Lib\Qr;

use Dextora\Core\Lib\Qr\Charset;
use Dextora\Core\Lib\Qr\NbuQr;
use Dextora\Core\Lib\Qr\NbuQrException;
use Dextora\Core\Lib\Qr\NbuQrPayload;
use Dextora\Core\Lib\Qr\PayloadEncoder;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Lib\Qr\NbuQr
 * @covers \Dextora\Core\Lib\Qr\NbuQrPayload
 * @covers \Dextora\Core\Lib\Qr\NbuQrException
 * @covers \Dextora\Core\Lib\Qr\PayloadEncoder
 * @covers \Dextora\Core\Lib\Qr\Charset
 */
final class NbuQrTest extends TestCase {

	private const IBAN      = 'UA469999990000026001234567890';
	private const EDRPOU    = '20413572';
	private const RNOKPP    = '1234567899';
	private const RECIPIENT = 'ТОВ «Тест-Постачальник»';
	private const PURPOSE   = 'Оплата замовлення DX-12345-7Q, без ПДВ';

	private const GOLDEN_002_CP1251 = 'https://bank.gov.ua/qr/QkNECjAwMgoyClVDVAoK0s7CIKvS5fHyLc_u8fLg9-Dr_O3o6rsKVUE0Njk5OTk5OTAwMDAwMjYwMDEyMzQ1Njc4OTAKVUFIMTU0Ny4zNgoyMDQxMzU3MgoKCs7v6-Dy4CDn4Ozu4uvl7e3_IERYLTEyMzQ1LTdRLCDh5ecgz8TCCgo';

	private const GOLDEN_002_UTF8 = 'https://bank.gov.ua/qr/QkNECjAwMgoxClVDVAoK0KLQntCSIMKr0KLQtdGB0YIt0J_QvtGB0YLQsNGH0LDQu9GM0L3QuNC6wrsKVUE0Njk5OTk5OTAwMDAwMjYwMDEyMzQ1Njc4OTAKVUFIMTU0Ny4zNgoyMDQxMzU3MgoKCtCe0L_Qu9Cw0YLQsCDQt9Cw0LzQvtCy0LvQtdC90L3RjyBEWC0xMjM0NS03USwg0LHQtdC3INCf0JTQkgoK';

	private const GOLDEN_002_NO_AMOUNT = 'https://bank.gov.ua/qr/QkNECjAwMgoyClVDVAoK0uXx8uXt6u4g0uXx8iDS5fHy7uLo9wpVQTQ2OTk5OTk5MDAwMDAyNjAwMTIzNDU2Nzg5MAoKMTIzNDU2Nzg5OQoKCs7v6-Dy4CDw4PXz7erzILkgMTcKCg';

	private const GOLDEN_003 = 'https://qr.bank.gov.ua/QkNECjAwMwoyClVDVAoK0s7CIKvS5fHyLc_u8fLg9-Dr_O3o6rsKVUE0Njk5OTk5OTAwMDAwMjYwMDEyMzQ1Njc4OTAKVUFIMTU0Ny4zNgoyMDQxMzU3MgpTVVBQL1NVUFAKSU5WLTIwMjYtMDAxNwrO7-vg8uAg8OD18-3q8yC5IElOVi0yMDI2LTAwMTcg4rPkIDE1LjAxLjIwMjYsIOHl5yDPxMIKCkZFRkYKMjYwMTMxMjM1OTU5CjI2MDExNTEyMDAwMApSRlU';

	/**
	 * Builder under test.
	 *
	 * @var NbuQr
	 */
	private NbuQr $qr;

	protected function setUp(): void {
		parent::setUp();
		$this->qr = new NbuQr();
	}

	/**
	 * Minimal valid input of format 002.
	 *
	 * @param array<string, mixed> $override Keys to change.
	 * @return array<string, mixed>
	 */
	private function input( array $override = array() ): array {
		return array_merge(
			array(
				'recipient'      => self::RECIPIENT,
				'iban'           => self::IBAN,
				'recipient_code' => self::EDRPOU,
				'amount'         => 154736,
				'purpose'        => self::PURPOSE,
			),
			$override
		);
	}

	/**
	 * Minimal valid input of format 003.
	 *
	 * @param array<string, mixed> $override Keys to change.
	 * @return array<string, mixed>
	 */
	private function input_003( array $override = array() ): array {
		return $this->input(
			array_merge(
				array(
					'format'           => NbuQr::FORMAT_003,
					'category_purpose' => 'SUPP/SUPP',
				),
				$override
			)
		);
	}

	/**
	 * Asserts that the build fails with a reason on a field.
	 *
	 * @param array<string, mixed> $input  Input.
	 * @param string               $field  Expected field.
	 * @param string               $reason Expected reason.
	 */
	private function assert_fails( array $input, string $field, string $reason ): void {
		try {
			$this->qr->build( $input );
		} catch ( NbuQrException $error ) {
			self::assertSame( $field, $error->get_field(), 'field' );
			self::assertSame( $reason, $error->get_reason(), 'reason' );
			return;
		}

		self::fail( 'NbuQrException expected.' );
	}

	public function test_golden_002_windows_1251(): void {
		$payload = $this->qr->build( $this->input() );

		self::assertSame( self::GOLDEN_002_CP1251, $payload->url() );
		self::assertSame( NbuQr::FORMAT_002, $payload->format() );
		self::assertSame( NbuQr::ENCODING_CP1251, $payload->encoding() );
		self::assertSame(
			array(
				'recipient'      => self::RECIPIENT,
				'iban'           => self::IBAN,
				'amount'         => 'UAH1547.36',
				'recipient_code' => self::EDRPOU,
				'purpose'        => self::PURPOSE,
			),
			$payload->fields()
		);
		self::assertSame( 'https://bank.gov.ua/qr/' . $payload->encoded(), $payload->url() );
	}

	public function test_golden_002_utf8(): void {
		$payload = $this->qr->build( $this->input( array( 'encoding' => NbuQr::ENCODING_UTF8 ) ) );

		self::assertSame( self::GOLDEN_002_UTF8, $payload->url() );
	}

	public function test_golden_002_without_amount_and_with_rnokpp(): void {
		$payload = $this->qr->build(
			$this->input(
				array(
					'recipient'      => 'Тестенко Тест Тестович',
					'recipient_code' => self::RNOKPP,
					'amount'         => null,
					'purpose'        => 'Оплата рахунку № 17',
				)
			)
		);

		self::assertSame( self::GOLDEN_002_NO_AMOUNT, $payload->url() );
		self::assertSame( '', $payload->fields()['amount'] );
	}

	public function test_golden_003_with_all_fields(): void {
		$payload = $this->qr->build(
			$this->input_003(
				array(
					'reference'       => 'INV-2026-0017',
					'purpose'         => 'Оплата рахунку № INV-2026-0017 від 15.01.2026, без ПДВ',
					'editable_fields' => array( 8 ),
					'valid_until'     => new \DateTimeImmutable( '2026-01-31 21:59:59', new \DateTimeZone( 'UTC' ) ),
					'created_at'      => new \DateTimeImmutable( '2026-01-15 10:00:00', new \DateTimeZone( 'UTC' ) ),
				)
			)
		);

		self::assertSame( self::GOLDEN_003, $payload->url() );
		self::assertSame( 'FEFF', $payload->fields()['lock_mask'] );
		self::assertSame( '260131235959', $payload->fields()['valid_until'] );
		self::assertSame( '260115120000', $payload->fields()['created_at'] );
		self::assertCount( 17, $payload->elements() );
	}

	public function test_payload_002_has_13_lf_terminated_elements(): void {
		$bytes = $this->qr->build( $this->input() )->bytes();

		self::assertSame( 13, substr_count( $bytes, "\n" ) );
		self::assertStringEndsWith( "\n\n", $bytes );
		self::assertStringNotContainsString( "\r", $bytes );
		self::assertSame( "BCD\n002\n2\nUCT\n\n", substr( $bytes, 0, 15 ) );
	}

	public function test_payload_003_ends_with_rfu_like_the_nbu_examples(): void {
		$bytes = $this->qr->build( $this->input_003() )->bytes();

		self::assertSame( 16, substr_count( $bytes, "\n" ) );
		self::assertStringEndsWith( "\nRFU", $bytes );
		self::assertStringStartsWith( "BCD\n003\n2\nUCT\n\n", $bytes );
	}

	/**
	 * NBU Resolution No. 97, Annex 3, example 3 (table 7 / table 8): the maximal
	 * 002 example. The example data use fictitious codes that fail the checksums,
	 * so the test calls the byte layer directly.
	 */
	public function test_byte_layer_reproduces_nbu_example_002_3(): void {
		$elements = array(
			'BCD',
			'002',
			'2',
			'UCT',
			'',
			'ТОВ “Магазин спеціалізованих будівельних матеріалів "Гайда працювати!"”',
			'UA783226690000026005012107133',
			'UAH124.45',
			'40723823',
			'',
			'',
			'Оплата за : цемент М500, Сітка стягуюча 10кв.м., плитка "Гармонія" 30 кв.м., рукавички садові 5пар, комплектуючі до газонокосилка "Наталка-2000"',
			'',
		);

		$bytes = PayloadEncoder::bytes( NbuQr::FORMAT_002, NbuQr::ENCODING_CP1251, $elements );

		self::assertSame(
			'QkNECjAwMgoyClVDVAoK0s7CIJPM4OPg5-jtIPHv5faz4Ouz5-7i4O3o9SDh8-Sz4uXr_O3o9SDs4PLl8LPg67PiICLD4Onk4CDv8OD2_uLg8ughIpQKVUE3ODMyMjY2OTAwMDAwMjYwMDUwMTIxMDcxMzMKVUFIMTI0LjQ1CjQwNzIzODIzCgoKzu_r4PLgIOfgIDog9uXs5e3yIMw1MDAsINGz8urgIPHy_-Pz_vfgIDEw6uIu7C4sIO_r6PLq4CAiw-Dw7O7ts_8iIDMwIOriLuwuLCDw8-rg4uj36ugg8eDk7uKzIDXv4PAsIOru7O_r5ery8_73syDk7iDj4Ofu7e7q7vHo6-rgICLN4PLg6-rgLTIwMDAiCgo',
			PayloadEncoder::base64url( $bytes )
		);
	}

	/**
	 * NBU Resolution No. 97, Annex 4, example 3 (table 7 / table 8), format 003.
	 */
	public function test_byte_layer_reproduces_nbu_example_003_3(): void {
		$elements = array(
			'BCD',
			'003',
			'2',
			'ICT',
			'',
			'ТОВ "Сільпо-Фуд"',
			'UA133071230000026006010423515',
			'UAH111',
			'40720198',
			'MP2B/GSCB',
			'№148/720/501',
			'Покупка товарів, №148/720/501.',
			'?<InstrForCdtrAgt><InstrInf>s148-p720</InstrInf></InstrForCdtrAgt>',
			'FFFF',
			'250921120000',
			'250129120000',
			'RFU',
		);

		$bytes = PayloadEncoder::bytes( NbuQr::FORMAT_003, NbuQr::ENCODING_CP1251, $elements );

		self::assertSame(
			'QkNECjAwMwoyCklDVAoK0s7CICLRs-v87-4t1PPkIgpVQTEzMzA3MTIzMDAwMDAyNjAwNjAxMDQyMzUxNQpVQUgxMTEKNDA3MjAxOTgKTVAyQi9HU0NCCrkxNDgvNzIwLzUwMQrP7urz7-rgIPLu4uDws-IsILkxNDgvNzIwLzUwMS4KPzxJbnN0ckZvckNkdHJBZ3Q-PEluc3RySW5mPnMxNDgtcDcyMDwvSW5zdHJJbmY-PC9JbnN0ckZvckNkdHJBZ3Q-CkZGRkYKMjUwOTIxMTIwMDAwCjI1MDEyOTEyMDAwMApSRlU',
			PayloadEncoder::base64url( $bytes )
		);
	}

	public function test_byte_layer_rejects_line_ends_and_wrong_counts(): void {
		$elements = array_fill( 0, 13, 'A' );

		$elements[5] = "A\nB";
		try {
			PayloadEncoder::bytes( NbuQr::FORMAT_002, NbuQr::ENCODING_UTF8, $elements );
			self::fail( 'Line end must be rejected.' );
		} catch ( \InvalidArgumentException $error ) {
			self::assertStringContainsString( 'line end', $error->getMessage() );
		}

		$this->expectException( \InvalidArgumentException::class );
		PayloadEncoder::bytes( NbuQr::FORMAT_003, NbuQr::ENCODING_UTF8, array_fill( 0, 13, 'A' ) );
	}

	public function test_byte_layer_rejects_characters_outside_the_set(): void {
		$elements    = array_fill( 0, 13, 'A' );
		$elements[5] = 'Emoji 🙂';

		$this->expectException( \InvalidArgumentException::class );
		PayloadEncoder::bytes( NbuQr::FORMAT_002, NbuQr::ENCODING_UTF8, $elements );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public function base64url_vectors(): array {
		// RFC 4648 §10 test vectors, URL alphabet without padding.
		return array(
			'empty'  => array( '', '' ),
			'f'      => array( 'f', 'Zg' ),
			'fo'     => array( 'fo', 'Zm8' ),
			'foo'    => array( 'foo', 'Zm9v' ),
			'foob'   => array( 'foob', 'Zm9vYg' ),
			'fooba'  => array( 'fooba', 'Zm9vYmE' ),
			'foobar' => array( 'foobar', 'Zm9vYmFy' ),
			'url'    => array( "\xfb\xff\xbf", '-_-_' ),
		);
	}

	/**
	 * @dataProvider base64url_vectors
	 */
	public function test_base64url_matches_rfc_4648( string $bytes, string $text ): void {
		self::assertSame( $text, PayloadEncoder::base64url( $bytes ) );
		self::assertSame( $bytes, PayloadEncoder::base64url_decode( $text ) );
	}

	public function test_base64url_decode_rejects_bad_text(): void {
		self::assertNull( PayloadEncoder::base64url_decode( 'Zm9v=' ) );
		self::assertNull( PayloadEncoder::base64url_decode( 'Zm+v' ) );
		self::assertNull( PayloadEncoder::base64url_decode( 'Z' ) );
		self::assertNull( PayloadEncoder::base64url_decode( 'Zh' ), 'non-canonical: unused bits set' );
	}

	/**
	 * @return array<string, array{int, string}>
	 */
	public function amounts(): array {
		return array(
			'1 kopiyka'     => array( 1, 'UAH0.01' ),
			'10 kopiyok'    => array( 10, 'UAH0.10' ),
			'1 hryvnia'     => array( 100, 'UAH1' ),
			'3 hryvnias'    => array( 300, 'UAH3' ),
			'3.50'          => array( 350, 'UAH3.50' ),
			'1000 hryvnias' => array( 100000, 'UAH1000' ),
			'1547.36'       => array( 154736, 'UAH1547.36' ),
			'maximum'       => array( NbuQr::MAX_AMOUNT_MINOR, 'UAH999999999.99' ),
			'maximum whole' => array( 99999999900, 'UAH999999999' ),
		);
	}

	/**
	 * @dataProvider amounts
	 */
	public function test_amount_uses_shortest_form( int $minor, string $expected ): void {
		self::assertSame( $expected, NbuQr::format_amount( $minor ) );
		self::assertLessThanOrEqual( 15, strlen( $expected ) );
	}

	/**
	 * @return array<string, array{mixed, string}>
	 */
	public function bad_amounts(): array {
		return array(
			'zero'         => array( 0, NbuQrException::REASON_AMOUNT_OUT_OF_RANGE ),
			'negative'     => array( -100, NbuQrException::REASON_AMOUNT_OUT_OF_RANGE ),
			'over maximum' => array( NbuQr::MAX_AMOUNT_MINOR + 1, NbuQrException::REASON_AMOUNT_OUT_OF_RANGE ),
			'float'        => array( 1547.36, NbuQrException::REASON_INVALID_TYPE ),
			'string'       => array( '154736', NbuQrException::REASON_INVALID_TYPE ),
			'bool'         => array( true, NbuQrException::REASON_INVALID_TYPE ),
		);
	}

	/**
	 * @dataProvider bad_amounts
	 *
	 * @param mixed $amount Amount.
	 */
	public function test_rejects_bad_amounts( $amount, string $reason ): void {
		$this->assert_fails( $this->input( array( 'amount' => $amount ) ), 'amount', $reason );
	}

	public function test_rejects_other_currencies(): void {
		$this->assert_fails( $this->input( array( 'currency' => 'USD' ) ), 'currency', NbuQrException::REASON_CURRENCY_NOT_SUPPORTED );
		$this->assert_fails( $this->input( array( 'currency' => 'uah' ) ), 'currency', NbuQrException::REASON_CURRENCY_NOT_SUPPORTED );
		self::assertSame( self::GOLDEN_002_CP1251, $this->qr->build( $this->input( array( 'currency' => 'UAH' ) ) )->url() );
	}

	/**
	 * Hostile text: line ends, NUL and other controls never shift the fields (AC-B2B-07).
	 */
	public function test_control_characters_never_reach_the_payload(): void {
		$payload = $this->qr->build(
			$this->input(
				array(
					'recipient' => "ТОВ\n«Тест»\r\nBCD\x00\x1b[0m\t002",
					'purpose'   => "Оплата\u{2028}замовлення\u{0085}17\u{00A0}\u{00AD}без ПДВ\x7f",
				)
			)
		);

		self::assertSame( 'ТОВ «Тест» BCD[0m 002', $payload->fields()['recipient'] );
		self::assertSame( 'Оплата замовлення 17 без ПДВ', $payload->fields()['purpose'] );
		self::assertSame( 13, substr_count( $payload->bytes(), "\n" ) );
		self::assertSame( 0, preg_match( '/[\x00-\x09\x0b-\x1f\x7f]/', $payload->bytes() ) );
	}

	public function test_decomposed_letters_are_composed(): void {
		if ( ! class_exists( \Normalizer::class ) ) {
			self::markTestSkipped( 'ext-intl is not loaded.' );
		}

		// "й" as "и" + combining breve (U+0306).
		$payload = $this->qr->build( $this->input( array( 'recipient' => "ТОВ «Мурашки\u{0438}\u{0306}»" ) ) );

		self::assertSame( 'ТОВ «Мурашкий»', $payload->fields()['recipient'] );
	}

	/**
	 * @return array<string, array{array<string, mixed>, string, string}>
	 */
	public function hostile_inputs(): array {
		return array(
			'recipient missing'       => array( array( 'recipient' => '' ), 'recipient', NbuQrException::REASON_REQUIRED ),
			'recipient only controls' => array( array( 'recipient' => "\n\t\x00 " ), 'recipient', NbuQrException::REASON_REQUIRED ),
			'recipient 141 chars'     => array( array( 'recipient' => str_repeat( 'Я', 141 ) ), 'recipient', NbuQrException::REASON_TOO_LONG ),
			'recipient emoji'         => array( array( 'recipient' => 'ТОВ 🙂' ), 'recipient', NbuQrException::REASON_UNSUPPORTED_CHARACTER ),
			'recipient hryvnia sign'  => array( array( 'recipient' => 'Ціна ₴' ), 'recipient', NbuQrException::REASON_UNSUPPORTED_CHARACTER ),
			'recipient Polish letter' => array( array( 'recipient' => 'Spółka' ), 'recipient', NbuQrException::REASON_UNSUPPORTED_CHARACTER ),
			'recipient invalid UTF-8' => array( array( 'recipient' => "ТОВ \xff" ), 'recipient', NbuQrException::REASON_INVALID_ENCODING ),
			'recipient not a string'  => array( array( 'recipient' => array( 'x' ) ), 'recipient', NbuQrException::REASON_INVALID_TYPE ),
			'purpose missing'         => array( array( 'purpose' => null ), 'purpose', NbuQrException::REASON_REQUIRED ),
			'purpose 421 chars'       => array( array( 'purpose' => str_repeat( 'a', 421 ) ), 'purpose', NbuQrException::REASON_TOO_LONG ),
			'purpose starts with ?'   => array( array( 'purpose' => '?Goods="x"' ), 'purpose', NbuQrException::REASON_RESERVED_PREFIX ),
			'purpose ? after spaces'  => array( array( 'purpose' => "\n ?x" ), 'purpose', NbuQrException::REASON_RESERVED_PREFIX ),
			'iban missing'            => array( array( 'iban' => '' ), 'iban', NbuQrException::REASON_REQUIRED ),
			'iban wrong checksum'     => array( array( 'iban' => 'UA479999990000026001234567890' ), 'iban', NbuQrException::REASON_INVALID_VALUE ),
			'iban not Ukrainian'      => array( array( 'iban' => 'DE93999999990000000001' ), 'iban', NbuQrException::REASON_INVALID_VALUE ),
			'iban integer'            => array( array( 'iban' => 469999990000026001234567890 ), 'iban', NbuQrException::REASON_INVALID_VALUE ),
			'code missing'            => array( array( 'recipient_code' => null ), 'recipient_code', NbuQrException::REASON_REQUIRED ),
			'code wrong checksum'     => array( array( 'recipient_code' => '20413573' ), 'recipient_code', NbuQrException::REASON_INVALID_VALUE ),
			'code 9 digits'           => array( array( 'recipient_code' => '123456789' ), 'recipient_code', NbuQrException::REASON_INVALID_VALUE ),
			'code with LF'            => array( array( 'recipient_code' => "20413572\nX" ), 'recipient_code', NbuQrException::REASON_INVALID_VALUE ),
			'format unknown'          => array( array( 'format' => '001' ), 'format', NbuQrException::REASON_INVALID_VALUE ),
			'encoding unknown'        => array( array( 'encoding' => 'koi8-u' ), 'encoding', NbuQrException::REASON_INVALID_VALUE ),
			'unknown key'             => array( array( 'bic' => 'X' ), 'bic', NbuQrException::REASON_UNKNOWN_FIELD ),
			'unknown key, odd name'   => array( array( "x\n<y>" => 'X' ), '?', NbuQrException::REASON_UNKNOWN_FIELD ),
			'003 key in 002'          => array( array( 'reference' => 'INV-1' ), 'reference', NbuQrException::REASON_UNKNOWN_FIELD ),
		);
	}

	/**
	 * @dataProvider hostile_inputs
	 *
	 * @param array<string, mixed> $override Input keys.
	 * @param string               $field    Expected field.
	 * @param string               $reason   Expected reason.
	 */
	public function test_rejects_hostile_or_invalid_input( array $override, string $field, string $reason ): void {
		$this->assert_fails( $this->input( $override ), $field, $reason );
	}

	public function test_text_limits_count_characters_not_bytes(): void {
		$payload = $this->qr->build( $this->input( array( 'recipient' => str_repeat( 'Я', 140 ) ) ) );

		self::assertSame( 140, mb_strlen( $payload->fields()['recipient'], 'UTF-8' ) );
	}

	public function test_payload_limit_is_exact_and_purpose_is_never_cut(): void {
		$accepted = null;
		for ( $length = 200; $length <= 420; $length++ ) {
			try {
				$accepted = $this->qr->build( $this->input( array( 'purpose' => str_repeat( 'x', $length ) ) ) );
			} catch ( NbuQrException $error ) {
				self::assertSame( NbuQrException::REASON_PAYLOAD_TOO_LONG, $error->get_reason() );
				self::assertSame( '', $error->get_field() );
				break;
			}
		}

		self::assertInstanceOf( NbuQrPayload::class, $accepted );
		self::assertLessThanOrEqual( NbuQr::MAX_ENCODED_BYTES, strlen( $accepted->encoded() ) );
		self::assertGreaterThan( NbuQr::MAX_ENCODED_BYTES - 4, strlen( $accepted->encoded() ) );
		self::assertLessThanOrEqual( NbuQr::MAX_TOTAL_BYTES, strlen( $accepted->url() ) );
		self::assertSame( $length - 1, strlen( $accepted->fields()['purpose'] ) );
	}

	public function test_long_cyrillic_purpose_fails_as_payload_too_long_in_utf8(): void {
		$this->assert_fails(
			$this->input(
				array(
					'encoding' => NbuQr::ENCODING_UTF8,
					'purpose'  => str_repeat( 'Ж', 300 ),
				)
			),
			'',
			NbuQrException::REASON_PAYLOAD_TOO_LONG
		);
	}

	/**
	 * @return array<string, array{array<string, mixed>, string, string}>
	 */
	public function bad_003_inputs(): array {
		return array(
			'category missing'        => array( array( 'category_purpose' => '' ), 'category_purpose', NbuQrException::REASON_REQUIRED ),
			'category lower case'     => array( array( 'category_purpose' => 'supp/supp' ), 'category_purpose', NbuQrException::REASON_INVALID_VALUE ),
			'category no slash'       => array( array( 'category_purpose' => 'SUPPSUPP' ), 'category_purpose', NbuQrException::REASON_INVALID_VALUE ),
			'category with LF'        => array( array( 'category_purpose' => "SUPP/SUPP\n" ), 'category_purpose', NbuQrException::REASON_INVALID_VALUE ),
			'function unknown'        => array( array( 'function' => 'SCT' ), 'function', NbuQrException::REASON_INVALID_VALUE ),
			'reference Cyrillic'      => array( array( 'reference' => '№148' ), 'reference', NbuQrException::REASON_UNSUPPORTED_CHARACTER ),
			'reference 36 bytes'      => array( array( 'reference' => str_repeat( 'R', 36 ) ), 'reference', NbuQrException::REASON_TOO_LONG ),
			'reference starts with ?' => array( array( 'reference' => '?x' ), 'reference', NbuQrException::REASON_RESERVED_PREFIX ),
			'reference not a string'  => array( array( 'reference' => 17 ), 'reference', NbuQrException::REASON_INVALID_TYPE ),
			'reference bad UTF-8'     => array( array( 'reference' => "\xc3" ), 'reference', NbuQrException::REASON_INVALID_ENCODING ),
			'display 141 chars'       => array( array( 'display' => str_repeat( 'Д', 141 ) ), 'display', NbuQrException::REASON_TOO_LONG ),
			'display XML'             => array( array( 'display' => '?<UltmtCdtr/>' ), 'display', NbuQrException::REASON_RESERVED_PREFIX ),
			'editable field 5'        => array( array( 'editable_fields' => array( 5 ) ), 'editable_fields', NbuQrException::REASON_INVALID_VALUE ),
			'editable field 11'       => array( array( 'editable_fields' => array( 11 ) ), 'editable_fields', NbuQrException::REASON_INVALID_VALUE ),
			'editable field 16'       => array( array( 'editable_fields' => array( 16 ) ), 'editable_fields', NbuQrException::REASON_INVALID_VALUE ),
			'editable field string'   => array( array( 'editable_fields' => array( '8' ) ), 'editable_fields', NbuQrException::REASON_INVALID_VALUE ),
			'editable not a list'     => array( array( 'editable_fields' => 8 ), 'editable_fields', NbuQrException::REASON_INVALID_TYPE ),
			'date as string'          => array( array( 'valid_until' => '2026-01-31' ), 'valid_until', NbuQrException::REASON_INVALID_TYPE ),
			'date year 2100'          => array( array( 'valid_until' => new \DateTimeImmutable( '2100-06-01 00:00:00 UTC' ) ), 'valid_until', NbuQrException::REASON_INVALID_VALUE ),
			'valid until before made' => array(
				array(
					'valid_until' => new \DateTimeImmutable( '2026-01-01 00:00:00 UTC' ),
					'created_at'  => new \DateTimeImmutable( '2026-01-02 00:00:00 UTC' ),
				),
				'valid_until',
				NbuQrException::REASON_INVALID_VALUE,
			),
		);
	}

	/**
	 * @dataProvider bad_003_inputs
	 *
	 * @param array<string, mixed> $override Input keys.
	 * @param string               $field    Expected field.
	 * @param string               $reason   Expected reason.
	 */
	public function test_rejects_bad_003_input( array $override, string $field, string $reason ): void {
		$this->assert_fails( $this->input_003( $override ), $field, $reason );
	}

	public function test_003_defaults_lock_all_fields_and_omit_dates(): void {
		$fields = $this->qr->build( $this->input_003() )->fields();

		self::assertSame( 'UCT', $fields['function'] );
		self::assertSame( 'FFFF', $fields['lock_mask'] );
		self::assertSame( '', $fields['reference'] );
		self::assertSame( '', $fields['display'] );
		self::assertSame( '', $fields['valid_until'] );
		self::assertSame( '', $fields['created_at'] );
	}

	public function test_003_lock_mask_clears_bits_of_editable_fields(): void {
		$fields = $this->qr->build( $this->input_003( array( 'editable_fields' => array( 8, 12, 13 ) ) ) )->fields();

		// 0xFFFF minus bits 8, 12, 13.
		self::assertSame( 'CEFF', $fields['lock_mask'] );
	}

	public function test_003_dates_use_kyiv_time_with_summer_time(): void {
		$fields = $this->qr->build(
			$this->input_003(
				array(
					'function'    => 'ICT',
					'created_at'  => new \DateTimeImmutable( '2026-07-01 09:30:00', new \DateTimeZone( 'UTC' ) ),
					'valid_until' => new \DateTimeImmutable( '2026-07-01 12:00:00', new \DateTimeZone( 'America/New_York' ) ),
				)
			)
		)->fields();

		self::assertSame( 'ICT', $fields['function'] );
		self::assertSame( '260701123000', $fields['created_at'] );
		self::assertSame( '260701190000', $fields['valid_until'] );
	}

	public function test_003_display_and_reference_are_cleaned(): void {
		$fields = $this->qr->build(
			$this->input_003(
				array(
					'reference' => " INV-17\n",
					'display'   => "Замовлення\t№ 17",
				)
			)
		)->fields();

		self::assertSame( 'INV-17', $fields['reference'] );
		self::assertSame( 'Замовлення № 17', $fields['display'] );
	}

	public function test_exception_message_has_no_input_value(): void {
		try {
			$this->qr->build( $this->input( array( 'recipient' => 'Secret 🙂 value' ) ) );
			self::fail( 'NbuQrException expected.' );
		} catch ( NbuQrException $error ) {
			self::assertStringNotContainsString( 'Secret', $error->getMessage() );
			self::assertSame( 'NBU QR: field "recipient": unsupported_character.', $error->getMessage() );
		}
	}

	public function test_charset_table_matches_windows_1251(): void {
		for ( $byte = 0x80; $byte <= 0xFF; $byte++ ) {
			$expected = Charset::cp1251_to_unicode( $byte );
			if ( 0x98 === $byte || 0xA0 === $byte ) {
				self::assertNull( $expected, sprintf( 'byte %02X must be excluded', $byte ) );
				continue;
			}

			$utf8 = mb_convert_encoding( chr( $byte ), 'UTF-8', 'Windows-1251' );
			self::assertIsString( $utf8 );
			self::assertSame( mb_ord( $utf8, 'UTF-8' ), $expected, sprintf( 'byte %02X', $byte ) );
			self::assertSame( chr( $byte ), Charset::to_cp1251( $utf8 ) );
			self::assertSame( $utf8, Charset::from_cp1251( chr( $byte ) ) );
		}

		self::assertSame( 0, Charset::first_unsupported( "\u{00A0}" ) );
		self::assertSame( 1, Charset::first_unsupported( "a\x7f" ) );
		self::assertNull( Charset::first_unsupported( 'Ґґ Єє Іі Її ’ № «»' ) );
	}

	public function test_charset_conversion_errors(): void {
		try {
			Charset::from_cp1251( "\x98" );
			self::fail( 'Byte 98 must be rejected.' );
		} catch ( \InvalidArgumentException $error ) {
			self::assertStringContainsString( 'outside', $error->getMessage() );
		}

		$this->expectException( \InvalidArgumentException::class );
		Charset::to_cp1251( '₴' );
	}
}
