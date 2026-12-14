<?php
/**
 * T-B2B-10, T-B2B-24 (privacy), T-B2B-28 + G2 log redaction, T-B2B-32/T-B2B-33 (payee section),
 * T-B2B-36 (real WordPress type checks), T-B2B-39 (order query), T-B2B-43 (uninstall).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Integration;

use Dextora\B2B\Download\DownloadController;
use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Download\RateLimiter;
use Dextora\B2B\Invoice\ImageCopy;
use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

/**
 * @coversNothing
 */
final class DataTest extends B2BTestCase {

	public function test_exporter_lists_customer_and_order_values(): void {
		$user = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'b2b-test-export@example.com',
			)
		);
		update_user_meta( $user, Keys::META_TAX_CODE, '1759013776' );
		$order = $this->order(
			array(
				'email'    => 'b2b-test-export@example.com',
				'tax_code' => '1759013776',
			)
		);
		$order->update_meta_data( Keys::WC_FIELD_PREFIX . Keys::FIELD_VAT_NUMBER, '123456789012' );
		$order->save();

		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$this->assertArrayHasKey( 'dextora-ua-b2b', $exporters );
		$result = call_user_func( $exporters['dextora-ua-b2b']['callback'], 'b2b-test-export@example.com', 1 );

		$json = (string) wp_json_encode( $result['data'] );
		$this->assertStringContainsString( '1759013776', $json );
		$this->assertStringContainsString( '123456789012', $json, 'The WooCommerce copy of the block field is exported.' );
		$this->assertTrue( $result['done'] );
	}

	public function test_eraser_keeps_order_data_unless_the_store_setting_says_so(): void {
		$user = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'b2b-test-erase@example.com',
			)
		);
		update_user_meta( $user, Keys::META_TAX_CODE, '1759013776' );
		$order = $this->order(
			array(
				'email'    => 'b2b-test-erase@example.com',
				'tax_code' => '1759013776',
			)
		);
		$path  = (string) Plugin::instance()->invoices()->generate( $order, 'checkout' );

		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		$erase   = $erasers['dextora-ua-b2b']['callback'];

		update_option( 'woocommerce_erasure_request_removes_order_data', 'no' );
		$result = call_user_func( $erase, 'b2b-test-erase@example.com', 1 );
		$this->assertTrue( $result['items_removed'] );
		$this->assertTrue( $result['items_retained'] );
		$this->assertSame( '', get_user_meta( $user, Keys::META_TAX_CODE, true ) );
		$this->assertSame( '1759013776', $this->reload( $order )->get_meta( Keys::META_TAX_CODE ) );
		$this->assertFileExists( $path );

		update_option( 'woocommerce_erasure_request_removes_order_data', 'yes' );
		call_user_func( $erase, 'b2b-test-erase@example.com', 1 );
		$fresh = $this->reload( $order );
		$this->assertSame( '', $fresh->get_meta( Keys::META_TAX_CODE ) );
		$this->assertNotSame( '', InvoiceService::number( $fresh ), 'The invoice number stays (accounting).' );
		$this->assertFileDoesNotExist( $path );
	}

	public function test_logs_carry_no_tax_code_phone_order_key_or_link_key(): void {
		$db = $GLOBALS['wpdb'];

		update_option( 'dextora_debug_until', time() + 3600 );
		$order = $this->order( array( 'tax_code' => '1759013776' ) );
		$order->set_billing_phone( '+380501234567' );
		$order->save();
		Plugin::instance()->invoices()->generate( $order, 'checkout' );
		Plugin::instance()->invoices()->generate( $order, 'regenerate', 1 );
		$controller = new DownloadController( Plugin::instance()->invoices(), array( LinkSigner::class, 'from_secrets' ), new RateLimiter() );
		$controller->decide(
			array(
				'order' => (string) $order->get_id(),
				'exp'   => '1',
				'sig'   => str_repeat( 'a', 64 ),
			),
			0,
			'192.0.2.99'
		);
		delete_option( 'dextora_debug_until' );

		$key   = (string) \Dextora\Core\Plugin::instance()->secrets( 'ua-b2b' )->get( Keys::SECRET_LINK_KEY );
		$table = $db->prefix . 'dextora_log';
		$rows  = $db->get_results( $db->prepare( 'SELECT * FROM %i', $table ), ARRAY_A );
		$text  = (string) wp_json_encode( $rows );
		$notes = (string) wp_json_encode( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) );

		$this->assertStringContainsString( 'invoice.generated', $text );
		foreach ( array( '1759013776', '380501234567', $order->get_order_key(), $key ) as $secret ) {
			$this->assertStringNotContainsString( $secret, $text );
			$this->assertStringNotContainsString( $secret, $notes );
		}
	}

	public function test_shop_manager_cannot_change_payee_details_admin_change_is_audited(): void {
		$service = \Dextora\Core\Plugin::instance()->settings_service();
		$owner   = \Dextora\Core\Plugin::instance()->owner( 'ua-b2b' );
		$this->assertNotNull( $owner );

		$order = $this->order();
		Plugin::instance()->invoices()->generate( $order, 'checkout' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$denied = $service->save( $owner, array( 'supplier_iban' => 'UA903052992990004149123456789' ) );
		$this->assertInstanceOf( \WP_Error::class, $denied );
		$this->assertSame( 403, $denied->get_error_data()['status'] ?? null );
		$this->assertSame( self::SUPPLIER['supplier_iban'], get_option( Keys::OPTION_SETTINGS )['supplier_iban'] );

		$ok = $service->save( $owner, array( 'signatory' => 'Директор' ) );
		$this->assertIsArray( $ok, 'A shop manager may change the other sections.' );

		$mails = array();
		add_filter(
			'pre_wp_mail',
			static function ( $pre, $atts ) use ( &$mails ) {
				$mails[] = $atts;
				return true;
			},
			10,
			2
		);
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$saved = $service->save( $owner, array( 'supplier_iban' => 'UA903052992990004149123456789' ) );
		$this->assertIsArray( $saved );
		$this->assertCount( 1, $mails );
		$this->assertStringContainsString( '6789', (string) $mails[0]['message'] );
		$this->assertStringNotContainsString( 'UA903052992990004149123456789', (string) $mails[0]['message'] );

		Plugin::instance()->forget_settings();
		$this->assertTrue( Plugin::instance()->invoices()->is_outdated( $this->reload( $order ) ) );
	}

	public function test_settings_validation_refuses_bad_values(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$service = \Dextora\Core\Plugin::instance()->settings_service();
		$owner   = \Dextora\Core\Plugin::instance()->owner( 'ua-b2b' );
		$this->assertNotNull( $owner );

		foreach ( array(
			array( 'supplier_iban' => 'UA213223130000026007233566002' ),
			array( 'supplier_code' => '00032107' ),
			array( 'supplier_name' => str_repeat( 'я', 141 ) ),
			array( 'invoice_prefix' => 'inv/1' ),
			array( 'payment_purpose' => 'Оплата {buyer}' ),
			array( 'invoice_next_number' => 0 ),
		) as $bad ) {
			$this->assertInstanceOf( \WP_Error::class, $service->save( $owner, $bad ), (string) wp_json_encode( $bad ) );
		}
	}

	public function test_image_checks_with_real_wordpress_functions(): void {
		$uploads = wp_get_upload_dir();
		$dir     = $uploads['basedir'] . '/b2b-test';
		wp_mkdir_p( $dir );

		$png = $dir . '/logo.png';
		imagepng( imagecreatetruecolor( 20, 20 ), $png );
		$svg = $dir . '/evil.png';
		file_put_contents( $svg, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' );
		$poly = $dir . '/shell.php.png';
		file_put_contents( $poly, "GIF89a\x01\x00\x01\x00<?php echo 1; ?>" );

		$this->assertNull( ImageCopy::check_file( $png ) );
		$this->assertSame( 'type', ImageCopy::check_file( $svg ) );
		$this->assertSame( 'type', ImageCopy::check_file( $poly ) );

		$id = self::factory()->attachment->create_upload_object( $png );
		$this->assertNull( ImageCopy::check_attachment( (int) $id ) );

		foreach ( array( $png, $svg, $poly ) as $file ) {
			wp_delete_file( $file );
		}
	}

	public function test_business_filter_uses_the_order_query(): void {
		$business = $this->order();
		$private  = $this->order();
		$private->update_meta_data( Keys::META_IS_BUSINESS, 'no' );
		$private->save();

		if ( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			// HPOS list table: the clause goes into the WooCommerce order query.
			$ids = wc_get_orders(
				\Dextora\B2B\Admin\OrdersList::apply(
					array(
						'limit'  => -1,
						'return' => 'ids',
					)
				)
			);
		} else {
			// Posts list table: the clause goes into the main WP_Query (pre_get_posts).
			$query = new \WP_Query(
				\Dextora\B2B\Admin\OrdersList::apply(
					array(
						'post_type'      => 'shop_order',
						'post_status'    => 'any',
						'fields'         => 'ids',
						'posts_per_page' => -1,
					)
				)
			);
			$ids   = array_map( 'intval', $query->posts );
		}

		$this->assertContains( $business->get_id(), $ids );
		$this->assertNotContains( $private->get_id(), $ids );
	}

	public function test_uninstall_keeps_order_data_and_files_by_default(): void {
		$order = $this->order();
		$path  = (string) Plugin::instance()->invoices()->generate( $order, 'checkout' );
		$this->assertNotNull( LinkSigner::from_secrets() );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'dextora-ua-b2b/dextora-ua-b2b.php' );
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';

		foreach ( array( Keys::OPTION_SETTINGS, Keys::OPTION_ENCRYPTED, Keys::OPTION_SEQUENCE, Keys::OPTION_STORAGE ) as $option ) {
			$this->assertFalse( get_option( $option ), $option );
		}
		$this->assertSame( '43005393', $this->reload( $order )->get_meta( Keys::META_TAX_CODE ) );
		$this->assertFileExists( $path );
	}

	public function test_uninstall_with_opt_in_deletes_only_own_pdf_files(): void {
		$this->settings( array( 'delete_documents' => true ) );
		$order = $this->order();
		$path  = (string) Plugin::instance()->invoices()->generate( $order, 'checkout' );
		$dir   = dirname( $path );
		$keep  = $dir . '/notes.txt';
		file_put_contents( $keep, 'not ours' );
		$outside = dirname( $dir, 2 ) . '/b2b-test-outside.pdf';
		file_put_contents( $outside, '%PDF-outside' );
		symlink( $outside, $dir . '/' . str_repeat( 'e', 32 ) . '.pdf' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'dextora-ua-b2b/dextora-ua-b2b.php' );
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFileDoesNotExist( $path );
		$this->assertFileExists( $keep, 'Unknown files stay.' );
		$this->assertFileExists( $outside, 'Links are not followed.' );
		$this->assertSame( '43005393', $this->reload( $order )->get_meta( Keys::META_TAX_CODE ) );

		wp_delete_file( $keep );
		wp_delete_file( $dir . '/' . str_repeat( 'e', 32 ) . '.pdf' );
		wp_delete_file( $outside );
	}
}
