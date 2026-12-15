<?php
/**
 * Invoice PDF with dompdf 3.x (spec §7.6, SR-B2B-09, SR-B2B-28).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

use Dextora\B2B\Support\Files;
use Dextora\B2B\Vendor\Dompdf\Dompdf;
use Dextora\B2B\Vendor\Dompdf\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Renders one invoice in a dedicated temporary folder.
 *
 * - dompdf options: remote, PHP and JavaScript off; only the file:// protocol with the chroot rule.
 * - chroot: a new folder per render with a random name in the system temp folder, outside the
 *   invoice folder. It holds only the rendered template and validated, re-encoded images.
 * - Fonts: only the bundled DejaVu Sans (subset); the font cache goes into the render folder.
 * - The folder is deleted after the render, also on failure.
 */
final class PdfRenderer {

	/**
	 * Path of the template file.
	 *
	 * @var string
	 */
	private string $template;

	/**
	 * Path of the Strauss autoloader.
	 *
	 * @var string
	 */
	private string $autoload;

	/**
	 * Path of the last render folder (tests check that it is gone).
	 *
	 * @var string
	 */
	private string $last_dir = '';

	/**
	 * Constructor.
	 *
	 * @param string|null $plugin_dir Plugin folder; default: this plugin.
	 */
	public function __construct( ?string $plugin_dir = null ) {
		$dir            = null === $plugin_dir ? dirname( __DIR__, 2 ) : rtrim( $plugin_dir, '/' );
		$this->template = $dir . '/templates/invoice.php';
		$this->autoload = $dir . '/vendor-prefixed/autoload.php';
	}

	/**
	 * Renders the PDF.
	 *
	 * @param InvoiceData                      $data      Invoice data.
	 * @param array{0: string, 1: string}|null $qr_image  QR image bytes and extension, or null.
	 * @param int                              $logo      Logo attachment id (0 = none).
	 * @param int                              $signature Signature attachment id (0 = none).
	 * @return string PDF bytes.
	 * @throws \RuntimeException When the render fails.
	 */
	public function render( InvoiceData $data, ?array $qr_image, int $logo, int $signature ): string {
		$dir = $this->make_dir();

		try {
			$images = array(
				'qr'        => '',
				'logo'      => '',
				'signature' => '',
			);

			if ( null !== $qr_image && in_array( $qr_image[1], array( 'png', 'svg' ), true ) && Files::put( $dir . '/qr.' . $qr_image[1], $qr_image[0] ) ) {
				$images['qr'] = $dir . '/qr.' . $qr_image[1];
			}
			if ( $logo > 0 ) {
				$images['logo'] = (string) ImageCopy::copy( $logo, $dir, 'logo.png' );
			}
			if ( $signature > 0 ) {
				$images['signature'] = (string) ImageCopy::copy( $signature, $dir, 'signature.png' );
			}

			$html = $this->html( $data, $images );
			if ( ! Files::put( $dir . '/invoice.html', $html ) ) {
				throw new \RuntimeException( 'render_dir' );
			}

			$options = $this->options( $dir );
			$dompdf  = new Dompdf( $options );
			$dompdf->setBasePath( $dir . '/' );
			$dompdf->loadHtml( $html, 'UTF-8' );
			$dompdf->setPaper( 'A4', 'portrait' );
			$dompdf->render();
			$pdf = $dompdf->output();

			if ( ! is_string( $pdf ) || 0 !== strpos( $pdf, '%PDF-' ) ) {
				throw new \RuntimeException( 'render_output' );
			}

			return $pdf;
		} finally {
			Files::remove_dir( $dir );
		}
	}

	/**
	 * Options of dompdf (spec §7.6).
	 *
	 * @param string $dir Render folder.
	 */
	public function options( string $dir ): Options {
		$this->load_vendor();

		$fonts   = dirname( $this->autoload ) . '/dompdf/dompdf/lib/fonts';
		$options = new Options();
		$options->setIsRemoteEnabled( false );
		$options->setIsPhpEnabled( false );
		$options->setIsJavascriptEnabled( false );
		$options->setAllowedProtocols( array( 'file://' => array() ) );
		$options->setChroot( array( $dir ) );
		$options->setTempDir( $dir );
		$options->setFontDir( $fonts );
		$options->setFontCache( $dir );
		$options->setLogOutputFile( $dir . '/dompdf.log' );
		$options->setDefaultFont( 'DejaVu Sans' );
		$options->setIsFontSubsettingEnabled( true );

		return $options;
	}

	/**
	 * Renders the template to HTML. Every value is escaped in the template.
	 *
	 * @param InvoiceData           $data   Invoice data.
	 * @param array<string, string> $images Image paths inside the render folder ("" = none).
	 */
	public function html( InvoiceData $data, array $images ): string {
		ob_start();
		$this->include_template(
			array(
				'data'   => $data,
				'images' => $images,
			)
		);
		$html = ob_get_clean();

		return is_string( $html ) ? $html : '';
	}

	/**
	 * Path of the last render folder.
	 */
	public function last_dir(): string {
		return $this->last_dir;
	}

	/**
	 * Includes the template with its two variables $data and $images.
	 *
	 * @param array{data: InvoiceData, images: array<string, string>} $vars Template variables.
	 */
	private function include_template( array $vars ): void {
		$data   = $vars['data'];
		$images = $vars['images'];
		include $this->template;
	}

	/**
	 * Creates the render folder: system temp folder, random name (128 bits).
	 *
	 * @throws \RuntimeException When the folder cannot be created.
	 */
	private function make_dir(): string {
		$dir = rtrim( get_temp_dir(), '/' ) . '/dextora-ua-b2b-' . bin2hex( random_bytes( 16 ) );

		if ( ! wp_mkdir_p( $dir ) ) {
			throw new \RuntimeException( 'render_dir' );
		}

		$real = realpath( $dir );
		if ( false === $real ) {
			throw new \RuntimeException( 'render_dir' );
		}

		$this->last_dir = $real;

		return $real;
	}

	/**
	 * Loads the Strauss-prefixed dompdf.
	 *
	 * @throws \RuntimeException When the files are missing.
	 */
	private function load_vendor(): void {
		if ( class_exists( Options::class ) ) {
			return;
		}

		if ( ! is_readable( $this->autoload ) ) {
			throw new \RuntimeException( 'vendor_missing' );
		}

		require_once $this->autoload;
	}
}
