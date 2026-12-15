<?php
/**
 * T-B2B-36 (unit part: content type, size, pixel limits, wrappers, links, re-encode),
 * AC-B2B-12, AC-B2B-22. The integration test runs the real WordPress type checks.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

use Brain\Monkey\Functions;
use Dextora\B2B\Invoice\ImageCopy;
use Dextora\B2B\Tests\Unit\TestCase;

/**
 * @covers \Dextora\B2B\Invoice\ImageCopy
 */
final class ImageCopyTest extends TestCase {

	/**
	 * Folder.
	 *
	 * @var string
	 */
	private string $dir;

	protected function setUp(): void {
		parent::setUp();
		$this->dir = $this->temp_dir();

		// Same contract as WordPress: type by extension, then real type by content.
		Functions\when( 'wp_check_filetype_and_ext' )->alias(
			static function ( $file, $name ) {
				$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
				$type = array(
					'png'  => 'image/png',
					'jpg'  => 'image/jpeg',
					'jpeg' => 'image/jpeg',
				)[ $ext ] ?? false;
				$real = is_file( $file ) && filesize( $file ) > 0 ? getimagesize( $file ) : false;
				if ( false !== $type && ( ! is_array( $real ) || $real['mime'] !== $type ) ) {
					$type = false;
				}
				return array(
					'ext'             => $type ? $ext : false,
					'type'            => $type,
					'proper_filename' => false,
				);
			}
		);
		Functions\when( 'wp_get_image_mime' )->alias(
			static function ( $file ) {
				$info = is_file( $file ) && filesize( $file ) > 0 ? getimagesize( $file ) : false;
				return is_array( $info ) ? $info['mime'] : false;
			}
		);
	}

	private function png( string $name, int $w = 10, int $h = 10 ): string {
		$image = imagecreatetruecolor( max( 1, $w ), max( 1, $h ) );
		imagepng( $image, $this->dir . '/' . $name );
		return $this->dir . '/' . $name;
	}

	public function test_valid_png_and_jpeg(): void {
		self::assertNull( ImageCopy::check_file( $this->png( 'logo.png' ) ) );
		$jpeg = $this->dir . '/a.jpg';
		imagejpeg( imagecreatetruecolor( 5, 5 ), $jpeg );
		self::assertNull( ImageCopy::check_file( $jpeg ) );
	}

	public function test_svg_named_png_is_refused(): void {
		file_put_contents( $this->dir . '/x.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' );

		self::assertSame( 'type', ImageCopy::check_file( $this->dir . '/x.png' ) );
	}

	public function test_php_polyglot_is_refused(): void {
		file_put_contents( $this->dir . '/x.php.png', "GIF89a\x01\x00\x01\x00<?php echo 1; ?>" );

		self::assertSame( 'type', ImageCopy::check_file( $this->dir . '/x.php.png' ) );
	}

	public function test_dimension_bomb_is_refused_from_the_header(): void {
		$path  = $this->png( 'bomb.png', 1, 1 );
		$bytes = (string) file_get_contents( $path );
		// IHDR width and height at bytes 16–23; the CRC is not checked by getimagesize().
		$bytes = substr( $bytes, 0, 16 ) . pack( 'NN', 30000, 30000 ) . substr( $bytes, 24 );
		file_put_contents( $path, $bytes );

		self::assertSame( 'dimensions', ImageCopy::check_file( $path ) );
	}

	public function test_size_limit(): void {
		$path = $this->png( 'big.png', 10, 10 );
		file_put_contents( $path, str_repeat( "\0", ImageCopy::MAX_BYTES ), FILE_APPEND );

		self::assertSame( 'size', ImageCopy::check_file( $path ) );
	}

	public function test_wrappers_and_links_are_refused(): void {
		$real = $this->png( 'real.png' );
		symlink( $real, $this->dir . '/link.png' );

		self::assertSame( 'path', ImageCopy::check_file( $this->dir . '/link.png' ) );
		self::assertSame( 'path', ImageCopy::check_file( 'phar://' . $real . '/x' ) );
		self::assertSame( 'path', ImageCopy::check_file( 'file://' . $real ) );
		self::assertSame( 'path', ImageCopy::check_file( $this->dir . '/missing.png' ) );
		self::assertTrue( ImageCopy::has_wrapper( 'data:image/png;base64,AAAA' ) );
	}

	public function test_attachment_outside_uploads_or_with_wrapper_is_refused(): void {
		$uploads = $this->temp_dir();
		Functions\when( 'wp_attachment_is_image' )->justReturn( true );
		Functions\when( 'wp_get_upload_dir' )->justReturn( array( 'basedir' => $uploads ) );

		Functions\when( 'get_attached_file' )->justReturn( $this->png( 'outside.png' ) );
		self::assertNull( ImageCopy::local_path( 3 ) );
		self::assertSame( 'path', ImageCopy::check_attachment( 3 ) );

		Functions\when( 'get_attached_file' )->justReturn( 'phar://' . $uploads . '/x.phar/a.png' );
		self::assertNull( ImageCopy::local_path( 3 ) );

		$inside = $uploads . '/in.png';
		imagepng( imagecreatetruecolor( 3, 3 ), $inside );
		Functions\when( 'get_attached_file' )->justReturn( $inside );
		self::assertSame( $inside, ImageCopy::local_path( 3 ) );
		self::assertNull( ImageCopy::check_attachment( 3 ) );

		$target = $this->temp_dir();
		self::assertSame( $target . '/logo.png', ImageCopy::copy( 3, $target, 'logo.png' ) );
		self::assertNull( ImageCopy::copy( 3, $target, '../x.png' ), 'Fixed target names only.' );
	}

	public function test_reencode_drops_metadata(): void {
		$source = $this->png( 'meta.png' );
		$bytes  = (string) file_get_contents( $source );
		$chunk  = 'tEXtComment' . "\0" . 'secret-metadata';
		$bytes  = substr( $bytes, 0, 33 ) . pack( 'N', strlen( $chunk ) - 4 ) . $chunk . pack( 'N', crc32( $chunk ) ) . substr( $bytes, 33 );
		file_put_contents( $source, $bytes );
		self::assertStringContainsString( 'secret-metadata', (string) file_get_contents( $source ) );

		$target = (string) ImageCopy::reencode( $source, $this->dir . '/clean.png' );

		self::assertStringNotContainsString( 'secret-metadata', (string) file_get_contents( $target ) );
	}
}
