<?php
/**
 * Built NBU payment QR data (value object).
 *
 * @package Dextora\Core
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result of NbuQr::build().
 *
 * One object feeds both the invoice text and the QR image, so the two stay
 * identical (NBU Resolution No. 97, Annex 1, item 16 [S20]; threat model
 * ua-b2b 5-T2). Print the values of fields() on the invoice, not the raw input.
 */
final class NbuQrPayload {

	/**
	 * Format version: NbuQr::FORMAT_002 or NbuQr::FORMAT_003.
	 *
	 * @var string
	 */
	private string $format;

	/**
	 * Encoding: NbuQr::ENCODING_CP1251 or NbuQr::ENCODING_UTF8.
	 *
	 * @var string
	 */
	private string $encoding;

	/**
	 * Data elements in NBU order, UTF-8 (element 1 at index 0).
	 *
	 * @var list<string>
	 */
	private array $elements;

	/**
	 * Named values for the invoice text.
	 *
	 * @var array<string, string>
	 */
	private array $fields;

	/**
	 * Payload bytes (in the chosen encoding).
	 *
	 * @var string
	 */
	private string $bytes;

	/**
	 * Link that the QR code holds: start code + Base64URL( bytes ).
	 *
	 * @var string
	 */
	private string $url;

	/**
	 * Constructor.
	 *
	 * @param string                $format   Format version.
	 * @param string                $encoding Encoding.
	 * @param array<int, string>    $elements Data elements, UTF-8.
	 * @param array<string, string> $fields   Named values.
	 * @param string                $bytes    Payload bytes.
	 * @param string                $url      Link for the QR code.
	 */
	public function __construct( string $format, string $encoding, array $elements, array $fields, string $bytes, string $url ) {
		$this->format   = $format;
		$this->encoding = $encoding;
		$this->elements = array_values( $elements );
		$this->fields   = $fields;
		$this->bytes    = $bytes;
		$this->url      = $url;
	}

	/**
	 * Format version ("002" or "003").
	 */
	public function format(): string {
		return $this->format;
	}

	/**
	 * Encoding of the text elements (NbuQr::ENCODING_*).
	 */
	public function encoding(): string {
		return $this->encoding;
	}

	/**
	 * Data elements in NBU order, UTF-8 (element 1 at index 0).
	 *
	 * @return list<string>
	 */
	public function elements(): array {
		return $this->elements;
	}

	/**
	 * Named values as they are in the QR code, UTF-8: recipient, iban, amount
	 * (for example "UAH1547.36", or "" without an amount), recipient_code,
	 * purpose; for 003 also function, category_purpose, reference, display,
	 * lock_mask, valid_until, created_at.
	 *
	 * @return array<string, string>
	 */
	public function fields(): array {
		return $this->fields;
	}

	/**
	 * Payload bytes before Base64URL.
	 */
	public function bytes(): string {
		return $this->bytes;
	}

	/**
	 * Base64URL part of the link.
	 */
	public function encoded(): string {
		return PayloadEncoder::base64url( $this->bytes );
	}

	/**
	 * The link that the QR code holds (also usable as a "Pay in the bank app" link).
	 */
	public function url(): string {
		return $this->url;
	}
}
