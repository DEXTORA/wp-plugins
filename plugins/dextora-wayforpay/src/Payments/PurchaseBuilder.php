<?php
/**
 * Purchase request fields (spec §7.1) [S40].
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Dextora\WayForPay\Support\Config;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the signed fields only from the stored order (SR-WFP-01). No request value enters a field.
 */
final class PurchaseBuilder {

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private Config $config;

	/**
	 * Constructor.
	 *
	 * @param Config $config Config.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * Signed Purchase fields, or null when the order cannot be paid (no key, bad amount).
	 *
	 * @param \WC_Order $order     Order.
	 * @param string    $reference New reference.
	 * @param string    $mode      Mode.
	 * @param string    $language  Payment page language (UA, EN, AUTO).
	 * @return array<string, mixed>|null
	 */
	public function build( \WC_Order $order, string $reference, string $mode, string $language ): ?array {
		$key   = $this->config->secret( $mode );
		$total = Amount::from_store( $order->get_total( 'edit' ) );
		if ( null === $key || null === $total || $total <= 0 || ! Reference::is_valid( $reference ) ) {
			return null;
		}

		$created = $order->get_date_created();
		$lines   = $this->lines( $order, $total );

		$fields = array(
			'merchantAccount'               => $this->config->account( $mode ),
			'merchantDomainName'            => $this->config->domain(),
			'merchantTransactionSecureType' => 'AUTO',
			'orderReference'                => $reference,
			'orderDate'                     => null !== $created ? $created->getTimestamp() : time(),
			'amount'                        => Amount::format( $total ),
			'currency'                      => strtoupper( $order->get_currency() ),
			'productName'                   => $lines['names'],
			'productCount'                  => $lines['counts'],
			'productPrice'                  => $lines['prices'],
			'returnUrl'                     => $order->get_checkout_order_received_url(),
			'serviceUrl'                    => self::callback_url(),
			'language'                      => $language,
			'apiVersion'                    => 1,
		);

		foreach ( array(
			'clientFirstName' => $order->get_billing_first_name(),
			'clientLastName'  => $order->get_billing_last_name(),
			'clientEmail'     => $order->get_billing_email(),
			'clientPhone'     => (string) preg_replace( '/[^0-9]/', '', $order->get_billing_phone() ),
		) as $name => $value ) {
			$value = Text::cut( Text::plain( $value ), 100 );
			if ( '' !== $value ) {
				$fields[ $name ] = $value;
			}
		}

		if ( $this->config->order_lifetime() > 0 ) {
			$fields['orderLifetime'] = $this->config->order_lifetime();
		}

		$signature = Signature::sign( $fields, Signature::PURCHASE, $key );
		if ( null === $signature ) {
			return null;
		}
		$fields['merchantSignature'] = $signature;

		return $fields;
	}

	/**
	 * Product lines in minor units (spec §7.1.1). One line "Order #N" with the total when the lines
	 * do not add up to the total, a line is not a whole number of minor units per unit, a quantity
	 * is not a positive integer, or the setting "send items" is off.
	 *
	 * @param \WC_Order $order Order.
	 * @param int       $total Total in minor units.
	 * @return array{names: list<string>, counts: list<int>, prices: list<string>}
	 */
	public function lines( \WC_Order $order, int $total ): array {
		/* translators: %s: order number. */
		$fallback_name = (string) sprintf( __( 'Order #%s', 'dextora-wayforpay' ), $order->get_order_number() );
		$single        = array(
			'names'  => array( Text::product_name( $fallback_name, 'Order' ) ),
			'counts' => array( 1 ),
			'prices' => array( Amount::format( $total ) ),
		);

		if ( ! $this->config->send_items() ) {
			return $single;
		}

		$names  = array();
		$counts = array();
		$prices = array();
		$sum    = 0;

		foreach ( $order->get_items( array( 'line_item', 'shipping', 'fee' ) ) as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product && ! $item instanceof \WC_Order_Item_Shipping && ! $item instanceof \WC_Order_Item_Fee ) {
				return $single;
			}
			$qty   = $item instanceof \WC_Order_Item_Product ? $item->get_quantity() : 1;
			$minor = Amount::from_store( $item->get_total() );
			$tax   = Amount::from_store( $item->get_total_tax() );
			if ( ! is_int( $qty ) || $qty < 1 || null === $minor || null === $tax ) {
				return $single;
			}

			$line = $minor + $tax;
			if ( $line < 0 || 0 !== $line % $qty ) {
				return $single;
			}
			if ( 0 === $line ) {
				continue;
			}

			$names[]  = Text::product_name( $item->get_name(), $fallback_name );
			$counts[] = $qty;
			$prices[] = Amount::format( intdiv( $line, $qty ) );
			$sum     += $line;
		}

		if ( array() === $names || $sum !== $total ) {
			return $single;
		}

		return array(
			'names'  => $names,
			'counts' => $counts,
			'prices' => $prices,
		);
	}

	/**
	 * Callback URL "?wc-api=dextora_wayforpay" (spec §8).
	 */
	public static function callback_url(): string {
		return add_query_arg( 'wc-api', \Dextora\WayForPay\Support\Keys::WC_API, home_url( '/' ) );
	}

	/**
	 * Payment page language of an order (spec §2, I18N.md §4).
	 *
	 * @param \WC_Order $order Order.
	 * @param string    $mode  Language mode setting.
	 */
	public static function language( \WC_Order $order, string $mode ): string {
		if ( 'site' !== $mode ) {
			return in_array( $mode, array( 'UA', 'EN', 'AUTO' ), true ) ? $mode : 'AUTO';
		}

		$locale = OrderState::meta( $order, 'wpml_language' );
		if ( '' === $locale ) {
			$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		}
		$lang = strtolower( (string) substr( $locale, 0, 2 ) );

		if ( 'uk' === $lang ) {
			return 'UA';
		}

		return 'en' === $lang ? 'EN' : 'AUTO';
	}
}
