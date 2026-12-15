<?php
/**
 * QR image renderer of the NBU payment QR code.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

use Dextora\Core\Lib\VendorAutoload;
use Dextora\Core\Vendor\chillerlan\QRCode\Common\EccLevel;
use Dextora\Core\Vendor\chillerlan\QRCode\Common\Version;
use Dextora\Core\Vendor\chillerlan\QRCode\QRCode;
use Dextora\Core\Vendor\chillerlan\QRCode\QROptions;

defined( 'ABSPATH' ) || exit;

/**
 * Encodes the link with chillerlan/php-qrcode 5.0 [S25] (Strauss-prefixed) and
 * draws the image itself, so the hryvnia circle follows NBU Resolution No. 97,
 * Annex 1 [S20]:
 *
 * - QR version 10–17 (item 5; max 17 for 002 and 003: Annex 3 item 12, Annex 4 item 9).
 * - Error correction Q when the data fits version 17 at Q, else M (items 6, 13:
 *   L is not allowed with the sign; Annex 4 item 10.4: M or Q). Byte mode holds
 *   364 bytes at 17-Q and 504 bytes at 17-M; the builder limits the link to
 *   498 bytes (23 + 475), so every valid link fits 17-M.
 * - White circle in the centre with the diameter of item 11, the sign inscribed
 *   in a circle 4 modules smaller (item 12).
 * - Quiet zone of 4 modules (ISO/IEC 18004).
 *
 * No remote resource, no font file. The output contains only numbers and the
 * escaped label.
 */
final class QrRenderer {

	/**
	 * Smallest and largest QR version.
	 */
	public const VERSION_MIN = 10;
	public const VERSION_MAX = 17;

	/**
	 * Diameter of the white circle in modules per QR version (Annex 1 item 11).
	 */
	public const CIRCLE_DIAMETER = array(
		10 => 17,
		11 => 19,
		12 => 19,
		13 => 21,
		14 => 23,
		15 => 23,
		16 => 25,
		17 => 25,
	);

	/**
	 * Quiet zone in modules.
	 */
	public const QUIET_ZONE = 4;

	/**
	 * Builds the module matrix of a link.
	 *
	 * @param string $data Link to encode.
	 * @return array{version: int, ecc: string, size: int, modules: list<list<bool>>} True = dark module.
	 * @throws NbuQrException When the data does not fit version 17 at level M.
	 */
	public function matrix( string $data ): array {
		VendorAutoload::ensure();

		$matrix = null;
		foreach ( array( EccLevel::Q, EccLevel::M ) as $ecc_level ) {
			$options = new QROptions(
				array(
					'version'      => Version::AUTO,
					'versionMin'   => self::VERSION_MIN,
					'versionMax'   => self::VERSION_MAX,
					'eccLevel'     => $ecc_level,
					'addQuietzone' => false,
				)
			);

			try {
				$qrcode = new QRCode( $options );
				$qrcode->addByteSegment( $data );
				$matrix = $qrcode->getQRMatrix();
				break;
			} catch ( \Throwable $error ) {
				// Too long for this level: try the next one.
				continue;
			}
		}

		if ( null === $matrix ) {
			self::fail( '', NbuQrException::REASON_PAYLOAD_TOO_LONG );
		}

		$version = $matrix->getVersion();
		$number  = null === $version ? 0 : $version->getVersionNumber();
		if ( ! isset( self::CIRCLE_DIAMETER[ $number ] ) ) {
			self::fail( '', NbuQrException::REASON_PAYLOAD_TOO_LONG );
		}

		$modules = array();
		foreach ( $matrix->getMatrix( true ) as $row ) {
			$line = array();
			foreach ( $row as $dark ) {
				$line[] = (bool) $dark;
			}
			$modules[] = $line;
		}

		$ecc = $matrix->getEccLevel();

		return array(
			'version' => $number,
			'ecc'     => null === $ecc ? '' : (string) $ecc,
			'size'    => $matrix->getSize(),
			'modules' => $modules,
		);
	}

	/**
	 * SVG markup of the QR code.
	 *
	 * @param string               $data    Link to encode.
	 * @param array<string, mixed> $options `scale`: px per module for width/height (1–32, default 4);
	 *                                      `label`: accessible name (default "QR code for payment").
	 * @throws NbuQrException When the QR code cannot be generated.
	 */
	public function svg( string $data, array $options = array() ): string {
		$scale = $this->scale( $options, 4 );
		$label = isset( $options['label'] ) && is_string( $options['label'] ) ? $options['label'] : 'QR code for payment';

		$qr    = $this->matrix( $data );
		$total = $qr['size'] + 2 * self::QUIET_ZONE;

		$path = '';
		foreach ( $qr['modules'] as $y => $row ) {
			// One sub-path per horizontal run of dark modules; a light sentinel closes the last run.
			$start = null;
			foreach ( array_merge( $row, array( false ) ) as $x => $dark ) {
				if ( $dark && null === $start ) {
					$start = $x;
				} elseif ( ! $dark && null !== $start ) {
					$run   = $x - $start;
					$path .= sprintf( 'M%d %dh%dv1h-%dz', $start + self::QUIET_ZONE, $y + self::QUIET_ZONE, $run, $run );
					$start = null;
				}
			}
		}

		$circle = (float) self::CIRCLE_DIAMETER[ $qr['version'] ];
		$center = (float) $total / 2.0;
		$inner  = $circle - 4.0;
		$origin = $center - $inner / 2.0;
		$size   = $total * $scale;

		return sprintf( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" role="img" aria-label="%3$s">', $total, $size, htmlspecialchars( $label, ENT_QUOTES | ENT_XML1, 'UTF-8' ) )
			. sprintf( '<rect width="%1$d" height="%1$d" fill="#fff"/>', $total )
			. '<path fill="#000" shape-rendering="crispEdges" d="' . $path . '"/>'
			. '<circle cx="' . HryvniaSign::num( $center ) . '" cy="' . HryvniaSign::num( $center ) . '" r="' . HryvniaSign::num( $circle / 2.0 ) . '" fill="#fff"/>'
			. '<path fill="none" stroke="#000" stroke-linecap="round" stroke-linejoin="round" stroke-width="' . HryvniaSign::num( HryvniaSign::STROKE_WIDTH ) . '"'
			. ' transform="translate(' . HryvniaSign::num( $origin ) . ' ' . HryvniaSign::num( $origin ) . ') scale(' . HryvniaSign::num( $inner / 100.0 ) . ')"'
			. ' d="' . HryvniaSign::svg_path() . '"/>'
			. '</svg>';
	}

	/**
	 * PNG bytes of the QR code (ext-gd).
	 *
	 * @param string               $data    Link to encode.
	 * @param array<string, mixed> $options `scale`: px per module (1–32, default 8).
	 * @throws NbuQrException When GD is missing or the QR code cannot be generated.
	 */
	public function png( string $data, array $options = array() ): string {
		if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagepng' ) ) {
			self::fail( '', NbuQrException::REASON_RENDER_UNAVAILABLE );
		}

		$scale = $this->scale( $options, 8 );
		$qr    = $this->matrix( $data );
		$total = $qr['size'] + 2 * self::QUIET_ZONE;
		$px    = $total * $scale;

		if ( $px < 1 ) {
			self::fail( 'scale', NbuQrException::REASON_INVALID_VALUE );
		}

		$image = imagecreatetruecolor( $px, $px );
		if ( false === $image ) {
			self::fail( '', NbuQrException::REASON_RENDER_UNAVAILABLE );
		}

		$white = (int) imagecolorallocate( $image, 255, 255, 255 );
		$black = (int) imagecolorallocate( $image, 0, 0, 0 );
		imagefilledrectangle( $image, 0, 0, $px - 1, $px - 1, $white );

		foreach ( $qr['modules'] as $y => $row ) {
			foreach ( $row as $x => $dark ) {
				if ( $dark ) {
					$left = ( $x + self::QUIET_ZONE ) * $scale;
					$top  = ( $y + self::QUIET_ZONE ) * $scale;
					imagefilledrectangle( $image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black );
				}
			}
		}

		$center = (float) $px / 2.0;
		$circle = self::CIRCLE_DIAMETER[ $qr['version'] ] * $scale;
		imagefilledellipse( $image, (int) round( $center ), (int) round( $center ), $circle, $circle, $white );

		// The sign: round brush stamped along the strokes, at most 1 px apart.
		$inner  = (float) ( ( self::CIRCLE_DIAMETER[ $qr['version'] ] - 4 ) * $scale );
		$unit   = $inner / 100.0;
		$origin = $center - $inner / 2.0;
		$brush  = max( 1, (int) round( HryvniaSign::STROKE_WIDTH * $unit ) );
		$steps  = max( 16, (int) ceil( $inner ) );
		foreach ( HryvniaSign::polylines( $steps ) as $points ) {
			foreach ( $points as $point ) {
				imagefilledellipse( $image, (int) round( $origin + $point[0] * $unit ), (int) round( $origin + $point[1] * $unit ), $brush, $brush, $black );
			}
		}

		ob_start();
		imagepng( $image );
		$png = (string) ob_get_clean();

		if ( '' === $png ) {
			self::fail( '', NbuQrException::REASON_RENDER_UNAVAILABLE );
		}

		return $png;
	}

	/**
	 * Throws the error. NbuQrException builds its message only from an allowlist
	 * (field name pattern, reason constants), so neither the message nor the
	 * getters ever carry an input value; this is why the exception is created
	 * first and thrown as a variable.
	 *
	 * @param string $field  Input option name, or "" for the whole image.
	 * @param string $reason NbuQrException::REASON_* constant.
	 * @return never
	 * @throws NbuQrException Always.
	 */
	private static function fail( string $field, string $reason ): void {
		$error = new NbuQrException( $field, $reason );
		throw $error;
	}

	/**
	 * Reads the scale option.
	 *
	 * @param array<string, mixed> $options Options.
	 * @param int                  $fallback Default scale.
	 * @throws NbuQrException When the scale is not an integer of 1–32.
	 */
	private function scale( array $options, int $fallback ): int {
		$scale = $options['scale'] ?? $fallback;
		if ( ! is_int( $scale ) || $scale < 1 || $scale > 32 ) {
			self::fail( 'scale', NbuQrException::REASON_INVALID_VALUE );
		}

		return $scale;
	}
}
