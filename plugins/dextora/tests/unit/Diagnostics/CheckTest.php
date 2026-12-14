<?php
/**
 * Tests of the diagnostic check object.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Diagnostics;

use Brain\Monkey\Functions;
use Dextora\Core\Diagnostics\Check;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Diagnostics\Check
 */
final class CheckTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'admin_url' )->justReturn( 'http://shop.test/wp-admin/' );
	}

	/**
	 * @dataProvider statuses
	 */
	public function test_maps_string_status( string $status ): void {
		$check = new Check(
			'a',
			'Label',
			static function () use ( $status ): string {
				return $status;
			}
		);

		$result = $check->run();

		self::assertSame( $status, $result['status'] );
		self::assertSame( 'a', $result['id'] );
		self::assertFalse( $result['remote'] );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function statuses(): array {
		return array(
			'pass' => array( 'pass' ),
			'warn' => array( 'warn' ),
			'fail' => array( 'fail' ),
		);
	}

	public function test_array_result_carries_text_and_https_fix_url(): void {
		$check = new Check(
			'b',
			'<b>Label</b>',
			static function (): array {
				return array(
					'status'  => 'warn',
					'text'    => 'Short <i>text</i>',
					'fix_url' => 'https://dextora.agency/docs',
				);
			}
		);

		$result = $check->run();

		self::assertSame( 'warn', $result['status'] );
		self::assertSame( 'Short text', $result['text'] );
		self::assertSame( 'Label', $result['label'] );
		self::assertSame( 'https://dextora.agency/docs', $result['fix_url'] );
	}

	/**
	 * @dataProvider unsafe_urls
	 */
	public function test_drops_unsafe_fix_url( string $url ): void {
		self::assertSame( '', Check::clean_url( $url ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function unsafe_urls(): array {
		return array(
			'javascript'  => array( 'javascript:alert(1)' ),
			'http other'  => array( 'http://evil.test/' ),
			'data'        => array( 'data:text/html,x' ),
			'html inject' => array( 'https://a.test/"><script>' ),
		);
	}

	public function test_keeps_admin_url(): void {
		self::assertSame( 'http://shop.test/wp-admin/admin.php?page=dextora', Check::clean_url( 'http://shop.test/wp-admin/admin.php?page=dextora' ) );
	}

	public function test_invalid_result_is_fail(): void {
		$check = new Check(
			'c',
			'Label',
			static function (): string {
				return 'ok';
			}
		);

		self::assertSame( 'fail', $check->run()['status'] );
	}

	public function test_exception_is_fail_without_details(): void {
		$check = new Check(
			'd',
			'Label',
			static function (): string {
				throw new \RuntimeException( 'Failed in /var/www/secret/path.php with key fake_secret_123' );
			}
		);

		$result = $check->run();

		self::assertSame( 'fail', $result['status'] );
		self::assertStringNotContainsString( '/var/www', $result['text'] );
		self::assertStringNotContainsString( 'fake_secret_123', $result['text'] );
	}

	public function test_remote_flag_and_id_copy(): void {
		$check = new Check(
			'e',
			'Label',
			static function (): string {
				return 'pass';
			},
			true
		);
		$copy  = $check->with_id( 'mod.e' );

		self::assertTrue( $check->is_remote() );
		self::assertSame( 'e', $check->id() );
		self::assertSame( 'mod.e', $copy->id() );
		self::assertSame( 'Label', $copy->label() );
	}
}
