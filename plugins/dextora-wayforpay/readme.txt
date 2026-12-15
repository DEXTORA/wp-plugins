=== DEXTORA WayForPay for WooCommerce ===
Contributors: dextora
Tags: woocommerce, payment gateway, wayforpay, ukraine, apple pay
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WayForPay payment gateway for WooCommerce stores in Ukraine: hosted payment page, signed callbacks, refunds and status checks.

== Description ==

DEXTORA WayForPay for WooCommerce lets the customers of a WooCommerce store pay with WayForPay: cards, Apple Pay, Google Pay and the other methods of your WayForPay merchant account. The customer pays on the WayForPay payment page. The store gets the result by a signed server callback.

The plugin is a module of the free DEXTORA plugin family. It requires the DEXTORA core plugin, WooCommerce and a WayForPay merchant account.

= What the plugin does =

* Payment method "WayForPay" for the classic checkout and the block checkout.
* Redirect to the WayForPay payment page. The customer enters card data only on the WayForPay payment page; this site does not receive card data.
* Server callback with an HMAC-MD5 signature check, an amount and currency check, and protection against repeated and out-of-order callbacks.
* Order statuses from the WayForPay status: paid, on hold (anti-fraud check), failed, refunded.
* Full and partial refunds from the WooCommerce order screen ("Refund … via WayForPay (DEXTORA)").
* "Check status" button on the order screen and automatic status checks for orders without a final status (after 30 minutes, 2 hours and 24 hours).
* Test mode with separate test credentials. In test mode only shop staff see the payment method.
* Payment page language: Ukrainian, English or automatic.
* Order notes and a WayForPay box on the order screen: reference, status, reason code, masked card number, payment system.
* Only an administrator can change the merchant account, the secret key and test mode. Each change is logged and e-mailed to the site admin.
* The secret key is stored encrypted, or in `wp-config.php` (`DEXTORA_WAYFORPAY_SECRET_KEY`).
* Supports HPOS (High-Performance Order Storage).

= What the plugin does not do =

* No payment form or widget on your site. The plugin uses only the redirect to the WayForPay payment page.
* No two-step payments (hold and capture), no recurring payments, no saved cards.
* No WayForPay invoices, P2P transfers or payouts.
* No fiscal receipts (PRRO).
* Currencies: UAH, USD and EUR, only when your WayForPay account accepts them.

The plugin uses the redirect model: card data never passes through your site. The PCI DSS duties of your store depend on your setup and your acquirer. Check them with WayForPay.

= Requirements =

* DEXTORA core plugin.
* WordPress 6.5 or later.
* WooCommerce 9.9 or later.
* PHP 7.4 or later with the extension sodium (for the encrypted secret key).
* A WayForPay merchant account: merchant login and merchant secret key.
* HTTPS on your site.

= Documentation and source code =

* User documentation: https://dextora.agency/en/plugins/woocommerce/dextora-wayforpay/
* Source code and build tools: https://github.com/DEXTORA/wp-plugins

== Installation ==

1. Install and activate the DEXTORA core plugin and WooCommerce.
2. Install this plugin from the Plugins screen, or upload the plugin folder to `/wp-content/plugins/`.
3. Activate the plugin on the Plugins screen.
4. Go to DEXTORA > Modules > DEXTORA WayForPay for WooCommerce. Enter the merchant login and the secret key from your WayForPay merchant cabinet.
5. Make a test payment in test mode. Then turn off test mode.
6. Enable the payment method in WooCommerce > Settings > Payments.

== Frequently Asked Questions ==

= Is the plugin free? =

Yes. All functions are free. There is no Pro version and no locked function. WayForPay charges its own fees under your merchant agreement.

= Does it work with the block checkout and HPOS? =

Yes. The plugin works with the classic checkout, the Checkout block and HPOS.

= Does my site see card data? =

No. The customer enters card data only on the WayForPay payment page. The plugin stores only the masked card number that WayForPay sends (for example 4111******1111).

= Do I need to enter a callback URL in the WayForPay cabinet? =

No. The plugin sends the callback URL with each payment. Exclude the URL with `wc-api=dextora_wayforpay` from page caches and firewall rules.

= Why do customers not see the payment method? =

Test mode is on (only shop staff see it), the merchant login or the secret key is missing, or the store currency is not in the list of currencies of the module. DEXTORA > Log and diagnostics shows the cause.

= What happens when the customer closes the browser after payment? =

Nothing is lost. WayForPay sends the result to your site by a server callback and repeats it for up to 4 days. The plugin also checks the status of unpaid orders.

= Can I refund part of an order? =

Yes. Use the standard WooCommerce refund with "Refund … via WayForPay (DEXTORA)". When the result of a refund is unknown (for example a timeout), click "Check status" before you try again.

= Does the plugin send data to an external service? =

Yes, to WayForPay. See "External services".

= Where do I get help? =

Use the support forum of the plugin on wordpress.org or the contact form on dextora.agency.

== External services ==

This plugin connects to WayForPay (WAYFORPAY LLC, Ukraine), the payment service of your merchant account.

* When a customer places an order with this payment method, the plugin sends to `https://secure.wayforpay.com/pay`: your merchant login and domain, the order reference and date, the amount and currency, the product names, prices and quantities, the customer first and last name, e-mail and phone, the return URL and the callback URL, and a signature. The customer browser then opens the WayForPay payment page.
* When a shop manager refunds an order, or the plugin or a shop manager checks the payment status, the plugin sends to `https://api.wayforpay.com/api`: your merchant login, the order reference, the refund amount and currency, the refund reason, and a signature.
* WayForPay sends the payment result to the callback URL of your site.
* The diagnostics check "WayForPay accepts the signature of this shop" sends one status request for a reference that does not exist. It runs only when an administrator clicks "Run remote checks".

WayForPay: https://wayforpay.com/ . Terms of service and privacy policy: see the legal documents on https://wayforpay.com/ and your merchant agreement.

== Privacy ==

The plugin stores with the order the WayForPay reference, the payment status, the masked card number and the payment system. It adds them to the WooCommerce personal data export, and the WooCommerce order eraser removes the masked card number and the payment system. The plugin adds a text for the privacy policy guide.

== Changelog ==

= 0.1.0 =
* First test release: WayForPay payment method for the classic and block checkout, signed callbacks with amount and currency checks, refunds, status checks, test mode, audited credentials.
