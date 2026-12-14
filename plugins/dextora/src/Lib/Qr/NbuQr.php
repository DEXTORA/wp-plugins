<?php
/**
 * NBU payment QR builder of the shared PHP library (ADR 0009).
 *
 * @package Dextora\Core
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

use Dextora\Core\Lib\Validate\Validators;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the QR data for credit and instant credit transfers by NBU Board
 * Resolution No. 97 of 19.08.2025 (in force 01.11.2025; amendment No. 128 of
 * 11.10.2025) [S20], formats 002 (Annex 3) and 003 (Annex 4), and renders the
 * QR image (SVG, PNG) with the mandatory hryvnia sign in the centre.
 *
 * Rules that the builder enforces (threat model core SR-CORE-46, ua-b2b SR-B2B-16):
 * - Typed fields only; unknown input keys fail. No buyer input belongs here.
 * - Text: CR, LF, tabs and other controls never reach the payload (Charset::clean()),
 *   only the characters of Annex 1 item 4 are allowed, lengths in characters.
 * - Recipient code: EDRPOU or RNOKPP with a valid check digit.
 * - IBAN: Ukrainian IBAN, 29 characters, MOD 97-10.
 * - Amount: integer minor units; "UAH" + shortest form; only UAH.
 * - Base64URL part ≤ 475 bytes, whole link ≤ 507 bytes; the purpose is never cut.
 *
 * Input keys of build():
 *
 * | Key                | Type                     | Formats | Rule |
 * |--------------------|--------------------------|---------|------|
 * | `format`           | string                   | both    | "002" (default) or "003" |
 * | `encoding`         | string                   | both    | "windows-1251" (default, smaller code, Annex 1 item 3) or "utf-8" |
 * | `recipient`        | string                   | both    | required, ≤ 140 characters |
 * | `iban`             | string                   | both    | required, Ukrainian IBAN |
 * | `recipient_code`   | string                   | both    | required, EDRPOU (8) or RNOKPP (10) |
 * | `amount`           | int or null              | both    | minor units (kopiyky), 1 … 99 999 999 999; null = payer enters it |
 * | `currency`         | string                   | both    | "UAH" only (default) |
 * | `purpose`          | string                   | both    | required, ≤ 420 characters, not starting with "?" |
 * | `function`         | string                   | 003     | "UCT" (default), "ICT" or "XCT" |
 * | `category_purpose` | string                   | 003     | required, ISO 20022 codes "CCCC/PPPP", for example "SUPP/SUPP" |
 * | `reference`        | string                   | 003     | optional, ISO 646, ≤ 35 bytes, for example the invoice number |
 * | `display`          | string                   | 003     | optional, ≤ 140 characters, not starting with "?" |
 * | `editable_fields`  | list<int>                | 003     | NBU field numbers the payer may change (6–10, 12, 13); default none |
 * | `valid_until`      | DateTimeInterface or null| 003     | optional, written as Kyiv time YYMMDDHHMMSS |
 * | `created_at`       | DateTimeInterface or null| 003     | optional, written as Kyiv time YYMMDDHHMMSS |
 */
final class NbuQr {

	public const FORMAT_002 = '002';
	public const FORMAT_003 = '003';

	public const ENCODING_CP1251 = 'windows-1251';
	public const ENCODING_UTF8   = 'utf-8';

	/**
	 * Value of the NBU "Encoding" element per encoding (Annex 3 item 4.3, Annex 4 item 4.3).
	 */
	public const ENCODING_CODES = array(
		self::ENCODING_UTF8   => '1',
		self::ENCODING_CP1251 => '2',
	);

	/**
	 * Application start code per format. Constants only (threat model ua-b2b 5-S):
	 * 002 allows "https://qr.bank.gov.ua/" or "https://bank.gov.ua/qr/"; all 002
	 * examples use the second. 003 allows "https://qr.bank.gov.ua/" or a bank's
	 * own code; the library uses only the NBU one.
	 */
	public const PREFIXES = array(
		self::FORMAT_002 => 'https://bank.gov.ua/qr/',
		self::FORMAT_003 => 'https://qr.bank.gov.ua/',
	);

	/**
	 * Max length of the Base64URL element (Annex 3 table 1, Annex 4 table 1: 475 B).
	 */
	public const MAX_ENCODED_BYTES = 475;

	/**
	 * Max size of the data in the QR code (Annex 3 item 11, Annex 4 item 8: 507 bytes).
	 */
	public const MAX_TOTAL_BYTES = 507;

	/**
	 * Max amount in minor units: 999999999.99 (Annex 3 item 4.8).
	 */
	public const MAX_AMOUNT_MINOR = 99999999999;

	/**
	 * Max lengths in characters (C) of text fields.
	 */
	public const MAX_RECIPIENT_CHARS = 140;
	public const MAX_PURPOSE_CHARS   = 420;
	public const MAX_DISPLAY_CHARS   = 140;

	/**
	 * Max length in bytes of the 003 "Reference" element.
	 */
	public const MAX_REFERENCE_BYTES = 35;

	/**
	 * NBU field numbers of format 003 that may be editable. Fields 1–5, 11 and
	 * 14–17 must always be locked (Annex 4 item 4.14).
	 */
	public const EDITABLE_FIELDS_003 = array( 6, 7, 8, 9, 10, 12, 13 );

	/**
	 * Allowed values of the 003 "Function" element (Annex 4 item 4.4).
	 */
	public const FUNCTIONS_003 = array( 'UCT', 'ICT', 'XCT' );

	/**
	 * Time zone of the 003 date elements (TODO(spec): the act gives no zone).
	 * "Europe/Kiev" is the name that the time zone data of PHP 7.4 knows.
	 */
	public const TIME_ZONE = 'Europe/Kiev';

	/**
	 * Input keys per format.
	 */
	private const KEYS = array(
		self::FORMAT_002 => array( 'format', 'encoding', 'recipient', 'iban', 'recipient_code', 'amount', 'currency', 'purpose' ),
		self::FORMAT_003 => array( 'format', 'encoding', 'recipient', 'iban', 'recipient_code', 'amount', 'currency', 'purpose', 'function', 'category_purpose', 'reference', 'display', 'editable_fields', 'valid_until', 'created_at' ),
	);

	/**
	 * Validators of codes and IBAN.
	 *
	 * @var Validators
	 */
	private Validators $validators;

	/**
	 * Renderer of the QR image.
	 *
	 * @var QrRenderer
	 */
	private QrRenderer $renderer;

	/**
	 * Constructor.
	 *
	 * @param Validators|null $validators Validators (default: new instance).
	 * @param QrRenderer|null $renderer   Renderer (default: new instance).
	 */
	public function __construct( ?Validators $validators = null, ?QrRenderer $renderer = null ) {
		$this->validators = $validators ?? new Validators();
		$this->renderer   = $renderer ?? new QrRenderer();
	}

	/**
	 * Validates the input and builds the QR data.
	 *
	 * @param array<string, mixed> $input Input keys (see the class doc).
	 * @throws NbuQrException When a field is not valid or a limit is exceeded.
	 */
	public function build( array $input ): NbuQrPayload {
		$format = $input['format'] ?? self::FORMAT_002;
		if ( ! is_string( $format ) || ! isset( self::KEYS[ $format ] ) ) {
			self::fail( 'format', NbuQrException::REASON_INVALID_VALUE );
		}

		foreach ( array_keys( $input ) as $key ) {
			if ( ! in_array( $key, self::KEYS[ $format ], true ) ) {
				$name = is_string( $key ) && 1 === preg_match( '/^[a-z_]{1,32}$/D', $key ) ? $key : '?';
				self::fail( $name, NbuQrException::REASON_UNKNOWN_FIELD );
			}
		}

		$encoding = $input['encoding'] ?? self::ENCODING_CP1251;
		if ( ! is_string( $encoding ) || ! isset( self::ENCODING_CODES[ $encoding ] ) ) {
			self::fail( 'encoding', NbuQrException::REASON_INVALID_VALUE );
		}

		$currency = $input['currency'] ?? 'UAH';
		if ( 'UAH' !== $currency ) {
			self::fail( 'currency', NbuQrException::REASON_CURRENCY_NOT_SUPPORTED );
		}

		$fields = array(
			'recipient'      => $this->text( $input, 'recipient', self::MAX_RECIPIENT_CHARS, true ),
			'iban'           => $this->iban( $input ),
			'amount'         => $this->amount( $input ),
			'recipient_code' => $this->recipient_code( $input ),
			'purpose'        => $this->text( $input, 'purpose', self::MAX_PURPOSE_CHARS, true ),
		);

		$code = self::ENCODING_CODES[ $encoding ];

		if ( self::FORMAT_002 === $format ) {
			$elements = array(
				'BCD',
				self::FORMAT_002,
				$code,
				'UCT',
				'', // 5 BIC: reserved.
				$fields['recipient'],
				$fields['iban'],
				$fields['amount'],
				$fields['recipient_code'],
				'', // 10 Purpose code: reserved.
				'', // 11 Reference: reserved.
				$fields['purpose'],
				'', // 13 Display: reserved.
			);
		} else {
			$fields += array(
				'function'         => $this->choice( $input, 'function', self::FUNCTIONS_003, 'UCT' ),
				'category_purpose' => $this->category_purpose( $input ),
				'reference'        => $this->reference( $input ),
				'display'          => $this->text( $input, 'display', self::MAX_DISPLAY_CHARS, false ),
				'lock_mask'        => $this->lock_mask( $input ),
				'valid_until'      => $this->date( $input, 'valid_until' ),
				'created_at'       => $this->date( $input, 'created_at' ),
			);

			if ( '' !== $fields['valid_until'] && '' !== $fields['created_at'] && $fields['valid_until'] <= $fields['created_at'] ) {
				self::fail( 'valid_until', NbuQrException::REASON_INVALID_VALUE );
			}

			$elements = array(
				'BCD',
				self::FORMAT_003,
				$code,
				$fields['function'],
				'', // 5 Unique recipient id: reserved.
				$fields['recipient'],
				$fields['iban'],
				$fields['amount'],
				$fields['recipient_code'],
				$fields['category_purpose'],
				$fields['reference'],
				$fields['purpose'],
				$fields['display'],
				$fields['lock_mask'],
				$fields['valid_until'],
				$fields['created_at'],
				'RFU', // 17 Electronic signature: reserved; value as in all Annex 4 examples (TODO(spec)).
			);
		}

		$bytes   = PayloadEncoder::bytes( $format, $encoding, $elements );
		$encoded = PayloadEncoder::base64url( $bytes );
		$url     = self::PREFIXES[ $format ] . $encoded;

		if ( strlen( $encoded ) > self::MAX_ENCODED_BYTES || strlen( $url ) > self::MAX_TOTAL_BYTES ) {
			self::fail( '', NbuQrException::REASON_PAYLOAD_TOO_LONG );
		}

		return new NbuQrPayload( $format, $encoding, $elements, $fields, $bytes, $url );
	}

	/**
	 * Renders the QR code as SVG markup (see QrRenderer::svg()).
	 *
	 * @param NbuQrPayload         $payload Built payload.
	 * @param array<string, mixed> $options Options: `scale` (px per module, 1–32, default 4), `label` (accessible name).
	 * @throws NbuQrException When the QR code cannot be generated.
	 */
	public function svg( NbuQrPayload $payload, array $options = array() ): string {
		return $this->renderer->svg( $payload->url(), $options );
	}

	/**
	 * Renders the QR code as PNG bytes (needs ext-gd; see QrRenderer::png()).
	 *
	 * @param NbuQrPayload         $payload Built payload.
	 * @param array<string, mixed> $options Options: `scale` (px per module, 1–32, default 8).
	 * @throws NbuQrException When GD is missing or the QR code cannot be generated.
	 */
	public function png( NbuQrPayload $payload, array $options = array() ): string {
		return $this->renderer->png( $payload->url(), $options );
	}

	/**
	 * Throws the error. NbuQrException builds its message only from an allowlist
	 * (field name pattern, reason constants), so neither the message nor the
	 * getters ever carry an input value; this is why the exception is created
	 * first and thrown as a variable.
	 *
	 * @param string $field  Input field name, or "" for the whole payload.
	 * @param string $reason NbuQrException::REASON_* constant.
	 * @return never
	 * @throws NbuQrException Always.
	 */
	private static function fail( string $field, string $reason ): void {
		$error = new NbuQrException( $field, $reason );
		throw $error;
	}

	/**
	 * Amount element: "UAH" + shortest form (Annex 3 item 4.8): no leading zeros,
	 * no decimals for whole hryvnias, else exactly 2 decimals.
	 *
	 * @param int $minor Amount in kopiyky, 1 … MAX_AMOUNT_MINOR.
	 * @throws NbuQrException When the amount is out of range.
	 */
	public static function format_amount( int $minor ): string {
		if ( $minor < 1 || $minor > self::MAX_AMOUNT_MINOR ) {
			self::fail( 'amount', NbuQrException::REASON_AMOUNT_OUT_OF_RANGE );
		}

		$units = intdiv( $minor, 100 );
		$cents = $minor % 100;

		return 'UAH' . $units . ( 0 === $cents ? '' : '.' . str_pad( (string) $cents, 2, '0', STR_PAD_LEFT ) );
	}

	/**
	 * Text field: cleaned, allowed characters, max length, no "?" prefix.
	 *
	 * @param array<string, mixed> $input     Input.
	 * @param string               $key       Key.
	 * @param int                  $max_chars Max length in characters.
	 * @param bool                 $required  True when the field must not be empty.
	 * @throws NbuQrException When the value is not valid.
	 */
	private function text( array $input, string $key, int $max_chars, bool $required ): string {
		$value = $input[ $key ] ?? '';
		if ( ! is_string( $value ) ) {
			self::fail( $key, NbuQrException::REASON_INVALID_TYPE );
		}

		$clean = Charset::clean( $value );
		if ( null === $clean ) {
			self::fail( $key, NbuQrException::REASON_INVALID_ENCODING );
		}
		if ( '' === $clean ) {
			if ( $required ) {
				self::fail( $key, NbuQrException::REASON_REQUIRED );
			}

			return '';
		}
		if ( null !== Charset::first_unsupported( $clean ) ) {
			self::fail( $key, NbuQrException::REASON_UNSUPPORTED_CHARACTER );
		}
		if ( mb_strlen( $clean, 'UTF-8' ) > $max_chars ) {
			self::fail( $key, NbuQrException::REASON_TOO_LONG );
		}
		// A leading "?" turns the 003 purpose and display into parameter or XML data (Annex 4 items 4.12–4.13).
		if ( '?' === $clean[0] ) {
			self::fail( $key, NbuQrException::REASON_RESERVED_PREFIX );
		}

		return $clean;
	}

	/**
	 * Recipient IBAN element (29 B, fixed).
	 *
	 * @param array<string, mixed> $input Input.
	 * @throws NbuQrException When the IBAN is missing or not valid.
	 */
	private function iban( array $input ): string {
		if ( ! isset( $input['iban'] ) || '' === $input['iban'] ) {
			self::fail( 'iban', NbuQrException::REASON_REQUIRED );
		}

		$iban = $this->validators->iban_ua( $input['iban'] );
		if ( null === $iban ) {
			self::fail( 'iban', NbuQrException::REASON_INVALID_VALUE );
		}

		return $iban;
	}

	/**
	 * Recipient code element (10 B): EDRPOU or RNOKPP.
	 *
	 * @param array<string, mixed> $input Input.
	 * @throws NbuQrException When the code is missing or not valid.
	 */
	private function recipient_code( array $input ): string {
		if ( ! isset( $input['recipient_code'] ) || '' === $input['recipient_code'] ) {
			self::fail( 'recipient_code', NbuQrException::REASON_REQUIRED );
		}

		$code = $this->validators->edrpou( $input['recipient_code'] ) ?? $this->validators->rnokpp( $input['recipient_code'] );
		if ( null === $code ) {
			self::fail( 'recipient_code', NbuQrException::REASON_INVALID_VALUE );
		}

		return $code;
	}

	/**
	 * Amount element; "" when no amount is given (the payer enters it).
	 *
	 * @param array<string, mixed> $input Input.
	 * @throws NbuQrException When the amount is not an integer or out of range.
	 */
	private function amount( array $input ): string {
		$amount = $input['amount'] ?? null;
		if ( null === $amount ) {
			return '';
		}
		if ( ! is_int( $amount ) ) {
			self::fail( 'amount', NbuQrException::REASON_INVALID_TYPE );
		}

		return self::format_amount( $amount );
	}

	/**
	 * Value from a fixed list.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param string               $key     Key.
	 * @param array<int, string>   $allowed Allowed values.
	 * @param string               $fallback Default value.
	 * @throws NbuQrException When the value is not in the list.
	 */
	private function choice( array $input, string $key, array $allowed, string $fallback ): string {
		$value = $input[ $key ] ?? $fallback;
		if ( ! is_string( $value ) || ! in_array( $value, $allowed, true ) ) {
			self::fail( $key, NbuQrException::REASON_INVALID_VALUE );
		}

		return $value;
	}

	/**
	 * 003 "Category / purpose" element: ISO 20022 codes "CCCC/PPPP" (9 C, required).
	 *
	 * @param array<string, mixed> $input Input.
	 * @throws NbuQrException When the value is missing or has the wrong form.
	 */
	private function category_purpose( array $input ): string {
		$value = $input['category_purpose'] ?? '';
		if ( '' === $value ) {
			self::fail( 'category_purpose', NbuQrException::REASON_REQUIRED );
		}
		if ( ! is_string( $value ) || 1 !== preg_match( '/^[A-Z0-9]{4}\/[A-Z0-9]{4}$/D', $value ) ) {
			self::fail( 'category_purpose', NbuQrException::REASON_INVALID_VALUE );
		}

		return $value;
	}

	/**
	 * 003 "Reference" element: ISO 646, ≤ 35 bytes, optional.
	 *
	 * @param array<string, mixed> $input Input.
	 * @throws NbuQrException When the value is not valid.
	 */
	private function reference( array $input ): string {
		$value = $input['reference'] ?? '';
		if ( ! is_string( $value ) ) {
			self::fail( 'reference', NbuQrException::REASON_INVALID_TYPE );
		}

		$clean = Charset::clean( $value );
		if ( null === $clean ) {
			self::fail( 'reference', NbuQrException::REASON_INVALID_ENCODING );
		}
		if ( ! Charset::is_iso646( $clean ) ) {
			self::fail( 'reference', NbuQrException::REASON_UNSUPPORTED_CHARACTER );
		}
		if ( strlen( $clean ) > self::MAX_REFERENCE_BYTES ) {
			self::fail( 'reference', NbuQrException::REASON_TOO_LONG );
		}
		if ( '' !== $clean && '?' === $clean[0] ) {
			self::fail( 'reference', NbuQrException::REASON_RESERVED_PREFIX );
		}

		return $clean;
	}

	/**
	 * 003 "Field edit lock" element: hex bit mask, bit N = NBU field N (Annex 4
	 * item 4.14; the example FEFF = all locked except field 8). Starts from FFFF
	 * and clears the bits of the editable fields.
	 *
	 * @param array<string, mixed> $input Input.
	 * @throws NbuQrException When a field number may not be editable.
	 */
	private function lock_mask( array $input ): string {
		$editable = $input['editable_fields'] ?? array();
		if ( ! is_array( $editable ) ) {
			self::fail( 'editable_fields', NbuQrException::REASON_INVALID_TYPE );
		}

		$mask = 0xFFFF;
		foreach ( $editable as $field ) {
			if ( ! is_int( $field ) || ! in_array( $field, self::EDITABLE_FIELDS_003, true ) ) {
				self::fail( 'editable_fields', NbuQrException::REASON_INVALID_VALUE );
			}
			$mask &= ~( 1 << $field );
		}

		return str_pad( strtoupper( dechex( $mask ) ), 4, '0', STR_PAD_LEFT );
	}

	/**
	 * 003 date element: YYMMDDHHMMSS in Kyiv time, or "" when not given.
	 *
	 * @param array<string, mixed> $input Input.
	 * @param string               $key   Key.
	 * @throws NbuQrException When the value is not a date of 2000–2099.
	 */
	private function date( array $input, string $key ): string {
		$value = $input[ $key ] ?? null;
		if ( null === $value ) {
			return '';
		}
		if ( ! $value instanceof \DateTimeInterface ) {
			self::fail( $key, NbuQrException::REASON_INVALID_TYPE );
		}

		$kyiv = ( new \DateTimeImmutable( '@' . $value->getTimestamp() ) )->setTimezone( new \DateTimeZone( self::TIME_ZONE ) );
		$year = (int) $kyiv->format( 'Y' );
		if ( $year < 2000 || $year > 2099 ) {
			self::fail( $key, NbuQrException::REASON_INVALID_VALUE );
		}

		return $kyiv->format( 'ymdHis' );
	}
}
