<?php
/**
 * Fixed names of the module: ids, meta keys, options, hooks (spec §9).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Constants only.
 */
final class Keys {

	public const MODULE_ID   = 'ua-b2b';
	public const TEXT_DOMAIN = 'dextora-ua-b2b';
	public const GATEWAY_ID  = 'dextora_ua_b2b_invoice';

	// Canonical order meta keys (spec §9). Customer meta uses the same keys for the pre-fill.
	public const META_IS_BUSINESS    = '_dextora_b2b_is_business';
	public const META_TAX_CODE       = '_dextora_b2b_tax_code';
	public const META_VAT_NUMBER     = '_dextora_b2b_vat_number';
	public const META_INVOICE_NUMBER = '_dextora_b2b_invoice_number';
	public const META_INVOICE_DATE   = '_dextora_b2b_invoice_date';
	public const META_INVOICE_FILE   = '_dextora_b2b_invoice_file';
	// Snapshot hashes at generation: payee details and order content ("outdated" flag, SR-B2B-20).
	public const META_PAYEE_HASH = '_dextora_b2b_payee_hash';
	public const META_ORDER_HASH = '_dextora_b2b_order_hash';
	// Error code of the last QR build ("" = QR printed).
	public const META_QR_ERROR = '_dextora_b2b_qr_error';

	// Customer meta keys of the pre-fill (logged-in customers only, SR-B2B-06).
	public const CUSTOMER_META = array( self::META_IS_BUSINESS, self::META_TAX_CODE, self::META_VAT_NUMBER );

	// Block checkout additional fields (spec §4.2). WooCommerce stores its copy under "_wc_other/<id>".
	public const FIELD_IS_BUSINESS = 'dextora-ua-b2b/is-business';
	public const FIELD_TAX_CODE    = 'dextora-ua-b2b/tax-code';
	public const FIELD_VAT_NUMBER  = 'dextora-ua-b2b/vat-number';
	public const WC_FIELD_PREFIX   = '_wc_other/';

	// Classic checkout field keys (unique, so checkout field editors do not mix them with theirs).
	public const CLASSIC_IS_BUSINESS = 'dextora_ua_b2b_is_business';
	public const CLASSIC_TAX_CODE    = 'dextora_ua_b2b_tax_code';
	public const CLASSIC_VAT_NUMBER  = 'dextora_ua_b2b_vat_number';

	// Options.
	public const OPTION_SETTINGS  = 'dextora_ua_b2b_settings';
	public const OPTION_ENCRYPTED = 'dextora_ua_b2b_secrets';
	public const OPTION_SEQUENCE  = 'dextora_ua_b2b_invoice_seq';
	public const OPTION_STORAGE   = 'dextora_ua_b2b_storage';
	public const LOCK_PREFIX      = 'dextora_ua_b2b_lock_';

	// Secret key of the signed download links (spec §4.3).
	public const SECRET_LINK_KEY = 'link_key';

	// Download endpoint query arguments (spec §4.3).
	public const QUERY_ORDER = 'dextora-ua-b2b-invoice';
	public const QUERY_EXP   = 'exp';
	public const QUERY_SIG   = 'sig';

	// Action Scheduler hook and group of the background build (SR-B2B-27).
	public const HOOK_BUILD = 'dextora_ua_b2b_build_invoice';
	public const AS_GROUP   = 'dextora-ua-b2b';

	// Admin-post actions (SR-B2B-19).
	public const ACTION_DOWNLOAD   = 'dextora_ua_b2b_download';
	public const ACTION_REGENERATE = 'dextora_ua_b2b_regenerate';
	public const ACTION_SEND       = 'dextora_ua_b2b_send';

	// E-mail ids that may carry the invoice (SR-B2B-23).
	public const EMAIL_ON_HOLD = 'customer_on_hold_order';
	public const EMAIL_INVOICE = 'customer_invoice';
}
