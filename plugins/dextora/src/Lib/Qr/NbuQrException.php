<?php
/**
 * Error of the NBU QR builder.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

defined( 'ABSPATH' ) || exit;

/**
 * Thrown when a QR field is not valid or the payload breaks a limit of NBU
 * Resolution No. 97 [S20]. The message is a fixed English text without the
 * input value, so it is safe for logs (SR-B2B-25).
 *
 * A module shows its own translated text for the reason and builds the
 * invoice without the QR (ua-b2b.md §7.4, AC-B2B-08).
 */
final class NbuQrException extends \InvalidArgumentException {

	public const REASON_UNKNOWN_FIELD          = 'unknown_field';
	public const REASON_REQUIRED               = 'required';
	public const REASON_INVALID_TYPE           = 'invalid_type';
	public const REASON_INVALID_VALUE          = 'invalid_value';
	public const REASON_INVALID_ENCODING       = 'invalid_encoding';
	public const REASON_UNSUPPORTED_CHARACTER  = 'unsupported_character';
	public const REASON_TOO_LONG               = 'too_long';
	public const REASON_RESERVED_PREFIX        = 'reserved_prefix';
	public const REASON_CURRENCY_NOT_SUPPORTED = 'currency_not_supported';
	public const REASON_AMOUNT_OUT_OF_RANGE    = 'amount_out_of_range';
	public const REASON_PAYLOAD_TOO_LONG       = 'payload_too_long';
	public const REASON_RENDER_UNAVAILABLE     = 'render_unavailable';

	/**
	 * All reason codes.
	 */
	public const REASONS = array(
		self::REASON_UNKNOWN_FIELD,
		self::REASON_REQUIRED,
		self::REASON_INVALID_TYPE,
		self::REASON_INVALID_VALUE,
		self::REASON_INVALID_ENCODING,
		self::REASON_UNSUPPORTED_CHARACTER,
		self::REASON_TOO_LONG,
		self::REASON_RESERVED_PREFIX,
		self::REASON_CURRENCY_NOT_SUPPORTED,
		self::REASON_AMOUNT_OUT_OF_RANGE,
		self::REASON_PAYLOAD_TOO_LONG,
		self::REASON_RENDER_UNAVAILABLE,
	);

	/**
	 * Input field name, or "" for the whole payload.
	 *
	 * @var string
	 */
	private string $field;

	/**
	 * One of the REASON_* constants.
	 *
	 * @var string
	 */
	private string $reason;

	/**
	 * Constructor.
	 *
	 * @param string $field  Input field name, or "" for the whole payload.
	 * @param string $reason One of the REASON_* constants.
	 */
	public function __construct( string $field, string $reason ) {
		// Allowlist, so the message and the getters never carry an input value.
		$this->field  = 1 === preg_match( '/^[a-z_]{0,32}$/D', $field ) ? $field : '?';
		$this->reason = in_array( $reason, self::REASONS, true ) ? $reason : self::REASON_INVALID_VALUE;

		parent::__construct( sprintf( 'NBU QR: field "%s": %s.', '' === $this->field ? 'payload' : $this->field, $this->reason ) );
	}

	/**
	 * Input field name, or "" for the whole payload.
	 */
	public function get_field(): string {
		return $this->field;
	}

	/**
	 * Reason code (REASON_* constant).
	 */
	public function get_reason(): string {
		return $this->reason;
	}
}
