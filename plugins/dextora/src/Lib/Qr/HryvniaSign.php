<?php
/**
 * Shape of the hryvnia sign for the centre of the NBU QR code.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

defined( 'ABSPATH' ) || exit;

/**
 * NBU Resolution No. 97, Annex 1, items 10–14 [S20]: the hryvnia sign on a white
 * circle in the centre is mandatory for formats 002 and 003; the sign is inscribed
 * in a circle whose diameter is 4 modules less than the white circle; "the form of
 * the sign is defined by the National Bank".
 *
 * TODO(spec): the act gives no vector of the sign (ua-b2b.md §14, open question 4).
 * Until the official vector is known, this class draws a simple stroked "₴"
 * (a reversed S with two horizontal bars) made for this library. It uses no
 * font file and no remote resource. Replace STROKES with the official shape.
 *
 * Coordinates: a 100 × 100 box; the box is the inscribed circle of the sign
 * (centre 50,50, radius 50). All strokes stay inside that circle.
 */
final class HryvniaSign {

	/**
	 * Stroke width in box units.
	 */
	public const STROKE_WIDTH = 9.0;

	/**
	 * Strokes: start point, then cubic Bézier segments [c1x, c1y, c2x, c2y, x, y].
	 *
	 * @var list<array{start: array{float, float}, curves: list<array{float, float, float, float, float, float}>}>
	 */
	public const STROKES = array(
		// The reversed S: upper hook, diagonal, lower hook.
		array(
			'start'  => array( 33.0, 32.0 ),
			'curves' => array(
				array( 35.0, 18.0, 67.0, 17.0, 67.0, 33.0 ),
				array( 67.0, 47.0, 33.0, 53.0, 33.0, 67.0 ),
				array( 33.0, 83.0, 65.0, 82.0, 67.0, 69.0 ),
			),
		),
		// Upper bar.
		array(
			'start'  => array( 24.0, 44.0 ),
			'curves' => array(
				array( 41.0, 44.0, 59.0, 44.0, 76.0, 44.0 ),
			),
		),
		// Lower bar.
		array(
			'start'  => array( 24.0, 56.0 ),
			'curves' => array(
				array( 41.0, 56.0, 59.0, 56.0, 76.0, 56.0 ),
			),
		),
	);

	/**
	 * SVG path data of all strokes in box units.
	 */
	public static function svg_path(): string {
		$data = array();
		foreach ( self::STROKES as $stroke ) {
			$part = 'M' . self::num( $stroke['start'][0] ) . ' ' . self::num( $stroke['start'][1] );
			foreach ( $stroke['curves'] as $curve ) {
				$part .= 'C' . implode( ' ', array_map( array( self::class, 'num' ), $curve ) );
			}
			$data[] = $part;
		}

		return implode( '', $data );
	}

	/**
	 * Points along all strokes, for raster drawing.
	 *
	 * @param int $steps Points per Bézier segment.
	 * @return list<list<array{float, float}>> One point list per stroke, in box units.
	 */
	public static function polylines( int $steps ): array {
		$lines = array();
		foreach ( self::STROKES as $stroke ) {
			list( $x0, $y0 ) = $stroke['start'];
			$points          = array( array( $x0, $y0 ) );
			foreach ( $stroke['curves'] as $curve ) {
				list( $x1, $y1, $x2, $y2, $x3, $y3 ) = $curve;
				for ( $i = 1; $i <= $steps; $i++ ) {
					$t        = (float) $i / (float) $steps;
					$u        = 1.0 - $t;
					$points[] = array(
						$u * $u * $u * $x0 + 3.0 * $u * $u * $t * $x1 + 3.0 * $u * $t * $t * $x2 + $t * $t * $t * $x3,
						$u * $u * $u * $y0 + 3.0 * $u * $u * $t * $y1 + 3.0 * $u * $t * $t * $y2 + $t * $t * $t * $y3,
					);
				}
				$x0 = $x3;
				$y0 = $y3;
			}
			$lines[] = $points;
		}

		return $lines;
	}

	/**
	 * Formats a number for SVG: locale-independent, max 3 decimals, no trailing zeros.
	 *
	 * @param float $value Number.
	 */
	public static function num( float $value ): string {
		$text = rtrim( rtrim( sprintf( '%.3F', $value ), '0' ), '.' );

		return '-0' === $text ? '0' : $text;
	}
}
