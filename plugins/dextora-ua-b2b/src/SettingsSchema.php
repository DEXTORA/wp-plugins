<?php
/**
 * Settings schema of the module (spec §3, MODULE-API.md §6).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B;

use Dextora\B2B\Invoice\ImageCopy;
use Dextora\B2B\Invoice\Purpose;
use Dextora\B2B\Invoice\Sequence;
use Dextora\B2B\Support\Keys;
use Dextora\Core\Lib\Validate\Validators;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the schema and the module checks of the fields (SR-B2B-20, SR-B2B-31).
 *
 * The section "supplier" holds the payee details: capability manage_options and audit on.
 */
final class SettingsSchema {

	/**
	 * Max length of the supplier name: NBU QR field "recipient" [S20].
	 */
	public const MAX_SUPPLIER_NAME = 140;

	/**
	 * Max length of the payment purpose after expansion (spec §3).
	 */
	public const MAX_PURPOSE = 140;

	/**
	 * Default payment purpose template (spec §3). Fixed Ukrainian text (I18N.md §2).
	 */
	public const DEFAULT_PURPOSE = 'Оплата за рахунком № {number} від {date}, {vat}';

	/**
	 * Default values of the settings that the module reads (same as the schema defaults).
	 */
	public const DEFAULTS = array(
		'fields_enabled'       => true,
		'vat_field'            => false,
		'phone_check'          => 'validate_mask',
		'supplier_name'        => '',
		'supplier_code'        => '',
		'supplier_iban'        => '',
		'supplier_bank'        => '',
		'supplier_address'     => '',
		'supplier_vat_status'  => 'non_payer',
		'supplier_vat_number'  => '',
		'supplier_phone'       => '',
		'supplier_email'       => '',
		'logo'                 => null,
		'signature_image'      => null,
		'signatory'            => '',
		'invoice_prefix'       => '',
		'invoice_next_number'  => 1,
		'invoice_valid_days'   => 3,
		'payment_purpose'      => self::DEFAULT_PURPOSE,
		'qr_enabled'           => true,
		'qr_format'            => '002',
		'qr_category_purpose'  => '',
		'email_attach_on_hold' => true,
		'email_attach_invoice' => true,
		'credit_footer'        => false,
		'delete_documents'     => false,
	);

	/**
	 * Validators of the core library.
	 *
	 * @var Validators
	 */
	private Validators $validators;

	/**
	 * Highest issued invoice number (for the check of invoice_next_number).
	 *
	 * @var callable(): int
	 */
	private $highest_issued;

	/**
	 * Constructor.
	 *
	 * @param Validators      $validators     Core validators.
	 * @param callable(): int $highest_issued Highest issued invoice number.
	 */
	public function __construct( Validators $validators, callable $highest_issued ) {
		$this->validators     = $validators;
		$this->highest_issued = $highest_issued;
	}

	/**
	 * Schema callable of the manifest.
	 *
	 * @return array<string, mixed>
	 */
	public static function build(): array {
		$schema = new self(
			\Dextora\Core\Plugin::instance()->validate(),
			static function (): int {
				return Sequence::from_globals()->last_issued();
			}
		);

		return $schema->schema();
	}

	/**
	 * The schema.
	 *
	 * @return array<string, mixed>
	 */
	public function schema(): array {
		$d = self::DEFAULTS;

		return array(
			'sections' => array(
				array(
					'id'     => 'checkout',
					'title'  => __( 'Checkout fields', 'dextora-ua-b2b' ),
					'fields' => array(
						array(
							'id'      => 'fields_enabled',
							'type'    => 'toggle',
							'label'   => __( 'Business fields at checkout', 'dextora-ua-b2b' ),
							'help'    => __( 'Adds the switch "I buy as a business", the tax code and the company name check.', 'dextora-ua-b2b' ),
							'default' => $d['fields_enabled'],
						),
						array(
							'id'      => 'vat_field',
							'type'    => 'toggle',
							'label'   => __( 'VAT payer number field', 'dextora-ua-b2b' ),
							'help'    => __( 'Optional field for the 12-digit VAT payer number. The check is the format only.', 'dextora-ua-b2b' ),
							'default' => $d['vat_field'],
						),
						array(
							'id'      => 'phone_check',
							'type'    => 'select',
							'label'   => __( 'Ukrainian phone check', 'dextora-ua-b2b' ),
							'help'    => __( 'Only for the billing country Ukraine. The input mask works in the classic checkout only.', 'dextora-ua-b2b' ),
							'options' => array(
								'off'           => __( 'Off', 'dextora-ua-b2b' ),
								'validate'      => __( 'Check the number', 'dextora-ua-b2b' ),
								'validate_mask' => __( 'Check the number and show an input mask', 'dextora-ua-b2b' ),
							),
							'default' => $d['phone_check'],
						),
					),
				),
				array(
					'id'         => 'supplier',
					'title'      => __( 'Supplier bank details', 'dextora-ua-b2b' ),
					'capability' => 'manage_options',
					'audit'      => true,
					'fields'     => array(
						array(
							'id'         => 'supplier_name',
							'type'       => 'text',
							'label'      => __( 'Supplier legal name', 'dextora-ua-b2b' ),
							'help'       => __( 'Printed on the invoice and put into the payment QR code. Maximum 140 characters.', 'dextora-ua-b2b' ),
							'max_length' => self::MAX_SUPPLIER_NAME,
							'validate'   => array( $this, 'validate_supplier_name' ),
						),
						array(
							'id'       => 'supplier_code',
							'type'     => 'text',
							'label'    => __( 'Supplier EDRPOU or RNOKPP', 'dextora-ua-b2b' ),
							'help'     => __( '8 digits (EDRPOU) or 10 digits (RNOKPP). The check digit is checked.', 'dextora-ua-b2b' ),
							'pattern'  => '^[0-9]{8}([0-9]{2})?$',
							'validate' => array( $this, 'validate_tax_code' ),
						),
						array(
							'id'       => 'supplier_iban',
							'type'     => 'iban',
							'label'    => __( 'Supplier IBAN', 'dextora-ua-b2b' ),
							'help'     => __( 'Ukrainian IBAN: UA and 27 characters.', 'dextora-ua-b2b' ),
							'country'  => 'UA',
							'validate' => array( $this, 'validate_iban' ),
						),
						array(
							'id'         => 'supplier_bank',
							'type'       => 'text',
							'label'      => __( 'Bank name', 'dextora-ua-b2b' ),
							'max_length' => 140,
						),
					),
				),
				array(
					'id'     => 'supplier_contacts',
					'title'  => __( 'Supplier address and contacts', 'dextora-ua-b2b' ),
					'fields' => array(
						array(
							'id'         => 'supplier_address',
							'type'       => 'textarea',
							'label'      => __( 'Legal address', 'dextora-ua-b2b' ),
							'max_length' => 300,
						),
						array(
							'id'      => 'supplier_vat_status',
							'type'    => 'select',
							'label'   => __( 'VAT status', 'dextora-ua-b2b' ),
							'options' => array(
								'non_payer' => __( 'Not a VAT payer', 'dextora-ua-b2b' ),
								'payer'     => __( 'VAT payer', 'dextora-ua-b2b' ),
							),
							'default' => $d['supplier_vat_status'],
						),
						array(
							'id'       => 'supplier_vat_number',
							'type'     => 'text',
							'label'    => __( 'VAT payer number', 'dextora-ua-b2b' ),
							'pattern'  => '^[0-9]{12}$',
							'show_if'  => array(
								'field' => 'supplier_vat_status',
								'value' => 'payer',
							),
							'required' => true,
						),
						array(
							'id'         => 'supplier_phone',
							'type'       => 'text',
							'label'      => __( 'Phone on the invoice', 'dextora-ua-b2b' ),
							'max_length' => 40,
						),
						array(
							'id'    => 'supplier_email',
							'type'  => 'email',
							'label' => __( 'E-mail on the invoice', 'dextora-ua-b2b' ),
						),
					),
				),
				array(
					'id'     => 'invoice',
					'title'  => __( 'Invoice', 'dextora-ua-b2b' ),
					'fields' => array(
						array(
							'id'       => 'logo',
							'type'     => 'media',
							'label'    => __( 'Logo', 'dextora-ua-b2b' ),
							'help'     => __( 'PNG or JPEG, up to 1 MB and 2000 × 2000 px. SVG is not accepted.', 'dextora-ua-b2b' ),
							'validate' => array( $this, 'validate_image' ),
						),
						array(
							'id'       => 'signature_image',
							'type'     => 'media',
							'label'    => __( 'Signature or stamp image', 'dextora-ua-b2b' ),
							'help'     => __( 'Optional. PNG or JPEG, up to 1 MB and 2000 × 2000 px. This image is public on your site. Anyone with the link can copy it.', 'dextora-ua-b2b' ),
							'validate' => array( $this, 'validate_image' ),
						),
						array(
							'id'         => 'signatory',
							'type'       => 'text',
							'label'      => __( 'Responsible person', 'dextora-ua-b2b' ),
							'help'       => __( 'Position and name, for example "Director Ivan Petrenko".', 'dextora-ua-b2b' ),
							'max_length' => 140,
						),
						array(
							'id'      => 'invoice_prefix',
							'type'    => 'text',
							'label'   => __( 'Invoice number prefix', 'dextora-ua-b2b' ),
							'help'    => __( 'Up to 10 characters: capital Latin letters, digits and "-".', 'dextora-ua-b2b' ),
							'pattern' => '^[A-Z0-9-]{0,10}$',
						),
						array(
							'id'       => 'invoice_next_number',
							'type'     => 'number',
							'label'    => __( 'Next invoice number', 'dextora-ua-b2b' ),
							'help'     => __( 'Change it only when you start a new numbering. It must be higher than the last issued number.', 'dextora-ua-b2b' ),
							'min'      => 1,
							'max'      => 999999999,
							'default'  => $d['invoice_next_number'],
							'validate' => array( $this, 'validate_next_number' ),
						),
						array(
							'id'      => 'invoice_valid_days',
							'type'    => 'number',
							'label'   => __( 'Invoice valid for (days)', 'dextora-ua-b2b' ),
							'min'     => 1,
							'max'     => 365,
							'default' => $d['invoice_valid_days'],
						),
						array(
							'id'         => 'payment_purpose',
							'type'       => 'text',
							'label'      => __( 'Payment purpose', 'dextora-ua-b2b' ),
							'help'       => __( 'Placeholders: {number}, {date}, {vat}. Maximum 140 characters after the placeholders are filled.', 'dextora-ua-b2b' ),
							'max_length' => 140,
							'default'    => $d['payment_purpose'],
							'required'   => true,
							'validate'   => array( $this, 'validate_purpose' ),
						),
						array(
							'id'      => 'credit_footer',
							'type'    => 'toggle',
							'label'   => __( 'Show "Made with DEXTORA" at the bottom of the invoice', 'dextora-ua-b2b' ),
							'default' => $d['credit_footer'],
						),
					),
				),
				array(
					'id'     => 'qr',
					'title'  => __( 'NBU payment QR code', 'dextora-ua-b2b' ),
					'fields' => array(
						array(
							'id'      => 'qr_enabled',
							'type'    => 'toggle',
							'label'   => __( 'Print the payment QR code on the invoice', 'dextora-ua-b2b' ),
							'default' => $d['qr_enabled'],
						),
						array(
							'id'      => 'qr_format',
							'type'    => 'select',
							'label'   => __( 'QR code format', 'dextora-ua-b2b' ),
							'help'    => __( 'Format 002 is supported by more banking apps. Format 003 adds the invoice number and the validity date.', 'dextora-ua-b2b' ),
							'options' => array(
								'002' => '002',
								'003' => '003',
							),
							'default' => $d['qr_format'],
						),
						array(
							'id'       => 'qr_category_purpose',
							'type'     => 'text',
							'label'    => __( 'Category and purpose code (format 003)', 'dextora-ua-b2b' ),
							'help'     => __( 'ISO 20022 codes as "CCCC/PPPP". Ask your accountant or bank.', 'dextora-ua-b2b' ),
							'pattern'  => '^[A-Z]{4}/[A-Z]{4}$',
							'show_if'  => array(
								'field' => 'qr_format',
								'value' => '003',
							),
							'required' => true,
						),
					),
				),
				array(
					'id'     => 'emails',
					'title'  => __( 'E-mails', 'dextora-ua-b2b' ),
					'fields' => array(
						array(
							'id'      => 'email_attach_on_hold',
							'type'    => 'toggle',
							'label'   => __( 'Attach the invoice to the "Order on-hold" e-mail', 'dextora-ua-b2b' ),
							'default' => $d['email_attach_on_hold'],
						),
						array(
							'id'      => 'email_attach_invoice',
							'type'    => 'toggle',
							'label'   => __( 'Attach the invoice to the "Order details" e-mail', 'dextora-ua-b2b' ),
							'default' => $d['email_attach_invoice'],
						),
					),
				),
				array(
					'id'     => 'data',
					'title'  => __( 'Data', 'dextora-ua-b2b' ),
					'fields' => array(
						array(
							'id'      => 'delete_documents',
							'type'    => 'toggle',
							'label'   => __( 'Delete generated invoice files on uninstall', 'dextora-ua-b2b' ),
							'help'    => __( 'Order data stays: it is part of your accounting records.', 'dextora-ua-b2b' ),
							'default' => $d['delete_documents'],
						),
					),
				),
			),
		);
	}

	/**
	 * Supplier name: no line breaks or control characters (QR field, AC-B2B-07).
	 *
	 * @param mixed $value Sanitised value.
	 * @return true|\WP_Error
	 */
	public function validate_supplier_name( $value ) {
		if ( ! is_string( $value ) ) {
			return $this->error( 'type' );
		}

		if ( 1 === preg_match( '/[\x00-\x1F\x7F]/', $value ) || $this->length( $value ) > self::MAX_SUPPLIER_NAME ) {
			return $this->error( 'supplier_name' );
		}

		return true;
	}

	/**
	 * Supplier code: EDRPOU (8) or RNOKPP (10) with a valid check digit.
	 *
	 * @param mixed $value Sanitised value.
	 * @return true|\WP_Error
	 */
	public function validate_tax_code( $value ) {
		if ( '' === $value ) {
			return true;
		}

		if ( ! is_string( $value ) ) {
			return $this->error( 'type' );
		}

		$valid = 8 === strlen( $value ) ? $this->validators->edrpou( $value ) : $this->validators->rnokpp( $value );

		return ( null !== $valid && $valid === $value ) ? true : $this->error( 'tax_code' );
	}

	/**
	 * Supplier IBAN: Ukrainian, 29 characters, MOD 97-10.
	 *
	 * @param mixed $value Sanitised value.
	 * @return true|\WP_Error
	 */
	public function validate_iban( $value ) {
		if ( '' === $value ) {
			return true;
		}

		return ( is_string( $value ) && null !== $this->validators->iban_ua( $value ) ) ? true : $this->error( 'iban' );
	}

	/**
	 * Logo and signature: PNG or JPEG by content, size and pixel limits (SR-B2B-18).
	 *
	 * @param mixed $value Attachment id or null.
	 * @return true|\WP_Error
	 */
	public function validate_image( $value ) {
		if ( null === $value ) {
			return true;
		}

		return ( is_int( $value ) && null === ImageCopy::check_attachment( $value ) ) ? true : $this->error( 'image' );
	}

	/**
	 * Next invoice number: higher than the highest issued number (SR-B2B-15, T-B2B-35).
	 *
	 * @param mixed $value Sanitised value.
	 * @return true|\WP_Error
	 */
	public function validate_next_number( $value ) {
		if ( ! is_int( $value ) ) {
			return $this->error( 'type' );
		}

		return $value > ( $this->highest_issued )() ? true : $this->error( 'next_number' );
	}

	/**
	 * Payment purpose: known placeholders only; at most 140 characters with the longest values.
	 *
	 * @param mixed                $value  Sanitised value.
	 * @param array<string, mixed> $values All new values.
	 * @return true|\WP_Error
	 */
	public function validate_purpose( $value, array $values = array() ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $this->error( 'purpose' );
		}

		$prefix = isset( $values['invoice_prefix'] ) && is_string( $values['invoice_prefix'] ) ? $values['invoice_prefix'] : '';
		$vat    = isset( $values['supplier_vat_status'] ) && 'payer' === $values['supplier_vat_status'];

		if ( ! Purpose::is_valid_template( $value ) ) {
			return $this->error( 'purpose_placeholder' );
		}

		$longest = Purpose::expand( $value, $prefix . '999999999', '31.12.2099', Purpose::vat_text( $vat, $vat ? Purpose::MAX_AMOUNT_MINOR : 0 ) );

		return $this->length( $longest ) <= self::MAX_PURPOSE ? true : $this->error( 'purpose_length' );
	}

	/**
	 * Field error with a reason code; the core shows its generic text under the field.
	 *
	 * @param string $reason Reason code.
	 */
	private function error( string $reason ): \WP_Error {
		return new \WP_Error( 'dextora_invalid_field', __( 'This value is not valid.', 'dextora-ua-b2b' ), array( 'reason' => $reason ) );
	}

	/**
	 * Length in characters.
	 *
	 * @param string $value Value.
	 */
	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}

	/**
	 * Settings of the module merged with the defaults; falls back to the defaults when the core is not ready.
	 *
	 * @return array<string, mixed>
	 */
	public static function values(): array {
		try {
			$values = \Dextora\Core\Plugin::instance()->settings( Keys::MODULE_ID )->all();
		} catch ( \Throwable $e ) {
			$values = array();
		}

		return array_merge( self::DEFAULTS, $values );
	}
}
