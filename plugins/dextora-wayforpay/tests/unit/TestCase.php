<?php
/**
 * Base test case of the WayForPay module unit tests (Brain Monkey, no WordPress).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

require_once dirname( __DIR__, 4 ) . '/tests/shims/woocommerce.php';
require_once __DIR__ . '/Support/WcDateTime.php';

if ( ! defined( 'Dextora\\WayForPay\\VERSION' ) ) {
	define( 'Dextora\\WayForPay\\VERSION', '0.1.0' );
	define( 'Dextora\\WayForPay\\FILE', dirname( __DIR__, 2 ) . '/dextora-wayforpay.php' );
}

abstract class TestCase extends PhpUnitTestCase {

	/**
	 * Key of the known-answer tests. Made up for the tests; never a provider key.
	 */
	public const KAT_KEY = 'dextora-unit-kat-key';

	/**
	 * Fake options.
	 *
	 * @var array<string, mixed>
	 */
	protected array $options = array();

	/**
	 * Fake transients.
	 *
	 * @var array<string, mixed>
	 */
	protected array $transients = array();

	/**
	 * Mails sent.
	 *
	 * @var array<int, array<mixed>>
	 */
	protected array $mails = array();

	/**
	 * Actions fired.
	 *
	 * @var array<int, array<mixed>>
	 */
	protected array $actions = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->options    = array();
		$this->transients = array();
		$this->mails      = array();
		$this->actions    = array();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();

		Functions\when( 'wp_json_encode' )->alias(
			static function ( $data, $flags = 0, $depth = 512 ) {
				return json_encode( $data, $flags, $depth );
			}
		);
		Functions\when( 'wp_parse_url' )->alias(
			static function ( $url, $component = -1 ) {
				return parse_url( $url, $component );
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $fallback = false ) {
				return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value ) {
				$this->options[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'get_transient' )->alias(
			function ( $name ) {
				return $this->transients[ $name ] ?? false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			function ( $name, $value ) {
				$this->transients[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'home_url' )->justReturn( 'https://shop.example/' );
		Functions\when( 'add_query_arg' )->alias(
			static function ( $key, $value, $url ) {
				return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value;
			}
		);
		Functions\when( 'is_email' )->alias(
			static function ( $email ) {
				return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
			}
		);
		Functions\when( 'wp_mail' )->alias(
			function ( ...$args ) {
				$this->mails[] = $args;
				return true;
			}
		);
		Functions\when( 'do_action' )->alias(
			function ( ...$args ) {
				$this->actions[] = $args;
			}
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'plugin_basename' )->alias(
			static function ( $file ) {
				return 'dextora-wayforpay/' . basename( $file );
			}
		);
		Functions\when( 'determine_locale' )->justReturn( 'uk' );
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'wp_date' )->alias(
			static function ( $format, $time ) {
				return gmdate( $format, $time );
			}
		);
	}

	/**
	 * Config with live and test credentials (made-up values).
	 *
	 * @param array<string, mixed>  $over    Setting overrides.
	 * @param array<string, string> $secrets Secret overrides.
	 */
	protected function config( array $over = array(), array $secrets = array() ): \Dextora\WayForPay\Support\Config {
		$values  = array_merge(
			array(
				'merchant_account'      => 'live_shop',
				'test_merchant_account' => 'test_shop',
				'test_mode'             => false,
				'merchant_domain'       => 'shop.example',
			),
			$over
		);
		$secrets = array_merge(
			array(
				'secret_key'      => 'live-key-made-up',
				'test_secret_key' => 'test-key-made-up',
			),
			$secrets
		);

		return new \Dextora\WayForPay\Support\Config(
			$values,
			static function ( string $key ) use ( $secrets ): ?string {
				return $secrets[ $key ] ?? null;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}
