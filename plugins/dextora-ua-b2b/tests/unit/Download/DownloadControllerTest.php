<?php
/**
 * T-B2B-23 (access rules), T-B2B-26 (headers), T-B2B-27 (rate limit); SR-B2B-11, 13, 14.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Download;

use Brain\Monkey\Functions;
use Dextora\B2B\Download\DownloadController;
use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Download\RateLimiter;
use Dextora\B2B\Invoice\InvoiceBuilder;
use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Invoice\PdfRenderer;
use Dextora\B2B\Invoice\QrFactory;
use Dextora\B2B\Invoice\Sequence;
use Dextora\B2B\Invoice\Storage;
use Dextora\B2B\Support\Keys;
use Dextora\B2B\Tests\Unit\TestCase;
use Dextora\B2B\Tests\Unit\Support\FakeOrder;
use Dextora\Core\Lib\Qr\NbuQr;

/**
 * @covers \Dextora\B2B\Download\DownloadController
 * @covers \Dextora\B2B\Download\RateLimiter
 */
final class DownloadControllerTest extends TestCase {


	/**
	 * Order.
	 *
	 * @var FakeOrder
	 */
	private FakeOrder $order;

	/**
	 * Folder.
	 *
	 * @var string
	 */
	private string $dir;

	/**
	 * Controller under test.
	 *
	 * @var DownloadController
	 */
	private DownloadController $controller;

	/**
	 * Signer.
	 *
	 * @var LinkSigner
	 */
	private LinkSigner $signer;

	protected function setUp(): void {
		parent::setUp();

		$this->dir = $this->temp_dir();
		$storage   = new Storage( $this->dir );
		$name      = (string) $storage->write( "%PDF-1.7\n" );

		$this->order                                    = new FakeOrder();
		$this->order->props['id']                       = 42;
		$this->order->props['customer_id']              = 7;
		$this->order->props['order_key']                = 'wc_order_abc';
		$this->order->meta[ Keys::META_INVOICE_FILE ]   = $name;
		$this->order->meta[ Keys::META_INVOICE_NUMBER ] = 'INV-1';

		$order = $this->order;
		Functions\when( 'wc_get_order' )->alias(
			static function ( $id ) use ( $order ) {
				return 42 === $id ? $order : false;
			}
		);
		Functions\when( 'user_can' )->alias(
			static function ( $user_id, $cap ) {
				return 99 === $user_id && 'edit_shop_orders' === $cap;
			}
		);

		$this->signer = new LinkSigner( self::hmac_material() );
		$signer       = $this->signer;
		$invoices     = new InvoiceService(
			static function (): array {
				return array();
			},
			new Sequence( new \wpdb( '', '', '', '' ) ),
			new InvoiceBuilder(),
			new QrFactory( new NbuQr() ),
			new PdfRenderer(),
			$storage
		);

		$this->controller = new DownloadController(
			$invoices,
			static function () use ( $signer ): LinkSigner {
				return $signer;
			},
			new RateLimiter()
		);
	}

	/**
	 * Request values of a valid link.
	 *
	 * @param array<string, string> $over Overrides.
	 * @return array<string, string>
	 */
	private function params( array $over = array() ): array {
		$args = $this->signer->args( 42, 'wc_order_abc' );

		return array_merge(
			array(
				'order' => $args['dextora-ua-b2b-invoice'],
				'exp'   => $args['exp'],
				'sig'   => $args['sig'],
			),
			$over
		);
	}

	public function test_guest_with_valid_link_gets_the_file(): void {
		$result = $this->controller->decide( $this->params(), 0, '203.0.113.1' );

		self::assertSame( 200, $result['status'] );
		self::assertStringStartsWith( $this->dir . '/', $result['path'] );
		self::assertSame( 'invoice-INV-1.pdf', $result['name'] );
	}

	public function test_guest_without_or_with_wrong_signature_is_refused(): void {
		self::assertSame( 403, $this->controller->decide( array( 'order' => '42' ), 0, '203.0.113.2' )['status'] );
		self::assertSame( 403, $this->controller->decide( $this->params( array( 'sig' => str_repeat( 'a', 64 ) ) ), 0, '203.0.113.2' )['status'] );
		self::assertSame( 403, $this->controller->decide( $this->params( array( 'exp' => '1' ) ), 0, '203.0.113.2' )['status'] );
		self::assertSame( 403, $this->controller->decide( $this->params( array( 'order' => '43' ) ), 0, '203.0.113.2' )['status'] );
		self::assertSame( 403, $this->controller->decide( $this->params( array( 'order' => '42abc' ) ), 0, '203.0.113.2' )['status'] );
	}

	public function test_logged_in_owner_staff_and_other_customer(): void {
		self::assertSame( 200, $this->controller->decide( array( 'order' => '42' ), 7, '203.0.113.3' )['status'], 'Owner.' );
		self::assertSame( 200, $this->controller->decide( array( 'order' => '42' ), 99, '203.0.113.3' )['status'], 'Staff.' );
		self::assertSame( 403, $this->controller->decide( array( 'order' => '42' ), 8, '203.0.113.3' )['status'], 'Other customer.' );
	}

	public function test_order_of_another_gateway_is_refused(): void {
		$this->order->props['payment_method'] = 'bacs';

		self::assertSame( 403, $this->controller->decide( $this->params(), 7, '203.0.113.4' )['status'] );
	}

	public function test_path_comes_only_from_meta_and_is_checked(): void {
		$this->order->meta[ Keys::META_INVOICE_FILE ] = '../../../wp-config.php';
		Functions\when( 'add_option' )->justReturn( false );
		Functions\when( 'get_option' )->justReturn( (string) ( time() + 100 ) );

		self::assertSame( 404, $this->controller->decide( $this->params(), 7, '203.0.113.5' )['status'] );
	}

	public function test_rate_limit_after_twenty_failures_but_valid_links_pass(): void {
		$ip = '198.51.100.7';
		for ( $i = 0; $i < RateLimiter::LIMIT; $i++ ) {
			self::assertSame( 403, $this->controller->decide( array( 'order' => '42' ), 0, $ip )['status'] );
		}

		self::assertSame( 429, $this->controller->decide( array( 'order' => '42' ), 0, $ip )['status'] );
		self::assertSame( 200, $this->controller->decide( $this->params(), 0, $ip )['status'], 'A valid link is never blocked.' );
		self::assertSame( 403, $this->controller->decide( array( 'order' => '42' ), 0, '198.51.100.8' )['status'], 'Other IP.' );
	}

	public function test_headers(): void {
		$headers = DownloadController::headers( "inv\"o\r\nice.pdf" );

		self::assertSame( 'application/pdf', $headers['Content-Type'] );
		self::assertSame( 'attachment; filename="invoice.pdf"', $headers['Content-Disposition'] );
		self::assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
		self::assertStringContainsString( 'private, no-store', $headers['Cache-Control'] );
		self::assertStringContainsString( 'noindex', $headers['X-Robots-Tag'] );
	}

	/**
	 * Fixed test material for the HMAC (64 hex characters, not a real value).
	 */
	private static function hmac_material(): string {
		return str_repeat( '0123456789abcdef', 4 );
	}
}
