<?php
/**
 * Base test case of the B2B module unit tests (Brain Monkey, no WordPress).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

require_once dirname( __DIR__, 4 ) . '/tests/shims/woocommerce.php';

abstract class TestCase extends PhpUnitTestCase {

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
	 * Temporary folders to remove after the test.
	 *
	 * @var array<int, string>
	 */
	protected array $temp = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->options    = array();
		$this->transients = array();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();

		Functions\when( 'wp_json_encode' )->alias(
			static function ( $data, $flags = 0, $depth = 512 ) {
				return json_encode( $data, $flags, $depth );
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $fallback = false ) {
				return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
			}
		);
		Functions\when( 'add_option' )->alias(
			function ( $name, $value = '' ) {
				if ( array_key_exists( $name, $this->options ) ) {
					return false;
				}
				$this->options[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value ) {
				$this->options[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			function ( $name ) {
				unset( $this->options[ $name ] );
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
		Functions\when( 'wp_mkdir_p' )->alias(
			static function ( $dir ) {
				return is_dir( $dir ) || mkdir( $dir, 0777, true );
			}
		);
		Functions\when( 'wp_is_writable' )->alias( 'is_writable' );
		Functions\when( 'wp_delete_file' )->alias(
			static function ( $file ) {
				if ( is_file( $file ) || is_link( $file ) ) {
					unlink( $file );
				}
			}
		);
		Functions\when( 'wp_delete_file_from_directory' )->alias(
			static function ( $file, $directory ) {
				if ( 0 !== strpos( (string) realpath( $file ), (string) realpath( $directory ) ) ) {
					return false;
				}
				return unlink( $file );
			}
		);
		Functions\when( 'get_temp_dir' )->alias(
			static function () {
				return rtrim( sys_get_temp_dir(), '/' ) . '/';
			}
		);
		Functions\when( 'wp_basename' )->alias( 'basename' );
		Functions\when( 'sanitize_file_name' )->alias(
			static function ( $name ) {
				return (string) preg_replace( '/[^A-Za-z0-9._-]/', '', (string) $name );
			}
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'do_action' )->justReturn( null );
	}

	protected function tearDown(): void {
		foreach ( $this->temp as $dir ) {
			self::remove( $dir );
		}
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * New temporary folder.
	 */
	protected function temp_dir(): string {
		$dir = rtrim( sys_get_temp_dir(), '/' ) . '/dextora-b2b-test-' . bin2hex( random_bytes( 6 ) );
		mkdir( $dir );
		$real         = (string) realpath( $dir );
		$this->temp[] = $real;

		return $real;
	}

	/**
	 * Removes a folder tree.
	 *
	 * @param string $dir Folder.
	 */
	protected static function remove( string $dir ): void {
		if ( is_link( $dir ) || is_file( $dir ) ) {
			unlink( $dir );
			return;
		}
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( (array) scandir( $dir ) as $entry ) {
			if ( '.' !== $entry && '..' !== $entry ) {
				self::remove( $dir . '/' . $entry );
			}
		}
		rmdir( $dir );
	}
}
