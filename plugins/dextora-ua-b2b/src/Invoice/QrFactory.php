<?php
/**
 * NBU payment QR for an invoice through the core builder (spec §7.4, SR-B2B-16).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

use Dextora\Core\Lib\Qr\NbuQr;
use Dextora\Core\Lib\Qr\NbuQrException;
use Dextora\Core\Lib\Qr\NbuQrPayload;

defined( 'ABSPATH' ) || exit;

/**
 * Takes every QR field from the invoice data object, so the QR equals the invoice text (5-T2).
 */
final class QrFactory {

	public const ERROR_DISABLED = 'disabled';
	public const ERROR_CURRENCY = 'currency';

	/**
	 * Core builder.
	 *
	 * @var NbuQr
	 */
	private NbuQr $qr;

	/**
	 * Constructor.
	 *
	 * @param NbuQr $qr Core builder.
	 */
	public function __construct( NbuQr $qr ) {
		$this->qr = $qr;
	}

	/**
	 * Builds the payload.
	 *
	 * @param InvoiceData          $data     Invoice data.
	 * @param array<string, mixed> $settings Module settings.
	 * @return array{0: NbuQrPayload|null, 1: string} Payload or null, and the error code ("" when built).
	 */
	public function build( InvoiceData $data, array $settings ): array {
		if ( true !== ( $settings['qr_enabled'] ?? true ) ) {
			return array( null, self::ERROR_DISABLED );
		}

		// The NBU QR code supports only UAH [S20]: another currency gets no QR (spec §2.1, §12).
		if ( 'UAH' !== $data->currency ) {
			return array( null, self::ERROR_CURRENCY );
		}

		$format = '003' === ( $settings['qr_format'] ?? '002' ) ? NbuQr::FORMAT_003 : NbuQr::FORMAT_002;
		$input  = array(
			'format'         => $format,
			'recipient'      => $data->supplier['name'],
			'iban'           => $data->supplier['iban'],
			'recipient_code' => $data->supplier['code'],
			'amount'         => $data->total,
			'currency'       => 'UAH',
			'purpose'        => $data->purpose,
		);

		if ( NbuQr::FORMAT_003 === $format ) {
			$zone                      = new \DateTimeZone( NbuQr::TIME_ZONE );
			$input['function']         = 'UCT';
			$input['category_purpose'] = is_string( $settings['qr_category_purpose'] ?? null ) ? $settings['qr_category_purpose'] : '';
			$input['reference']        = $data->number;
			$input['editable_fields']  = array();
			try {
				$input['created_at']  = new \DateTimeImmutable( $data->date . ' 00:00:00', $zone );
				$input['valid_until'] = new \DateTimeImmutable( $data->valid_until . ' 23:59:59', $zone );
			} catch ( \Exception $e ) {
				return array( null, 'date' );
			}
		}

		try {
			return array( $this->qr->build( $input ), '' );
		} catch ( NbuQrException $e ) {
			$field = $e->get_field();

			return array( null, ( '' === $field ? 'payload' : $field ) . ':' . $e->get_reason() );
		}
	}

	/**
	 * Image of the QR code: PNG when GD is there, else SVG.
	 *
	 * @param NbuQrPayload $payload Payload.
	 * @return array{0: string, 1: string}|null Bytes and the extension ("png" or "svg"), or null.
	 */
	public function image( NbuQrPayload $payload ): ?array {
		try {
			if ( function_exists( 'imagecreatetruecolor' ) ) {
				return array( $this->qr->png( $payload, array( 'scale' => 8 ) ), 'png' );
			}

			return array( $this->qr->svg( $payload, array( 'scale' => 4 ) ), 'svg' );
		} catch ( NbuQrException $e ) {
			return null;
		}
	}
}
