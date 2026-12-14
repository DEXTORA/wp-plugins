<?php
/**
 * T-B2B-23, T-B2B-25, T-B2B-27, T-B2B-38, T-B2B-14, T-B2B-41; SR-B2B-11, SR-B2B-12, SR-B2B-14,
 * SR-B2B-19, SR-B2B-21. Negative security tests of the admin actions (G1).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Integration;

use Dextora\B2B\Admin\OrderActions;
use Dextora\B2B\Admin\OrderBox;
use Dextora\B2B\Download\DownloadController;
use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Download\RateLimiter;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

/**
 * @coversNothing
 */
final class AccessTest extends B2BTestCase {

	/**
	 * Controller under test.
	 *
	 * @var DownloadController
	 */
	private DownloadController $controller;

	public function set_up(): void {
		parent::set_up();
		$this->controller = new DownloadController( Plugin::instance()->invoices(), array( LinkSigner::class, 'from_secrets' ), new RateLimiter() );
	}

	/**
	 * Request values of a fresh signed link.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	private function link( \WC_Order $order ): array {
		$signer = LinkSigner::from_secrets();
		$this->assertNotNull( $signer, 'The link key can be stored (sodium).' );
		$args = $signer->args( $order->get_id(), $order->get_order_key() );

		return array(
			'order' => $args[ Keys::QUERY_ORDER ],
			'exp'   => $args[ Keys::QUERY_EXP ],
			'sig'   => $args[ Keys::QUERY_SIG ],
		);
	}

	public function test_guest_owner_other_customer_and_staff(): void {
		$owner   = self::factory()->user->create( array( 'role' => 'customer' ) );
		$other   = self::factory()->user->create( array( 'role' => 'customer' ) );
		$manager = self::factory()->user->create( array( 'role' => 'shop_manager' ) );
		$order   = $this->order( array( 'customer_id' => $owner ) );

		$this->assertSame( 200, $this->controller->decide( $this->link( $order ), 0, '192.0.2.10' )['status'], 'Guest with a signed link.' );
		$this->assertSame( 403, $this->controller->decide( array( 'order' => (string) $order->get_id() ), 0, '192.0.2.10' )['status'], 'Guest without a signature.' );
		$this->assertSame( 200, $this->controller->decide( array( 'order' => (string) $order->get_id() ), $owner, '192.0.2.10' )['status'], 'Owner.' );
		$this->assertSame( 403, $this->controller->decide( array( 'order' => (string) $order->get_id() ), $other, '192.0.2.10' )['status'], 'Another customer.' );
		$this->assertSame( 200, $this->controller->decide( array( 'order' => (string) $order->get_id() ), $manager, '192.0.2.10' )['status'], 'Shop manager.' );

		$link        = $this->link( $order );
		$link['exp'] = (string) ( (int) $link['exp'] - 10 );
		$this->assertSame( 403, $this->controller->decide( $link, 0, '192.0.2.10' )['status'], 'Changed expiry.' );

		$other_order   = $this->order();
		$link          = $this->link( $other_order );
		$link['order'] = (string) $order->get_id();
		$this->assertSame( 403, $this->controller->decide( $link, 0, '192.0.2.10' )['status'], 'Signature of another order.' );
	}

	public function test_rate_limit_and_valid_links_are_never_blocked(): void {
		$order = $this->order();
		$ip    = '192.0.2.77';
		for ( $i = 0; $i < RateLimiter::LIMIT; $i++ ) {
			$this->controller->decide( array( 'order' => (string) $order->get_id() ), 0, $ip );
		}

		$this->assertSame( 429, $this->controller->decide( array( 'order' => (string) $order->get_id() ), 0, $ip )['status'] );
		$this->assertSame( 200, $this->controller->decide( $this->link( $order ), 0, $ip )['status'] );
	}

	public function test_meta_path_is_resolved_inside_the_folder_only(): void {
		$order = $this->order();
		Plugin::instance()->invoices()->generate( $order, 'checkout' );
		$link = $this->link( $order );

		foreach ( array( '../../../wp-config.php', '/etc/passwd', 'phar://x.pdf', 'file:///etc/passwd' ) as $bad ) {
			$fresh = $this->reload( $order );
			$fresh->update_meta_data( Keys::META_INVOICE_FILE, $bad );
			$fresh->save();
			// The lock makes the endpoint skip a rebuild, so only the stored path counts.
			add_option( Keys::LOCK_PREFIX . $order->get_id(), (string) ( time() + 100 ), '', false );
			$result = $this->controller->decide( $link, 0, '192.0.2.11' );
			delete_option( Keys::LOCK_PREFIX . $order->get_id() );

			$this->assertSame( 404, $result['status'], $bad );
			$this->assertSame( '', $result['path'] );
		}
	}

	/**
	 * Admin actions with a role and a nonce state.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public function denied_cases(): array {
		$out = array();
		foreach ( array( Keys::ACTION_DOWNLOAD, Keys::ACTION_REGENERATE, Keys::ACTION_SEND ) as $action ) {
			$out[ $action . ' logged out' ]        = array( $action, '', 'valid' );
			$out[ $action . ' subscriber' ]        = array( $action, 'subscriber', 'valid' );
			$out[ $action . ' customer' ]          = array( $action, 'customer', 'valid' );
			$out[ $action . ' manager no nonce' ]  = array( $action, 'shop_manager', 'none' );
			$out[ $action . ' manager bad nonce' ] = array( $action, 'shop_manager', 'wrong' );
		}

		return $out;
	}

	/**
	 * @dataProvider denied_cases
	 *
	 * @param string $action Action.
	 * @param string $role   Role ("" = logged out).
	 * @param string $nonce  Nonce state.
	 */
	public function test_admin_actions_are_refused( string $action, string $role, string $nonce ): void {
		$order  = $this->order();
		$before = count( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) );
		wp_set_current_user( '' === $role ? 0 : self::factory()->user->create( array( 'role' => $role ) ) );

		$value = '';
		if ( 'valid' === $nonce ) {
			$value = wp_create_nonce( OrderActions::nonce_action( $action, $order->get_id() ) );
		} elseif ( 'wrong' === $nonce ) {
			$value = wp_create_nonce( OrderActions::nonce_action( $action, $order->get_id() + 1 ) );
		}

		try {
			( new OrderActions( Plugin::instance() ) )->run( $action, $order->get_id(), $value );
			$this->fail( 'The action ran.' );
		} catch ( \WPDieException $e ) {
			$this->assertNotSame( '', $e->getMessage() );
		}

		$this->assertSame( '', $this->reload( $order )->get_meta( Keys::META_INVOICE_FILE ), 'No new file.' );
		$this->assertCount( $before, wc_get_order_notes( array( 'order_id' => $order->get_id() ) ), 'No note, no e-mail.' );
	}

	public function test_regenerate_with_nonce_and_capability_writes_a_note(): void {
		$manager = self::factory()->user->create( array( 'role' => 'shop_manager' ) );
		wp_set_current_user( $manager );
		$order = $this->order();
		$nonce = wp_create_nonce( OrderActions::nonce_action( Keys::ACTION_REGENERATE, $order->get_id() ) );

		$result = ( new OrderActions( Plugin::instance() ) )->run( Keys::ACTION_REGENERATE, $order->get_id(), $nonce );

		$this->assertTrue( $result['done'] ?? false );
		$notes = array_map(
			static function ( $note ): string {
				return (string) $note->content;
			},
			wc_get_order_notes( array( 'order_id' => $order->get_id() ) )
		);
		$this->assertContains( 'Invoice №' . $this->reload( $order )->get_meta( Keys::META_INVOICE_NUMBER ) . ' regenerated by user #' . $manager . '.', $notes );
	}

	public function test_order_box_escapes_stored_values(): void {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$order = $this->order();
		$order->update_meta_data( Keys::META_TAX_CODE, '"><script>alert(1)</script>' );
		$order->update_meta_data( Keys::META_VAT_NUMBER, '<img src=x onerror=alert(1)>' );
		$order->save();

		ob_start();
		( new OrderBox( Plugin::instance() ) )->render( $order );
		$html = (string) ob_get_clean();

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( '<img src=x', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
	}
}
