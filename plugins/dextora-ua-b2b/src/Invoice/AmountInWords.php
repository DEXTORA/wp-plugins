<?php
/**
 * Amount in words in Ukrainian (spec §7.5).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

defined( 'ABSPATH' ) || exit;

/**
 * "Одна тисяча п'ятсот сорок сім гривень 36 копійок".
 */
final class AmountInWords {

	private const UNITS_M = array( '', 'один', 'два', 'три', 'чотири', "п'ять", 'шість', 'сім', 'вісім', "дев'ять" );
	private const UNITS_F = array( '', 'одна', 'дві', 'три', 'чотири', "п'ять", 'шість', 'сім', 'вісім', "дев'ять" );
	private const TEENS   = array( 'десять', 'одинадцять', 'дванадцять', 'тринадцять', 'чотирнадцять', "п'ятнадцять", 'шістнадцять', 'сімнадцять', 'вісімнадцять', "дев'ятнадцять" );
	private const TENS    = array( '', '', 'двадцять', 'тридцять', 'сорок', "п'ятдесят", 'шістдесят', 'сімдесят', 'вісімдесят', "дев'яносто" );
	private const HUNDRED = array( '', 'сто', 'двісті', 'триста', 'чотириста', "п'ятсот", 'шістсот', 'сімсот', 'вісімсот', "дев'ятсот" );

	/**
	 * Scale words: forms for 1, 2–4, 5+ and the gender.
	 */
	private const SCALES = array(
		array( 'гривня', 'гривні', 'гривень', true ),
		array( 'тисяча', 'тисячі', 'тисяч', true ),
		array( 'мільйон', 'мільйони', 'мільйонів', false ),
		array( 'мільярд', 'мільярди', 'мільярдів', false ),
	);

	/**
	 * Amount in words. The first letter is upper case; kopiyky are digits.
	 *
	 * @param int $minor Amount in kopiyky, 0 … 999 999 999 999 99.
	 */
	public static function uah( int $minor ): string {
		$minor = abs( $minor );
		$whole = intdiv( $minor, 100 );
		$cents = $minor % 100;

		$parts = array();
		if ( 0 === $whole ) {
			$parts[] = 'нуль гривень';
		} else {
			$scale  = 0;
			$words  = array();
			$scales = count( self::SCALES );
			while ( $whole > 0 && $scale < $scales ) {
				$group = $whole % 1000;
				$whole = intdiv( $whole, 1000 );
				if ( $group > 0 || 0 === $scale ) {
					$text = self::group( $group, self::SCALES[ $scale ][3] );
					$form = self::form( $group, self::SCALES[ $scale ] );
					array_unshift( $words, trim( $text . ' ' . $form ) );
				}
				++$scale;
			}
			$parts[] = implode( ' ', $words );
		}

		$parts[] = str_pad( (string) $cents, 2, '0', STR_PAD_LEFT ) . ' ' . self::form( $cents, array( 'копійка', 'копійки', 'копійок' ) );

		$text = (string) preg_replace( '/ {2,}/', ' ', implode( ' ', $parts ) );

		return self::upper_first( $text );
	}

	/**
	 * Words for 0–999.
	 *
	 * @param int  $number   Number.
	 * @param bool $feminine Feminine forms of 1 and 2.
	 */
	private static function group( int $number, bool $feminine ): string {
		$out      = array();
		$hundreds = intdiv( $number, 100 );
		$rest     = $number % 100;

		if ( $hundreds > 0 ) {
			$out[] = self::HUNDRED[ $hundreds ] ?? '';
		}

		if ( $rest >= 10 && $rest < 20 ) {
			$out[] = self::TEENS[ $rest - 10 ];
		} else {
			$tens  = intdiv( $rest, 10 );
			$units = $rest % 10;
			if ( $tens > 0 ) {
				$out[] = self::TENS[ $tens ] ?? '';
			}
			if ( $units > 0 ) {
				$out[] = $feminine ? self::UNITS_F[ $units ] : self::UNITS_M[ $units ];
			}
		}

		return implode( ' ', $out );
	}

	/**
	 * Grammatical form for a number: 1 → [0], 2–4 → [1], else [2]; 11–14 → [2].
	 *
	 * @param int          $number Number.
	 * @param array<mixed> $forms  Forms.
	 */
	private static function form( int $number, array $forms ): string {
		$last2 = $number % 100;
		$last  = $number % 10;

		if ( $last2 >= 11 && $last2 <= 14 ) {
			return (string) $forms[2];
		}
		if ( 1 === $last ) {
			return (string) $forms[0];
		}
		if ( $last >= 2 && $last <= 4 ) {
			return (string) $forms[1];
		}

		return (string) $forms[2];
	}

	/**
	 * Upper-case first letter (UTF-8).
	 *
	 * @param string $text Text.
	 */
	private static function upper_first( string $text ): string {
		$first = mb_substr( $text, 0, 1, 'UTF-8' );

		return mb_strtoupper( $first, 'UTF-8' ) . mb_substr( $text, 1, null, 'UTF-8' );
	}
}
