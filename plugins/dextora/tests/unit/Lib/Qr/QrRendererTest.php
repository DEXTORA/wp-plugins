<?php
/**
 * Tests of the QR image renderer (NBU Resolution No. 97, Annex 1 [S20]; T-B2B-21).
 *
 * The decode test reads the rendered PNG back with the decoder of
 * chillerlan/php-qrcode (a port of ZXing), so the hryvnia circle is proven not
 * to break the code. A scan with real banking apps stays a manual check
 * (ROADMAP exit criterion 3, docs/modules/ua-b2b.md §13).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Lib\Qr;

use Dextora\Core\Lib\Qr\HryvniaSign;
use Dextora\Core\Lib\Qr\NbuQr;
use Dextora\Core\Lib\Qr\NbuQrException;
use Dextora\Core\Lib\Qr\NbuQrPayload;
use Dextora\Core\Lib\Qr\QrRenderer;
use Dextora\Core\Lib\VendorAutoload;
use Dextora\Core\Vendor\chillerlan\QRCode\QRCode;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Lib\Qr\QrRenderer
 * @covers \Dextora\Core\Lib\Qr\HryvniaSign
 * @covers \Dextora\Core\Lib\Qr\NbuQr
 * @covers \Dextora\Core\Lib\VendorAutoload
 */
final class QrRendererTest extends TestCase {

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
	 * Payload with a purpose of the given length.
	 *
	 * @param int    $length Purpose length.
	 * @param string $format Format.
	 */
	private function payload( int $length = 40, string $format = NbuQr::FORMAT_002 ): NbuQrPayload {
		$input = array(
			'format'         => $format,
			'recipient'      => 'ТОВ «Тест-Постачальник»',
			'iban'           => 'UA469999990000026001234567890',
			'recipient_code' => '20413572',
			'amount'         => 154736,
			'purpose'        => str_pad( 'Оплата замовлення DX-12345-7Q', $length, '.' ),
		);
		if ( NbuQr::FORMAT_003 === $format ) {
			$input['category_purpose'] = 'SUPP/SUPP';
		}

		return $this->qr->build( $input );
	}

	/**
	 * Largest payload that the builder accepts (purpose of ASCII dots).
	 */
	private function largest_payload(): NbuQrPayload {
		$largest = null;
		for ( $length = 200; $length <= 420; $length++ ) {
			try {
				$largest = $this->payload( $length );
			} catch ( NbuQrException $error ) {
				break;
			}
		}
		self::assertInstanceOf( NbuQrPayload::class, $largest );

		return $largest;
	}

	public function test_matrix_uses_versions_10_to_17(): void {
		$renderer = new QrRenderer();

		// Short data still gets version 10 (the minimum of Annex 1 item 5).
		$small = $renderer->matrix( 'https://bank.gov.ua/qr/QkNE' );
		self::assertSame( 10, $small['version'] );
		self::assertSame( 'Q', $small['ecc'] );
		self::assertSame( 57, $small['size'] );
		self::assertCount( 57, $small['modules'] );

		$large = $renderer->matrix( $this->largest_payload()->url() );
		self::assertGreaterThanOrEqual( 10, $large['version'] );
		self::assertLessThanOrEqual( 17, $large['version'] );
		self::assertSame( $large['version'] * 4 + 17, $large['size'] );
		// 498 bytes do not fit 17-Q (364 bytes); level M is the fallback, never L.
		self::assertSame( 'M', $large['ecc'] );
	}

	public function test_matrix_rejects_data_over_version_17_at_level_m(): void {
		self::assertSame( 17, ( new QrRenderer() )->matrix( str_repeat( 'x', 504 ) )['version'] );

		$this->expectException( NbuQrException::class );
		( new QrRenderer() )->matrix( str_repeat( 'x', 505 ) );
	}

	public function test_svg_has_circle_of_the_nbu_diameter_and_no_remote_content(): void {
		$payload = $this->payload();
		$svg     = $this->qr->svg( $payload );
		$version = ( new QrRenderer() )->matrix( $payload->url() )['version'];

		$total    = $version * 4 + 17 + 8;
		$diameter = QrRenderer::CIRCLE_DIAMETER[ $version ];
		$inner    = $diameter - 4;
		$center   = HryvniaSign::num( $total / 2 );

		self::assertStringStartsWith( sprintf( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d"', $total, $total * 4 ), $svg );
		self::assertStringContainsString( sprintf( '<circle cx="%1$s" cy="%1$s" r="%2$s" fill="#fff"/>', $center, HryvniaSign::num( $diameter / 2 ) ), $svg );
		// The sign is inscribed in a circle 4 modules smaller (Annex 1 item 12).
		$origin = HryvniaSign::num( $total / 2 - $inner / 2 );
		self::assertStringContainsString( sprintf( 'transform="translate(%1$s %1$s) scale(%2$s)"', $origin, HryvniaSign::num( $inner / 100 ) ), $svg );
		self::assertStringContainsString( HryvniaSign::svg_path(), $svg );
		self::assertStringEndsWith( '</svg>', $svg );

		self::assertSame( 1, substr_count( $svg, 'http' ), 'only the SVG namespace' );
		foreach ( array( 'href', '<image', '<script', 'url(', '@import', 'font' ) as $needle ) {
			self::assertStringNotContainsString( $needle, $svg );
		}

		$dom = new \DOMDocument();
		self::assertTrue( $dom->loadXML( $svg ), 'well-formed XML' );
	}

	public function test_circle_diameters_follow_annex_1_item_11(): void {
		self::assertSame(
			array(
				10 => 17,
				11 => 19,
				12 => 19,
				13 => 21,
				14 => 23,
				15 => 23,
				16 => 25,
				17 => 25,
			),
			QrRenderer::CIRCLE_DIAMETER
		);
	}

	public function test_svg_escapes_the_label_and_checks_the_scale(): void {
		$svg = $this->qr->svg(
			$this->payload(),
			array(
				'label' => '"><script>alert(1)</script>',
				'scale' => 2,
			)
		);

		self::assertStringContainsString( 'aria-label="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $svg );
		$total = ( new QrRenderer() )->matrix( $this->payload()->url() )['size'] + 8;
		self::assertStringContainsString( sprintf( 'width="%d"', $total * 2 ), $svg );

		$this->expectException( NbuQrException::class );
		$this->qr->svg( $this->payload(), array( 'scale' => 33 ) );
	}

	public function test_png_rejects_a_bad_scale(): void {
		$this->expectException( NbuQrException::class );
		$this->qr->png( $this->payload(), array( 'scale' => '8' ) );
	}

	/**
	 * @return array<string, array{int, string}>
	 */
	public function decode_cases(): array {
		return array(
			'002 small'  => array( 40, NbuQr::FORMAT_002 ),
			'002 medium' => array( 160, NbuQr::FORMAT_002 ),
			'003 small'  => array( 40, NbuQr::FORMAT_003 ),
		);
	}

	/**
	 * @dataProvider decode_cases
	 */
	public function test_png_decodes_back_to_the_link( int $length, string $format ): void {
		$this->require_gd();

		$payload = $this->payload( $length, $format );
		$png     = $this->qr->png( $payload );

		self::assertSame( "\x89PNG\r\n\x1a\n", substr( $png, 0, 8 ) );
		self::assertSame( $payload->url(), $this->decode( $png ) );
	}

	public function test_largest_payload_renders_and_decodes(): void {
		$this->require_gd();

		$payload = $this->largest_payload();

		self::assertSame( $payload->url(), $this->decode( $this->qr->png( $payload, array( 'scale' => 6 ) ) ) );
	}

	public function test_png_has_white_circle_and_sign_in_the_centre(): void {
		$this->require_gd();

		$payload = $this->payload();
		$version = ( new QrRenderer() )->matrix( $payload->url() )['version'];
		$px      = ( $version * 4 + 17 + 8 ) * 10;
		$center  = intdiv( $px, 2 );
		$radius  = QrRenderer::CIRCLE_DIAMETER[ $version ] * 5;
		$inner   = ( QrRenderer::CIRCLE_DIAMETER[ $version ] - 4 ) * 10;
		$png     = $this->qr->png( $payload, array( 'scale' => 10 ) );
		$image   = imagecreatefromstring( $png );
		self::assertNotFalse( $image );

		self::assertSame( $px, imagesx( $image ) );
		$white = imagecolorresolve( $image, 255, 255, 255 );
		$black = imagecolorresolve( $image, 0, 0, 0 );
		// Inside the white circle, outside the sign: white.
		self::assertSame( $white, imagecolorat( $image, $center - $radius + 5, $center ), 'left edge of the circle' );
		self::assertSame( $white, imagecolorat( $image, $center, $center + $radius - 5 ), 'bottom edge of the circle' );
		// Upper bar of the sign at y = 44 of 100, x = 40 of 100 of the inner box.
		$origin = $center - $inner / 2;
		self::assertSame( $black, imagecolorat( $image, (int) round( $origin + 0.40 * $inner ), (int) round( $origin + 0.44 * $inner ) ) );
	}

	public function test_vendor_autoload_is_idempotent(): void {
		VendorAutoload::ensure();
		VendorAutoload::ensure();

		self::assertTrue( class_exists( QRCode::class ) );
	}

	public function test_hryvnia_sign_stays_inside_its_circle(): void {
		$radius = 50 - HryvniaSign::STROKE_WIDTH / 2;
		foreach ( HryvniaSign::polylines( 32 ) as $points ) {
			foreach ( $points as $point ) {
				self::assertLessThanOrEqual( $radius, hypot( $point[0] - 50, $point[1] - 50 ) );
			}
		}

		self::assertSame( '0', HryvniaSign::num( -0.0001 ) );
		self::assertSame( '0.13', HryvniaSign::num( 0.13 ) );
	}

	/**
	 * Skips the test without ext-gd.
	 */
	private function require_gd(): void {
		if ( ! function_exists( 'imagecreatefromstring' ) ) {
			self::markTestSkipped( 'ext-gd is not loaded.' );
		}
	}

	/**
	 * Decodes a PNG with the php-qrcode reader.
	 *
	 * @param string $png PNG bytes.
	 */
	private function decode( string $png ): string {
		VendorAutoload::ensure();

		return (string) ( new QRCode() )->readFromBlob( $png );
	}
}
