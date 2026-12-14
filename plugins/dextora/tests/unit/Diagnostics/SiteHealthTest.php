<?php
/**
 * Tests of the Site Health integration.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Diagnostics;

use Dextora\Core\Diagnostics\Diagnostics;
use Dextora\Core\Diagnostics\SiteHealth;

/**
 * @covers \Dextora\Core\Diagnostics\SiteHealth
 */
final class SiteHealthTest extends DiagnosticsTestCase {

	public function test_adds_core_and_local_module_tests_only(): void {
		$plugin = $this->plugin();
		$remote = 0;
		$plugin->modules()->register(
			$this->manifest(
				'ua-test',
				array(
					'diagnostics' => function () use ( &$remote ): array {
						return array(
							$this->check( 'local', static fn (): string => 'pass' ),
							$this->check(
								'api',
								static function () use ( &$remote ): string {
									++$remote;
									return 'pass';
								},
								true
							),
						);
					},
				)
			)
		);

		$tests = ( new SiteHealth( new Diagnostics( $plugin ) ) )->add_tests( array( 'direct' => array( 'other' => array() ) ) );

		self::assertArrayHasKey( 'other', $tests['direct'] );
		foreach ( array( 'hpos', 'checkout_type', 'action_scheduler', 'https', 'php_extensions', 'encryption_key', 'secrets_readable', 'ua_test_local' ) as $id ) {
			self::assertArrayHasKey( 'dextora_' . $id, $tests['direct'] );
		}
		self::assertArrayNotHasKey( 'dextora_ua_test_api', $tests['direct'] );
		self::assertArrayNotHasKey( 'dextora_php_version', $tests['direct'] );

		$result = ( $tests['direct']['dextora_https']['test'] )();

		self::assertSame( 'good', $result['status'] );
		self::assertSame( 'dextora_https', $result['test'] );
		self::assertSame(
			array(
				'label' => 'DEXTORA',
				'color' => 'blue',
			),
			$result['badge']
		);
		self::assertSame( 0, $remote );
	}

	public function test_result_maps_status_and_escapes_text(): void {
		$result = SiteHealth::result(
			array(
				'id'      => 'x',
				'label'   => '<b>L</b>',
				'status'  => 'fail',
				'text'    => '<script>alert(1)</script>',
				'fix_url' => 'https://dextora.agency/fix',
				'remote'  => false,
			),
			'dextora_x'
		);

		self::assertSame( 'critical', $result['status'] );
		self::assertStringNotContainsString( '<script>', $result['description'] );
		self::assertStringStartsWith( '<p>', $result['description'] );
		self::assertStringContainsString( 'https://dextora.agency/fix', $result['actions'] );
		self::assertStringNotContainsString( '<b>', $result['label'] );
	}

	public function test_warn_maps_to_recommended_and_no_link_without_fix_url(): void {
		$result = SiteHealth::result(
			array(
				'id'      => 'x',
				'label'   => 'L',
				'status'  => 'warn',
				'text'    => 'T',
				'fix_url' => '',
				'remote'  => false,
			),
			'dextora_x'
		);

		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( '', $result['actions'] );
	}

	public function test_creates_direct_list_when_missing(): void {
		$tests = ( new SiteHealth( new Diagnostics( $this->plugin() ) ) )->add_tests( array() );

		self::assertArrayHasKey( 'dextora_hpos', $tests['direct'] );
	}
}
