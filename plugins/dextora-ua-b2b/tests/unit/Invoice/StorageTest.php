<?php
/**
 * T-B2B-15 (random names, guard files), T-B2B-25 (path checks); SR-B2B-10, SR-B2B-12.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

use Brain\Monkey\Functions;
use Dextora\B2B\Invoice\Storage;
use Dextora\B2B\Support\Keys;
use Dextora\B2B\Tests\Unit\TestCase;

/**
 * @covers \Dextora\B2B\Invoice\Storage
 * @covers \Dextora\B2B\Support\Files
 */
final class StorageTest extends TestCase {

	public function test_random_names_and_resolve(): void {
		$dir     = $this->temp_dir();
		$storage = new Storage( $dir );

		$a = (string) $storage->write( '%PDF-a' );
		$b = (string) $storage->write( '%PDF-b' );

		self::assertMatchesRegularExpression( Storage::FILE_PATTERN, $a );
		self::assertNotSame( $a, $b );
		self::assertSame( $dir . '/' . $a, $storage->resolve( $a ) );
		self::assertFileExists( $dir . '/index.php' );
	}

	/**
	 * Bad stored values.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public function attacks(): array {
		return array(
			'traversal'       => array( '../../../wp-config.php' ),
			'absolute'        => array( '/etc/passwd' ),
			'phar'            => array( 'phar://x.pdf' ),
			'file wrapper'    => array( 'file:///etc/passwd' ),
			'nul byte'        => array( str_repeat( 'a', 32 ) . ".pdf\0.php" ),
			'wrong extension' => array( str_repeat( 'a', 32 ) . '.php' ),
			'upper case'      => array( str_repeat( 'A', 32 ) . '.pdf' ),
			'missing file'    => array( str_repeat( 'b', 32 ) . '.pdf' ),
			'not a string'    => array( array( 'x' ) ),
			'empty'           => array( '' ),
		);
	}

	/**
	 * @dataProvider attacks
	 *
	 * @param mixed $name Stored meta value.
	 */
	public function test_refuses( $name ): void {
		$storage = new Storage( $this->temp_dir() );

		self::assertNull( $storage->resolve( $name ) );
		self::assertFalse( $storage->delete( $name ) );
	}

	public function test_symlink_inside_the_folder_is_refused(): void {
		$dir    = $this->temp_dir();
		$secret = $this->temp_dir() . '/secret.pdf';
		file_put_contents( $secret, '%PDF-secret' );
		$name = str_repeat( 'c', 32 ) . '.pdf';
		symlink( $secret, $dir . '/' . $name );

		self::assertNull( ( new Storage( $dir ) )->resolve( $name ) );
	}

	public function test_uploads_folder_has_random_name_and_guards(): void {
		$uploads = $this->temp_dir();
		Functions\when( 'wp_get_upload_dir' )->justReturn(
			array(
				'basedir' => $uploads,
				'baseurl' => 'https://shop.example/wp-content/uploads',
			)
		);

		$storage = new Storage();
		$dir     = (string) $storage->dir();
		$name    = $this->options[ Keys::OPTION_STORAGE ];

		self::assertMatchesRegularExpression( Storage::DIR_PATTERN, $name );
		self::assertSame( $uploads . '/dextora-ua-b2b/' . $name, $dir );
		foreach ( array( 'index.php', '.htaccess', 'web.config' ) as $guard ) {
			self::assertFileExists( $dir . '/' . $guard );
			self::assertFileExists( $uploads . '/dextora-ua-b2b/' . $guard );
		}
		self::assertSame( 'https://shop.example/wp-content/uploads/dextora-ua-b2b/' . $name . '/probe.txt', $storage->probe_url() );
		self::assertSame( $dir, ( new Storage() )->dir(), 'The folder name is stable.' );
	}
}
