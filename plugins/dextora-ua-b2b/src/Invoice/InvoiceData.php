<?php
/**
 * One value object for the invoice text and the QR code (threat model 5-T2).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

defined( 'ABSPATH' ) || exit;

/**
 * Plain data, built by InvoiceBuilder. All strings are text (never HTML); the template escapes them.
 *
 * @phpstan-type Line array{name: string, unit: string, qty: string, price: int, sum: int}
 */
final class InvoiceData {

	/**
	 * Invoice number with prefix.
	 *
	 * @var string
	 */
	public string $number;

	/**
	 * Invoice date, Y-m-d.
	 *
	 * @var string
	 */
	public string $date;

	/**
	 * Last day of validity, Y-m-d.
	 *
	 * @var string
	 */
	public string $valid_until;

	/**
	 * Supplier: name, code, iban, bank, address, vat_number, phone, email.
	 *
	 * @var array<string, string>
	 */
	public array $supplier;

	/**
	 * Supplier is a VAT payer.
	 *
	 * @var bool
	 */
	public bool $vat_payer;

	/**
	 * Buyer: name, code, vat_number, address, phone.
	 *
	 * @var array<string, string>
	 */
	public array $buyer;

	/**
	 * Lines.
	 *
	 * @var list<array{name: string, unit: string, qty: string, price: int, sum: int}>
	 */
	public array $lines;

	/**
	 * Order total in kopiyky (the amount of the QR code).
	 *
	 * @var int
	 */
	public int $total;

	/**
	 * VAT amount in kopiyky.
	 *
	 * @var int
	 */
	public int $vat;

	/**
	 * Order currency.
	 *
	 * @var string
	 */
	public string $currency;

	/**
	 * Expanded payment purpose (equals the QR purpose).
	 *
	 * @var string
	 */
	public string $purpose;

	/**
	 * Responsible person.
	 *
	 * @var string
	 */
	public string $signatory;

	/**
	 * Show the credit line.
	 *
	 * @var bool
	 */
	public bool $credit;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $values Values by property name.
	 */
	public function __construct( array $values ) {
		$this->number      = self::str( $values, 'number' );
		$this->date        = self::str( $values, 'date' );
		$this->valid_until = self::str( $values, 'valid_until' );
		$this->supplier    = self::map( $values, 'supplier', array( 'name', 'code', 'iban', 'bank', 'address', 'vat_number', 'phone', 'email' ) );
		$this->vat_payer   = isset( $values['vat_payer'] ) && true === $values['vat_payer'];
		$this->buyer       = self::map( $values, 'buyer', array( 'name', 'code', 'vat_number', 'address', 'phone' ) );
		$this->lines       = array();
		if ( isset( $values['lines'] ) && is_array( $values['lines'] ) ) {
			foreach ( $values['lines'] as $line ) {
				if ( is_array( $line ) ) {
					$this->lines[] = array(
						'name'  => self::str( $line, 'name' ),
						'unit'  => self::str( $line, 'unit' ),
						'qty'   => self::str( $line, 'qty' ),
						'price' => isset( $line['price'] ) && is_int( $line['price'] ) ? $line['price'] : 0,
						'sum'   => isset( $line['sum'] ) && is_int( $line['sum'] ) ? $line['sum'] : 0,
					);
				}
			}
		}
		$this->total     = isset( $values['total'] ) && is_int( $values['total'] ) ? $values['total'] : 0;
		$this->vat       = isset( $values['vat'] ) && is_int( $values['vat'] ) ? $values['vat'] : 0;
		$this->currency  = self::str( $values, 'currency' );
		$this->purpose   = self::str( $values, 'purpose' );
		$this->signatory = self::str( $values, 'signatory' );
		$this->credit    = isset( $values['credit'] ) && true === $values['credit'];
	}

	/**
	 * Date as dd.mm.yyyy.
	 *
	 * @param string $ymd Date Y-m-d.
	 */
	public static function display_date( string $ymd ): string {
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $ymd, $m ) ) {
			return '';
		}

		return $m[3] . '.' . $m[2] . '.' . $m[1];
	}

	/**
	 * Reads a string value.
	 *
	 * @param array<mixed> $values Values.
	 * @param string       $key    Key.
	 */
	private static function str( array $values, string $key ): string {
		return isset( $values[ $key ] ) && is_string( $values[ $key ] ) ? $values[ $key ] : '';
	}

	/**
	 * Reads a map of string values with fixed keys.
	 *
	 * @param array<mixed>  $values Values.
	 * @param string        $key    Key.
	 * @param array<string> $keys   Keys of the map.
	 * @return array<string, string>
	 */
	private static function map( array $values, string $key, array $keys ): array {
		$in  = isset( $values[ $key ] ) && is_array( $values[ $key ] ) ? $values[ $key ] : array();
		$out = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = self::str( $in, $k );
		}

		return $out;
	}
}
