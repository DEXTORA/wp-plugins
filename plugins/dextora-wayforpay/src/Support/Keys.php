<?php
/**
 * Fixed names of the module: ids, meta keys, options, hooks, provider URLs (spec §7, §9).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Constants only.
 */
final class Keys {

	public const MODULE_ID   = 'wayforpay';
	public const TEXT_DOMAIN = 'dextora-wayforpay';
	public const GATEWAY_ID  = 'dextora_wayforpay';

	// WooCommerce API request name: callback URL "?wc-api=dextora_wayforpay" (spec §8).
	public const WC_API = 'dextora_wayforpay';

	// Fixed WayForPay endpoints (SR-WFP-33) [S40][S42][S43].
	public const URL_PAY         = 'https://secure.wayforpay.com/pay';
	public const URL_PAY_OFFLINE = 'https://secure.wayforpay.com/pay?behavior=offline';
	public const URL_API         = 'https://api.wayforpay.com/api';

	// Hosts that the Purchase answer "url" may point to (SR-WFP-06, W-2 default: fail closed).
	public const REDIRECT_HOSTS = array( 'secure.wayforpay.com' );

	// Order meta (spec §9).
	public const META_REFERENCE      = '_dextora_wfp_reference';
	public const META_REFERENCES     = '_dextora_wfp_references';
	public const META_ATTEMPT        = '_dextora_wfp_attempt';
	public const META_MODE           = '_dextora_wfp_mode';
	public const META_STATUS         = '_dextora_wfp_status';
	public const META_REASON_CODE    = '_dextora_wfp_reason_code';
	public const META_CARD_MASK      = '_dextora_wfp_card_mask';
	public const META_PAYMENT_SYSTEM = '_dextora_wfp_payment_system';
	public const META_FEE            = '_dextora_wfp_fee';
	public const META_HISTORY        = '_dextora_wfp_history';
	public const META_REFUND_UNKNOWN = '_dextora_wfp_refund_unknown';
	public const META_CHECKS         = '_dextora_wfp_checks';

	// Options and transient prefixes.
	public const OPTION_SETTINGS  = 'dextora_wayforpay_settings';
	public const OPTION_SECRETS   = 'dextora_wayforpay_secrets';
	public const OPTION_GATEWAY   = 'woocommerce_dextora_wayforpay_settings';
	public const OPTION_CALLBACKS = 'dextora_wayforpay_callbacks';
	public const OPTION_SIG_FAILS = 'dextora_wayforpay_sig_fails';
	public const LOCK_PREFIX      = 'dextora_wayforpay_lock_';
	public const RATE_PREFIX      = 'dextora_wayforpay_rl_';
	public const TRANSIENT_PROBE  = 'dextora_wayforpay_probe';

	// Secrets (MODULE-API.md §7).
	public const SECRET_LIVE = 'secret_key';
	public const SECRET_TEST = 'test_secret_key';

	// Modes.
	public const MODE_LIVE = 'live';
	public const MODE_TEST = 'test';

	// Action Scheduler hook and group of the scheduled CHECK_STATUS (SR-WFP-28).
	public const HOOK_CHECK = 'dextora_wayforpay_check_status';
	public const AS_GROUP   = 'dextora-wayforpay';

	// Admin-post action of the "Check status" button (SR-WFP-23).
	public const ACTION_CHECK = 'dextora_wayforpay_check';

	// Fallback payment page query argument (spec §4.1).
	public const QUERY_PAY = 'dextora-wayforpay-pay';

	// REST namespace of the status endpoint (spec §4.3).
	public const REST_NS = 'dextora-wayforpay/v1';

	// Supported order currencies (W-7 open question 2: UAH, USD, EUR accepted by the sandbox).
	public const CURRENCIES = array( 'UAH', 'USD', 'EUR' );

	// Public hook for integrations (MODULE-API.md §11).
	public const HOOK_APPROVED = 'dextora_wayforpay_payment_approved';
}
