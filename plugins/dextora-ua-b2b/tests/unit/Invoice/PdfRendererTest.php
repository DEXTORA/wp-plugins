<?php
/**
 * T-B2B-11 (no user HTML, no remote), T-B2B-12 (chroot, wrappers, folder deleted),
 * T-B2B-18 (bundled fonts, font cache); SR-B2B-09, SR-B2B-28.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

use Dextora\B2B\Invoice\InvoiceData;
use Dextora\B2B\Invoice\PdfRenderer;
use Dextora\B2B\Tests\Unit\TestCase;
use Dextora\B2B\Vendor\Dompdf\Dompdf;

/**
 * @covers \Dextora\B2B\Invoice\PdfRenderer
 * @covers \Dextora\B2B\Support\Files
 */
final class PdfRendererTest extends TestCase {

	private const ATTACK = '<img src="https://attacker.example/x"><style>@import url(https://attacker.example/a.css);</style><script>x()</script>';

	private function data(): InvoiceData {
		return new InvoiceData(
			array(
				'number'      => 'INV-1',
				'date'        => '2026-12-15',
				'valid_until' => '2026-12-18',
				'supplier'    => array(
					'name' => 'ТОВ "Тест" ' . self::ATTACK,
					'code' => '00032106',
					'iban' => 'UA213223130000026007233566001',
				),
				'buyer'       => array(
					'name' => self::ATTACK,
					'code' => '43005393',
				),
				'lines'       => array(
					array(
						'name'  => self::ATTACK,
						'unit'  => 'шт.',
						'qty'   => '1',
						'price' => 100,
						'sum'   => 100,
					),
				),
				'total'       => 100,
				'currency'    => 'UAH',
				'purpose'     => 'Оплата',
			)
		);
	}

	private static function png(): string {
		$image = imagecreatetruecolor( 4, 4 );
		ob_start();
		imagepng( $image );
		return (string) ob_get_clean();
	}

	public function test_template_prints_user_values_as_text(): void {
		$html = ( new PdfRenderer() )->html(
			$this->data(),
			array(
				'qr'        => '',
				'logo'      => '',
				'signature' => '',
			)
		);

		self::assertStringNotContainsString( '<img src="https://attacker', $html );
		self::assertStringNotContainsString( '<script>', $html );
		self::assertStringNotContainsString( '<style>@import', $html );
		self::assertStringContainsString( '&lt;img src=', $html );
		self::assertStringNotContainsString( '@font-face', $html );
		self::assertDoesNotMatchRegularExpression( '~(src|href)=["\']?(https?:|//)~i', $html );
	}

	public function test_render_makes_a_pdf_and_removes_the_render_folder(): void {
		$renderer = new PdfRenderer();
		$pdf      = $renderer->render( $this->data(), array( self::png(), 'png' ), 0, 0 );

		self::assertStringStartsWith( '%PDF-', $pdf );
		self::assertStringContainsString( '/Subtype /Image', $pdf, 'The QR image inside the render folder is used.' );
		self::assertNotSame( '', $renderer->last_dir() );
		self::assertDirectoryDoesNotExist( $renderer->last_dir() );
	}

	public function test_options(): void {
		$dir     = $this->temp_dir();
		$options = ( new PdfRenderer() )->options( $dir );

		self::assertFalse( $options->getIsRemoteEnabled() );
		self::assertFalse( $options->getIsPhpEnabled() );
		self::assertFalse( $options->getIsJavascriptEnabled() );
		self::assertSame( array( $dir ), $options->getChroot() );
		self::assertSame( array( 'file://' ), array_keys( $options->getAllowedProtocols() ) );
		self::assertSame( $dir, $options->getFontCache() );
		self::assertStringEndsWith( '/vendor-prefixed/dompdf/dompdf/lib/fonts', $options->getFontDir() );
		self::assertTrue( $options->getIsFontSubsettingEnabled() );
		self::assertSame( 'DejaVu Sans', $options->getDefaultFont() );
	}

	public function test_bundled_fonts_are_only_dejavu_sans_and_core_metrics(): void {
		$fonts = glob( dirname( __DIR__, 3 ) . '/vendor-prefixed/dompdf/dompdf/lib/fonts/*.{ttf,ufm}', GLOB_BRACE );
		$names = array_map( 'basename', false === $fonts ? array() : $fonts );
		sort( $names );

		self::assertSame( array( 'DejaVuSans-Bold.ttf', 'DejaVuSans-Bold.ufm', 'DejaVuSans.ttf', 'DejaVuSans.ufm' ), $names );
	}

	/**
	 * Images: inside the chroot → used; outside, through a wrapper or remote → refused.
	 *
	 * @return array<string, array{0: string, 1: bool}>
	 */
	public function sources(): array {
		return array(
			'outside chroot' => array( 'outside', false ),
			'file wrapper'   => array( 'file-outside', false ),
			'phar wrapper'   => array( 'phar', false ),
			'remote'         => array( 'remote', false ),
			'traversal'      => array( 'traversal', false ),
			'inside chroot'  => array( 'inside', true ),
		);
	}

	/**
	 * @dataProvider sources
	 *
	 * @param string $kind     Source kind.
	 * @param bool   $expected Image in the PDF.
	 */
	public function test_chroot( string $kind, bool $expected ): void {
		$chroot  = $this->temp_dir();
		$outside = $this->temp_dir();
		file_put_contents( $chroot . '/in.png', self::png() );
		file_put_contents( $outside . '/out.png', self::png() );

		$sources = array(
			'outside'      => $outside . '/out.png',
			'file-outside' => 'file://' . $outside . '/out.png',
			'phar'         => 'phar://' . $outside . '/x.phar/out.png',
			'remote'       => 'http://127.0.0.1:9/out.png',
			'traversal'    => $chroot . '/../' . basename( $outside ) . '/out.png',
			'inside'       => $chroot . '/in.png',
		);

		$options = ( new PdfRenderer() )->options( $chroot );
		$dompdf  = new Dompdf( $options );
		$dompdf->setBasePath( $chroot . '/' );
		$dompdf->loadHtml( '<html><body><p>x</p><img src="' . htmlspecialchars( $sources[ $kind ], ENT_QUOTES ) . '"></body></html>' );
		$dompdf->render();
		$pdf = (string) $dompdf->output();

		self::assertSame( $expected, is_int( strpos( $pdf, '/Subtype /Image' ) ) );
	}
}
