<?php
/**
 * Module settings and credentials for one request (spec §3).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the core settings and secrets of the module. The secret never leaves this class except
 * to sign a request or check a signature.
 */
final class Config {

	/**
	 * Defaults (same as the schema defaults).
	 *
	 * Test mode is on until live credentials exist (spec §3). The test credentials are empty:
	 * SECURITY.md §9 rule 14 (public test credentials are referenced by link, not copied).
	 */
	public const DEFAULTS = array(
		'merchant_account'      => '',
		'test_mode'             => true,
		'test_merchant_account' => '',
		'merchant_domain'       => '',
		'currencies'            => array( 'UAH' ),
		'status_after_payment'  => 'wc-processing',
		'send_items'            => true,
		'language_mode'         => 'site',
		'order_lifetime'        => 0,
		'status_check_after'    => 30,
		'refunds_admin_only'    => false,
	);

	/**
	 * Values.
	 *
	 * @var array<string, mixed>
	 */
	private array $values;

	/**
	 * Secret reader: key id → value or null.
	 *
	 * @var callable(string): ?string
	 */
	private $secret;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>      $values Settings values.
	 * @param callable(string): ?string $secret Secret reader.
	 */
	public function __construct( array $values, callable $secret ) {
		$this->values = array_merge( self::DEFAULTS, $values );
		$this->secret = $secret;
	}

	/**
	 * Config from the core (defaults when the core is not ready).
	 */
	public static function load(): self {
		$values = array();
		try {
			$values = \Dextora\Core\Plugin::instance()->settings( Keys::MODULE_ID )->all();
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		return new self(
			$values,
			static function ( string $key ): ?string {
				try {
					return \Dextora\Core\Plugin::instance()->secrets( Keys::MODULE_ID )->get( $key );
				} catch ( \Throwable $e ) {
					return null;
				}
			}
		);
	}

	/**
	 * Current mode for new payments.
	 */
	public function mode(): string {
		return true === $this->values['test_mode'] ? Keys::MODE_TEST : Keys::MODE_LIVE;
	}

	/**
	 * True in test mode.
	 */
	public function is_test(): bool {
		return Keys::MODE_TEST === $this->mode();
	}

	/**
	 * Merchant account of a mode.
	 *
	 * @param string $mode Mode.
	 */
	public function account( string $mode ): string {
		$value = Keys::MODE_TEST === $mode ? $this->values['test_merchant_account'] : $this->values['merchant_account'];

		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * SecretKey of a mode, or null.
	 *
	 * @param string $mode Mode.
	 */
	public function secret( string $mode ): ?string {
		$value = ( $this->secret )( Keys::MODE_TEST === $mode ? Keys::SECRET_TEST : Keys::SECRET_LIVE );

		return is_string( $value ) && '' !== $value ? $value : null;
	}

	/**
	 * True when the account and the key of a mode are set.
	 *
	 * @param string $mode Mode.
	 */
	public function has_credentials( string $mode ): bool {
		return '' !== $this->account( $mode ) && null !== $this->secret( $mode );
	}

	/**
	 * Modes whose account equals a received merchantAccount (SR-WFP-10, SR-WFP-11).
	 * When both accounts are equal, both modes are candidates; the signature decides.
	 *
	 * @param mixed $account Received merchantAccount.
	 * @return list<string>
	 */
	public function modes_for_account( $account ): array {
		if ( ! is_string( $account ) || '' === $account ) {
			return array();
		}

		$modes = array();
		foreach ( array( Keys::MODE_LIVE, Keys::MODE_TEST ) as $mode ) {
			$own = $this->account( $mode );
			if ( '' !== $own && hash_equals( $own, $account ) ) {
				$modes[] = $mode;
			}
		}

		return $modes;
	}

	/**
	 * Merchant domain for Purchase (setting, else the host of the site).
	 */
	public function domain(): string {
		$value = $this->values['merchant_domain'];
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			return trim( $value );
		}

		$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );

		return is_string( $host ) ? $host : '';
	}

	/**
	 * Supported currencies (subset of Keys::CURRENCIES).
	 *
	 * @return list<string>
	 */
	public function currencies(): array {
		$list = is_array( $this->values['currencies'] ) ? $this->values['currencies'] : array();
		$out  = array();
		foreach ( $list as $code ) {
			if ( is_string( $code ) && in_array( $code, Keys::CURRENCIES, true ) ) {
				$out[] = $code;
			}
		}

		return $out;
	}

	/**
	 * True when a currency is supported.
	 *
	 * @param string $currency Currency code.
	 */
	public function supports_currency( string $currency ): bool {
		return in_array( strtoupper( $currency ), $this->currencies(), true );
	}

	/**
	 * Order status after a successful payment: processing or completed.
	 */
	public function status_after_payment(): string {
		$value = $this->values['status_after_payment'];
		$value = is_string( $value ) ? preg_replace( '/^wc-/', '', $value ) : '';

		return 'completed' === $value ? 'completed' : 'processing';
	}

	/**
	 * Send product lines.
	 */
	public function send_items(): bool {
		return true === $this->values['send_items'];
	}

	/**
	 * Language mode: site, UA, EN, AUTO.
	 */
	public function language_mode(): string {
		$value = $this->values['language_mode'];

		return is_string( $value ) && in_array( $value, array( 'site', 'UA', 'EN', 'AUTO' ), true ) ? $value : 'site';
	}

	/**
	 * Order lifetime in seconds (0 = provider default).
	 */
	public function order_lifetime(): int {
		$value = $this->values['order_lifetime'];

		return is_int( $value ) && $value > 0 ? $value : 0;
	}

	/**
	 * Minutes before the first scheduled CHECK_STATUS (5 … 1440).
	 */
	public function status_check_after(): int {
		$value = $this->values['status_check_after'];

		return is_int( $value ) ? min( 1440, max( 5, $value ) ) : 30;
	}

	/**
	 * Capability for refunds.
	 */
	public function refund_capability(): string {
		return true === $this->values['refunds_admin_only'] ? 'manage_options' : 'edit_shop_orders';
	}
}
