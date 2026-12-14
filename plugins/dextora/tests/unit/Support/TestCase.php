<?php
/**
 * Base test case: Brain Monkey, an in-memory options store and common WordPress stubs.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Support;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Dextora\Core\Support\RequestId;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

/**
 * Shared setup for the core unit tests.
 */
abstract class TestCase extends PhpUnitTestCase {

	/**
	 * In-memory options: name → value.
	 *
	 * @var array<string, mixed>
	 */
	protected array $options = array();

	/**
	 * Autoload flags passed to add_option()/update_option(): name → flag.
	 *
	 * @var array<string, mixed>
	 */
	protected array $autoload = array();

	/**
	 * In-memory transients: name → value.
	 *
	 * @var array<string, mixed>
	 */
	protected array $transients = array();

	/**
	 * Capabilities of the current user.
	 *
	 * @var array<int, string>
	 */
	protected array $caps = array();

	/**
	 * Current user id (0 = logged out).
	 *
	 * @var int
	 */
	protected int $user_id = 1;

	/**
	 * The global $wpdb of the unit bootstrap, restored after each test.
	 *
	 * @var mixed
	 */
	private $bootstrap_wpdb;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->bootstrap_wpdb = $GLOBALS['wpdb'] ?? null;
		RequestId::reset();

		$this->options    = array();
		$this->autoload   = array();
		$this->transients = array();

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
		Functions\when( 'esc_url_raw' )->alias( array( self::class, 'fake_esc_url_raw' ) );
		Functions\when( 'wp_strip_all_tags' )->alias(
			static function ( $text ) {
				return trim( strip_tags( (string) $text ) );
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $text ) {
				return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $text ) ) );
			}
		);
		Functions\when( 'sanitize_textarea_field' )->alias(
			static function ( $text ) {
				return trim( strip_tags( (string) $text ) );
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $fallback = false ) {
				return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) {
				$this->options[ $name ]  = $value;
				$this->autoload[ $name ] = $autoload;
				return true;
			}
		);
		Functions\when( 'add_option' )->alias(
			function ( $name, $value = '', $deprecated = '', $autoload = null ) {
				if ( array_key_exists( $name, $this->options ) ) {
					return false;
				}
				$this->options[ $name ]  = $value;
				$this->autoload[ $name ] = $autoload;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			function ( $name ) {
				$had = array_key_exists( $name, $this->options );
				unset( $this->options[ $name ] );
				return $had;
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
		Functions\when( 'delete_transient' )->alias(
			function ( $name ) {
				unset( $this->transients[ $name ] );
				return true;
			}
		);
		Functions\when( 'get_current_user_id' )->alias(
			function () {
				return $this->user_id;
			}
		);
		Functions\when( 'is_user_logged_in' )->alias(
			function () {
				return $this->user_id > 0;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $cap ) {
				return $this->user_id > 0 && in_array( $cap, $this->caps, true );
			}
		);
		Functions\when( 'is_multisite' )->justReturn( false );
		// Cookie requests by default: no application password.
		Functions\when( 'rest_get_authenticated_app_password' )->justReturn( null );
		Functions\when( 'is_email' )->alias(
			static function ( $email ) {
				return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
			}
		);
		Functions\when( 'sanitize_email' )->alias(
			static function ( $email ) {
				return (string) filter_var( trim( (string) $email ), FILTER_SANITIZE_EMAIL );
			}
		);
	}

	protected function tearDown(): void {
		$GLOBALS['wpdb'] = $this->bootstrap_wpdb;
		// Count the Mockery expectations of Brain Monkey as assertions.
		$this->addToAssertionCount( \Mockery::getContainer()->mockery_getExpectationCount() );
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A partial Mockery double of wpdb (real prepare() from the shim).
	 */
	protected static function mock_wpdb(): \Mockery\MockInterface {
		return \Mockery::mock( \wpdb::class )->makePartial();
	}

	/**
	 * The double as a wpdb, for typed parameters.
	 *
	 * @param \Mockery\MockInterface $mock Double.
	 */
	protected static function as_wpdb( \Mockery\MockInterface $mock ): \wpdb {
		self::assertInstanceOf( \wpdb::class, $mock );

		return $mock;
	}

	/**
	 * Small model of esc_url_raw(): allowed schemes only, no spaces or control characters.
	 *
	 * @param string             $url       URL.
	 * @param array<int, string> $protocols Allowed schemes.
	 */
	public static function fake_esc_url_raw( $url, $protocols = null ): string {
		$url = trim( (string) $url );
		if ( '' === $url || 1 === preg_match( '/[\x00-\x20<>"]/', $url ) ) {
			return '';
		}
		$scheme  = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
		$allowed = is_array( $protocols ) ? $protocols : array( 'http', 'https' );
		return in_array( $scheme, $allowed, true ) ? $url : '';
	}
}
