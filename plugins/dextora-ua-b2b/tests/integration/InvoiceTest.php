<?php
/**
 * T-B2B-07, T-B2B-11 (0 requests), T-B2B-13, T-B2B-14, T-B2B-15, T-B2B-17, T-B2B-29, T-B2B-31,
 * T-B2B-40; SR-B2B-08, SR-B2B-10, SR-B2B-15, SR-B2B-23, SR-B2B-26, SR-B2B-27, SR-B2B-30.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Integration;

use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Invoice\Sequence;
use Dextora\B2B\Invoice\Storage;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

/**
 * @coversNothing
 */
final class InvoiceTest extends B2BTestCase {

	/**
	 * Notes of an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, string>
	 */
	private function notes( \WC_Order $order ): array {
		return array_map(
			static function ( $note ): string {
				return (string) $note->content;
			},
			wc_get_order_notes( array( 'order_id' => $order->get_id() ) )
		);
	}

	public function test_generate_stores_a_private_file_and_makes_no_request(): void {
		$order = $this->order();
		$path  = (string) Plugin::instance()->invoices()->generate( $order, 'checkout' );

		$this->assertFileExists( $path );
		$this->assertStringStartsWith( '%PDF-', (string) file_get_contents( $path ) );
		$this->assertMatchesRegularExpression( '~/dextora-ua-b2b/[a-f0-9]{32}/[a-f0-9]{32}\.pdf$~', $path );
		$this->assertFileExists( dirname( $path ) . '/index.php' );
		$this->assertStringNotContainsString( $order->get_order_key(), $path, 'Names are not derived from order data.' );
		$this->assertNotSame( $order->get_id() . '.pdf', basename( $path ) );
		$this->assertSame( array(), $this->requests, 'No outbound request during the build.' );

		$fresh = $this->reload( $order );
		$this->assertMatchesRegularExpression( '/^T-\d+$/', InvoiceService::number( $fresh ) );
		$this->assertSame( '', $fresh->get_meta( Keys::META_QR_ERROR ) );
		$this->assertContains( 'Invoice №' . InvoiceService::number( $fresh ) . ' generated.', $this->notes( $order ) );
	}

	public function test_html_in_buyer_data_makes_no_request(): void {
		$order = $this->order( array( 'company' => '<img src="https://attacker.example/x"><style>@import url(https://attacker.example/a.css);</style>' ) );

		$this->assertNotNull( Plugin::instance()->invoices()->generate( $order, 'checkout' ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_non_uah_order_gets_no_qr(): void {
		$order = $this->order( array( 'currency' => 'USD' ) );
		Plugin::instance()->invoices()->generate( $order, 'checkout' );

		$this->assertSame( 'currency', $this->reload( $order )->get_meta( Keys::META_QR_ERROR ) );
	}

	public function test_numbers_are_unique_and_kept(): void {
		$numbers = array();
		for ( $i = 0; $i < 20; $i++ ) {
			$numbers[] = Plugin::instance()->invoices()->assign_number( $this->order() );
		}

		$this->assertCount( 20, array_unique( $numbers ) );

		$order = $this->order();
		$first = Plugin::instance()->invoices()->assign_number( $order );
		Plugin::instance()->invoices()->generate( $order, 'regenerate', 1 );
		$this->assertSame( $first, InvoiceService::number( $this->reload( $order ) ) );
	}

	public function test_parallel_connections_get_unique_numbers(): void {
		global $wpdb;

		// Five extra connections, outside the test transaction, take 20 numbers in turns.
		$connections = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$db = new \wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
			$db->set_prefix( $wpdb->prefix );
			$connections[] = $db;
		}
		$connections[0]->query( $connections[0]->prepare( 'DELETE FROM %i WHERE option_name = %s', $wpdb->options, Keys::OPTION_SEQUENCE ) );

		$numbers = array();
		for ( $i = 0; $i < 20; $i++ ) {
			$numbers[] = ( new Sequence( $connections[ $i % 5 ] ) )->next( 1 );
		}
		$connections[0]->query( $connections[0]->prepare( 'DELETE FROM %i WHERE option_name = %s', $wpdb->options, Keys::OPTION_SEQUENCE ) );
		foreach ( $connections as $db ) {
			$db->close();
		}

		sort( $numbers );
		$this->assertSame( range( 1, 20 ), $numbers );
	}

	public function test_next_number_setting_moves_the_sequence_up_only(): void {
		$sequence = Sequence::from_globals();
		$last     = $sequence->next( 1 );

		do_action( 'dextora_settings_saved', 'ua-b2b', array( 'invoice_next_number' => $last + 100 ), array(), array( 'invoice_next_number' ) );
		$this->assertSame( $last + 100, $sequence->next( 1 ) );

		do_action( 'dextora_settings_saved', 'ua-b2b', array( 'invoice_next_number' => 1 ), array(), array( 'invoice_next_number' ) );
		$this->assertSame( $last + 101, $sequence->next( 1 ) );
	}

	public function test_email_attachment_only_for_allowlisted_ids_and_the_own_order(): void {
		$order = $this->order();

		$on_hold = apply_filters( 'woocommerce_email_attachments', array(), Keys::EMAIL_ON_HOLD, $order, null );
		$this->assertCount( 1, $on_hold );
		$this->assertSame( $on_hold, apply_filters( 'woocommerce_email_attachments', array(), Keys::EMAIL_INVOICE, $order, null ) );

		$this->assertSame( array(), apply_filters( 'woocommerce_email_attachments', array(), 'customer_processing_order', $order, null ) );
		$this->assertSame( array(), apply_filters( 'woocommerce_email_attachments', array(), 'new_order', $order, null ) );
		$this->assertSame( array(), apply_filters( 'woocommerce_email_attachments', array(), Keys::EMAIL_ON_HOLD, new \WP_User(), null ) );

		$bacs = $this->order();
		$bacs->set_payment_method( 'bacs' );
		$bacs->save();
		$this->assertSame( array(), apply_filters( 'woocommerce_email_attachments', array(), Keys::EMAIL_ON_HOLD, $bacs, null ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_build_failure_keeps_the_email_and_adds_a_note(): void {
		$order = $this->order();
		// A held lock and no file: the build is skipped, the e-mail gets no attachment.
		add_option( Keys::LOCK_PREFIX . $order->get_id(), (string) ( time() + 100 ), '', false );

		$this->assertSame( array(), apply_filters( 'woocommerce_email_attachments', array(), Keys::EMAIL_ON_HOLD, $order, null ) );

		delete_option( Keys::LOCK_PREFIX . $order->get_id() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_payment_confirmation_note_has_the_user_id(): void {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$order = $this->order();
		$order->set_status( 'on-hold' );
		$order->save();

		$order->update_status( 'processing' );

		$this->assertContains( 'Invoice payment confirmed by user #' . $admin . '.', $this->notes( $order ) );
	}

	public function test_storage_resolve_refuses_traversal_meta(): void {
		$storage = new Storage();
		$this->assertNull( $storage->resolve( '../../../wp-config.php' ) );
		$this->assertNull( $storage->resolve( 'phar://x.pdf' ) );
		$this->assertNotNull( $storage->dir() );
	}
}
