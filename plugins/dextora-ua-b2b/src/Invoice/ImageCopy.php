<?php
/**
 * Validated, re-encoded copies of the logo and signature images (spec §7.6, SR-B2B-18).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

defined( 'ABSPATH' ) || exit;

/**
 * Reads only the local file of a media library attachment, never a URL.
 *
 * Checks: no stream wrapper, real path inside the uploads folder, regular file, size ≤ 1 MB,
 * PNG or JPEG by content (wp_check_filetype_and_ext(), wp_get_image_mime()), ≤ 2000 × 2000 px
 * read from the header before the decode. The PDF gets a PNG re-encoded with GD (no metadata).
 */
final class ImageCopy {

	public const MAX_BYTES  = 1048576;
	public const MAX_PIXELS = 2000;
	public const MIMES      = array( 'image/png', 'image/jpeg' );

	/**
	 * Checks an attachment. Returns null when it is fine, else a reason code.
	 *
	 * @param int $attachment_id Attachment id.
	 */
	public static function check_attachment( int $attachment_id ): ?string {
		$path = self::local_path( $attachment_id );
		if ( null === $path ) {
			return 'path';
		}

		return self::check_file( $path );
	}

	/**
	 * Checks a local file by content. Returns null when it is fine, else a reason code.
	 *
	 * @param string $path Absolute path.
	 */
	public static function check_file( string $path ): ?string {
		if ( self::has_wrapper( $path ) || ! is_file( $path ) || is_link( $path ) ) {
			return 'path';
		}

		$size = filesize( $path );
		if ( false === $size || $size <= 0 || $size > self::MAX_BYTES ) {
			return 'size';
		}

		$checked = wp_check_filetype_and_ext( $path, wp_basename( $path ) );
		$type    = is_array( $checked ) && isset( $checked['type'] ) && is_string( $checked['type'] ) ? $checked['type'] : '';
		$mime    = wp_get_image_mime( $path );

		if ( ! in_array( $type, self::MIMES, true ) || ! is_string( $mime ) || $mime !== $type ) {
			return 'type';
		}

		$info = getimagesize( $path );
		if ( ! is_array( $info ) || $info[0] < 1 || $info[1] < 1 || $info[0] > self::MAX_PIXELS || $info[1] > self::MAX_PIXELS ) {
			return 'dimensions';
		}

		return null;
	}

	/**
	 * Writes a re-encoded PNG copy into the folder. Returns the path, or null when the image
	 * fails a check or GD is missing.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $dir           Target folder (the render folder).
	 * @param string $name          File name, [a-z]+.png.
	 */
	public static function copy( int $attachment_id, string $dir, string $name ): ?string {
		if ( 1 !== preg_match( '/^[a-z]{1,16}\.png$/D', $name ) ) {
			return null;
		}

		$path = self::local_path( $attachment_id );
		if ( null === $path || null !== self::check_file( $path ) ) {
			return null;
		}

		return self::reencode( $path, rtrim( $dir, '/' ) . '/' . $name );
	}

	/**
	 * Decodes a checked PNG or JPEG and writes a new PNG without metadata.
	 *
	 * @param string $source Checked source file.
	 * @param string $target Target file.
	 */
	public static function reencode( string $source, string $target ): ?string {
		if ( ! function_exists( 'imagecreatefrompng' ) || ! function_exists( 'imagecreatefromjpeg' ) || ! function_exists( 'imagepng' ) ) {
			return null;
		}

		$mime  = wp_get_image_mime( $source );
		$image = false;
		if ( 'image/png' === $mime ) {
			$image = imagecreatefrompng( $source );
		} elseif ( 'image/jpeg' === $mime ) {
			$image = imagecreatefromjpeg( $source );
		}

		if ( false === $image ) {
			return null;
		}

		imagesavealpha( $image, true );
		// No imagedestroy(): the image is freed with the variable (the function is deprecated since PHP 8.5).
		$ok = imagepng( $image, $target );

		return $ok ? $target : null;
	}

	/**
	 * Local file of an attachment: real path inside the uploads folder, no stream wrapper.
	 *
	 * @param int $attachment_id Attachment id.
	 */
	public static function local_path( int $attachment_id ): ?string {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return null;
		}

		$file = get_attached_file( $attachment_id, true );
		if ( ! is_string( $file ) || '' === $file || self::has_wrapper( $file ) ) {
			return null;
		}

		$real    = realpath( $file );
		$uploads = wp_get_upload_dir();
		$base    = is_array( $uploads ) && isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;

		if ( false === $real || false === $base || 0 !== strpos( $real, rtrim( $base, '/' ) . '/' ) ) {
			return null;
		}

		return $real;
	}

	/**
	 * True when the path uses a stream wrapper (phar://, file://, http:// …) or has a NUL byte.
	 *
	 * @param string $path Path.
	 */
	public static function has_wrapper( string $path ): bool {
		return false !== strpos( $path, '://' ) || false !== strpos( $path, "\0" ) || 0 === stripos( $path, 'phar:' ) || 0 === stripos( $path, 'data:' );
	}
}
