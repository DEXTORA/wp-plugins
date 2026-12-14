<?php
/**
 * Core diagnostic checks (ARCHITECTURE.md §11, SR-CORE-10, SR-CORE-11, SR-CORE-24).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Diagnostics;

use Dextora\Core\Log\Cleanup;
use Dextora\Core\Plugin;
use Dextora\Core\Security\Crypto;
use Dextora\Core\Support\Ids;
use Dextora\Core\Support\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the core checks. All checks are read-only and make no external request.
 */
final class CoreChecks {

	/**
	 * Minimum versions (QUALITY.md §1).
	 */
	public const MIN_PHP = '7.4';
	public const MIN_WP  = '6.5';
	public const MIN_WC  = '9.9';

	/**
	 * Core plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Core plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * All core checks. Labels are translated here, so call it after init.
	 *
	 * @return array<int, Check>
	 */
	public function all(): array {
		return array(
			new Check( 'php_version', __( 'PHP version', 'dextora' ), array( $this, 'php_version' ) ),
			new Check( 'php_extensions', __( 'PHP extensions', 'dextora' ), array( $this, 'php_extensions' ) ),
			new Check( 'wp_version', __( 'WordPress version', 'dextora' ), array( $this, 'wp_version' ) ),
			new Check( 'wc_version', __( 'WooCommerce version', 'dextora' ), array( $this, 'wc_version' ) ),
			new Check( 'hpos', __( 'Order storage (HPOS)', 'dextora' ), array( $this, 'hpos' ) ),
			new Check( 'checkout_type', __( 'Checkout type', 'dextora' ), array( $this, 'checkout_type' ) ),
			new Check( 'wp_cron', __( 'WP-Cron', 'dextora' ), array( $this, 'wp_cron' ) ),
			new Check( 'action_scheduler', __( 'Action Scheduler', 'dextora' ), array( $this, 'action_scheduler' ) ),
			new Check( 'https', __( 'HTTPS', 'dextora' ), array( $this, 'https' ) ),
			new Check( 'log_table', __( 'Event log table', 'dextora' ), array( $this, 'log_table' ) ),
			new Check( 'encryption_key', __( 'Encryption key', 'dextora' ), array( $this, 'encryption_key' ) ),
			new Check( 'secrets_readable', __( 'Stored secrets', 'dextora' ), array( $this, 'secrets_readable' ) ),
		);
	}

	/**
	 * PHP version.
	 *
	 * @return array{status: string, text: string}
	 */
	public function php_version(): array {
		$version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

		return array(
			'status' => version_compare( $version, self::MIN_PHP, '>=' ) ? Check::PASS : Check::FAIL,
			/* translators: %s: PHP version, major.minor. */
			'text'   => sprintf( __( 'PHP %s.', 'dextora' ), $version ),
		);
	}

	/**
	 * PHP extensions: sodium (or sodium_compat), mbstring, json, openssl.
	 *
	 * @return array{status: string, text: string}
	 */
	public function php_extensions(): array {
		$missing = array();

		if ( ! Crypto::available() ) {
			$missing[] = 'sodium';
		}
		foreach ( array( 'mbstring', 'json', 'openssl' ) as $extension ) {
			if ( ! extension_loaded( $extension ) ) {
				$missing[] = $extension;
			}
		}

		if ( array() === $missing ) {
			return array(
				'status' => Check::PASS,
				'text'   => __( 'All required PHP extensions are present.', 'dextora' ),
			);
		}

		return array(
			// Without sodium the secrets store cannot work.
			'status' => in_array( 'sodium', $missing, true ) ? Check::FAIL : Check::WARN,
			/* translators: %s: comma-separated list of PHP extension names. */
			'text'   => sprintf( __( 'Missing PHP extensions: %s.', 'dextora' ), implode( ', ', $missing ) ),
		);
	}

	/**
	 * WordPress version.
	 *
	 * @return array{status: string, text: string}
	 */
	public function wp_version(): array {
		$version = (string) get_bloginfo( 'version' );

		return array(
			'status' => version_compare( $version, self::MIN_WP, '>=' ) ? Check::PASS : Check::FAIL,
			/* translators: %s: WordPress version. */
			'text'   => (string) sprintf( __( 'WordPress %s.', 'dextora' ), $version ),
		);
	}

	/**
	 * WooCommerce version. The core works without WooCommerce.
	 *
	 * @return array{status: string, text: string}
	 */
	public function wc_version(): array {
		$version = Shop::wc_version();

		if ( null === $version ) {
			return array(
				'status' => Check::PASS,
				'text'   => __( 'WooCommerce is not active. Shop modules need it.', 'dextora' ),
			);
		}

		return array(
			'status' => version_compare( $version, self::MIN_WC, '>=' ) ? Check::PASS : Check::WARN,
			/* translators: %s: WooCommerce version. */
			'text'   => (string) sprintf( __( 'WooCommerce %s.', 'dextora' ), $version ),
		);
	}

	/**
	 * HPOS state.
	 *
	 * @return array{status: string, text: string}
	 */
	public function hpos(): array {
		$hpos = Shop::hpos_enabled();

		if ( null === $hpos ) {
			$text = __( 'WooCommerce is not active.', 'dextora' );
		} elseif ( $hpos ) {
			$text = __( 'High-performance order storage is on.', 'dextora' );
		} else {
			$text = __( 'Orders use the posts storage. DEXTORA modules work with both.', 'dextora' );
		}

		return array(
			'status' => Check::PASS,
			'text'   => $text,
		);
	}

	/**
	 * Checkout type: classic or blocks.
	 *
	 * @return array{status: string, text: string}
	 */
	public function checkout_type(): array {
		switch ( Shop::checkout_type() ) {
			case Shop::CHECKOUT_BLOCKS:
				$text = __( 'The checkout page uses the Checkout block.', 'dextora' );
				break;
			case Shop::CHECKOUT_CLASSIC:
				$text = __( 'The checkout page uses the classic checkout shortcode.', 'dextora' );
				break;
			default:
				$text = __( 'The checkout type was not found.', 'dextora' );
		}

		return array(
			'status' => Check::PASS,
			'text'   => $text,
		);
	}

	/**
	 * WP-Cron: disabled flag and an overdue core event.
	 *
	 * @return array{status: string, text: string}
	 */
	public function wp_cron(): array {
		if ( defined( 'DISABLE_WP_CRON' ) && true === constant( 'DISABLE_WP_CRON' ) ) {
			return array(
				'status' => Check::WARN,
				'text'   => __( 'WP-Cron is turned off. Make sure that a server cron job runs wp-cron.php.', 'dextora' ),
			);
		}

		$next = wp_next_scheduled( Cleanup::HOOK );
		if ( is_int( $next ) && $next < time() - DAY_IN_SECONDS ) {
			return array(
				'status' => Check::WARN,
				'text'   => __( 'Scheduled jobs run late. Check that the site gets visits or a server cron job.', 'dextora' ),
			);
		}

		return array(
			'status' => Check::PASS,
			'text'   => __( 'Scheduled jobs run.', 'dextora' ),
		);
	}

	/**
	 * Action Scheduler: past-due and failed actions of the DEXTORA group.
	 *
	 * @return array{status: string, text: string}
	 */
	public function action_scheduler(): array {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return array(
				'status' => Check::PASS,
				'text'   => __( 'Action Scheduler is not used. WP-Cron runs the jobs.', 'dextora' ),
			);
		}

		$late   = as_get_scheduled_actions(
			array(
				'group'        => Cleanup::GROUP,
				'status'       => 'pending',
				'date'         => gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ),
				'date_compare' => '<=',
				'per_page'     => 1,
			),
			'ids'
		);
		$failed = as_get_scheduled_actions(
			array(
				'group'    => Cleanup::GROUP,
				'status'   => 'failed',
				'per_page' => 1,
			),
			'ids'
		);

		if ( ( is_array( $late ) && array() !== $late ) || ( is_array( $failed ) && array() !== $failed ) ) {
			return array(
				'status' => Check::WARN,
				'text'   => __( 'Some DEXTORA jobs are late or failed. See WooCommerce > Status > Scheduled Actions.', 'dextora' ),
			);
		}

		return array(
			'status' => Check::PASS,
			'text'   => __( 'DEXTORA jobs run on time.', 'dextora' ),
		);
	}

	/**
	 * HTTPS of the home URL. The text never shows the URL.
	 *
	 * @return array{status: string, text: string}
	 */
	public function https(): array {
		$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );

		if ( 'https' === $scheme ) {
			return array(
				'status' => Check::PASS,
				'text'   => __( 'The site uses HTTPS.', 'dextora' ),
			);
		}

		return array(
			'status' => Check::WARN,
			'text'   => __( 'The site does not use HTTPS. Payment and delivery services need HTTPS.', 'dextora' ),
		);
	}

	/**
	 * The event log table exists.
	 *
	 * @return array{status: string, text: string}
	 */
	public function log_table(): array {
		if ( $this->plugin->log_schema()->exists() ) {
			return array(
				'status' => Check::PASS,
				'text'   => __( 'The event log table exists.', 'dextora' ),
			);
		}

		return array(
			'status' => Check::FAIL,
			'text'   => __( 'The event log table is missing. Deactivate and activate DEXTORA again.', 'dextora' ),
		);
	}

	/**
	 * DEXTORA_ENCRYPTION_KEY status (SR-CORE-10). Never shows the key.
	 *
	 * @return array{status: string, text: string}
	 */
	public function encryption_key(): array {
		if ( ! Crypto::has_key_constant() ) {
			return array(
				'status' => Check::WARN,
				'text'   => __( 'Define DEXTORA_ENCRYPTION_KEY in wp-config.php. Secrets now use a key from the WordPress salts.', 'dextora' ),
			);
		}

		if ( ! Crypto::key_constant_is_strong() ) {
			return array(
				'status' => Check::WARN,
				/* translators: %d: minimum number of characters. */
				'text'   => sprintf( __( 'DEXTORA_ENCRYPTION_KEY is short. Use at least %d random characters.', 'dextora' ), Crypto::MIN_KEY_LENGTH ),
			);
		}

		return array(
			'status' => Check::PASS,
			'text'   => __( 'DEXTORA_ENCRYPTION_KEY is defined in wp-config.php.', 'dextora' ),
		);
	}

	/**
	 * Stored secrets can be decrypted (SR-CORE-11). Shows module ids only.
	 *
	 * @return array{status: string, text: string}
	 */
	public function secrets_readable(): array {
		$ids = array( Ids::CORE );
		foreach ( $this->plugin->modules()->all() as $id => $manifest ) {
			if ( isset( $manifest['secrets'] ) && is_array( $manifest['secrets'] ) && array() !== $manifest['secrets'] ) {
				$ids[] = (string) $id;
			}
		}

		$broken = array();
		foreach ( $ids as $id ) {
			if ( array() !== $this->plugin->secrets( $id )->unreadable_keys() ) {
				$broken[] = $id;
			}
		}

		if ( array() === $broken ) {
			return array(
				'status' => Check::PASS,
				'text'   => __( 'All stored secrets can be read.', 'dextora' ),
			);
		}

		return array(
			'status' => Check::FAIL,
			/* translators: %s: comma-separated list of module ids. */
			'text'   => (string) sprintf( __( 'Secret cannot be read. Enter it again. Modules: %s.', 'dextora' ), implode( ', ', $broken ) ),
		);
	}
}
