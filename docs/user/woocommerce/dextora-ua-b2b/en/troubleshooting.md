---
title: "Troubleshooting DEXTORA B2B Invoices for WooCommerce"
nav_title: "Troubleshooting"
description: "Fix a missing invoice payment method, an invoice without a QR code, outdated invoices, invoice link errors and diagnostics warnings."
order: 85
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

Before you start, open **Tools > Site Health** or **DEXTORA > Diagnostics** and look at the failed checks of the module.

## Diagnostics checks

| Check | Result when there is a problem | Fix |
|---|---|---|
| **Supplier bank details are set** | Fail: the supplier name, code or IBAN is empty. | Enter the details. See [Setup](setup.md). |
| **Store currency is UAH** | Warning: the store currency is not UAH. The invoice payment method is hidden. | Set the store currency to UAH in **WooCommerce > Settings > General**. |
| **Invoice PDF can be made** | Fail: the PHP extension `dom` or `mbstring` is missing, or the temporary folder is not writable. | Ask your host to add the extensions or to fix the temporary folder. |
| **Images on the invoice (PHP GD)** | Warning: PHP GD is missing. The invoice has no logo and no signature image. The QR code is an SVG image. | Ask your host to add the PHP extension `GD`. |
| **Key of the invoice links** | Fail: the DEXTORA secrets store cannot keep the key. Guests cannot download invoices. | Check the DEXTORA secrets status and the PHP extension `sodium`. |
| **Invoice folder** | Fail: the module cannot create the invoice folder. The check text says where the files are. | Check the write permissions of the uploads folder. |
| **Invoice files are not public** | Warning: the web server serves files from the invoice folder. | See the part "Diagnostics warns about the invoice folder" on this page. |

The check **Invoice files are not public** is a remote check. It runs only when you click **Run remote checks**. It requests a probe file on your own site.

## The payment method "Invoice for bank transfer" does not show at checkout

**Cause:** The store currency is not UAH, the payment method is off, or the cart total is 0.

**Fix:**

1. Make sure that the store currency is UAH.
2. Go to **WooCommerce > Settings > Payments**.
3. Make sure that **Invoice for bank transfer (DEXTORA)** is on.
4. Check the cart total. The payment method does not show for a total of 0.

## The invoice has no QR code

**Cause:** The module cannot make the QR code. The order notes give the cause:

- The payment purpose is longer than 140 characters after the module fills the placeholders.
- The payment purpose or the supplier name has characters that the QR code does not accept, for example `₴` or an emoji.
- The QR code format is 003, and **Category and purpose code (format 003)** is empty.
- The order currency is not UAH.
- **Print the payment QR code on the invoice** is off.

The module does not cut the payment purpose. It makes the invoice without the QR code. The **B2B** box shows "The invoice has no payment QR code. See the order notes."

**Fix:**

1. Read the order notes.
2. Fix the setting that the note names.
3. [Regenerate the invoice](guides/regenerate-invoice.md).

## The B2B box shows "Outdated"

**Cause:** The order or the supplier bank details changed after the module made the invoice.

**Fix:** [Regenerate the invoice](guides/regenerate-invoice.md). The invoice number stays the same.

## A guest sees "The invoice is not available"

**Cause:** The invoice link is valid for 24 hours, or the link was copied incorrectly.

**Fix:**

1. Ask the customer to open the order page or the thank-you page again. Each page view makes a new link.
2. Or send the invoice from the **B2B** box: click **Send invoice to customer**.

## The invoice link shows "Too many attempts. Try again later."

**Cause:** There were 20 failed link checks from one IP address in 10 minutes.

**Fix:** Wait 10 minutes. Then open a new link from the order page. Valid links continue to work.

## Invoice links do not work for guests

**Cause:** The DEXTORA secrets store cannot keep the key of the invoice links. Usually the PHP extension `sodium` is missing.

**Fix:**

1. Look at the check **Key of the invoice links**.
2. Check the DEXTORA secrets status.
3. Ask your host to add the PHP extension `sodium`.

## A shop manager cannot change the supplier IBAN

**Cause:** This is correct. Only an administrator can change the supplier bank details.

**Fix:** Log in as an administrator.

## Diagnostics warns about the invoice folder

**Cause:** The web server serves files from `wp-content/uploads/dextora-ua-b2b/`. On Nginx, the deny files `.htaccess` and `web.config` have no effect. The random folder and file names still protect the files.

**Fix:** Do one of these:

- Add a deny rule for `wp-content/uploads/dextora-ua-b2b/` to the Nginx configuration (a `location` block).
- Move the files out of the web root with the constant `DEXTORA_UA_B2B_INVOICE_DIR` in `wp-config.php`. See [Developers](developers.md).

## The invoice has no logo

**Cause:** The file is not PNG or JPEG, is larger than 1 MB or 2000 × 2000 px, or PHP GD is missing.

**Fix:**

1. Upload a PNG or JPEG file that is in the limits.
2. Look at the check **Images on the invoice (PHP GD)**.

## The settings do not save "Next invoice number"

**Cause:** The number is not higher than the last issued number.

**Fix:** Enter a number that is higher than the last issued number. See [Invoice numbers](guides/invoice-numbers.md).

## The e-mail has no invoice PDF

**Cause:** The attachment for this e-mail is off, or the module could not make the invoice. Then the order note says "The invoice could not be generated. See the DEXTORA log for details."

**Fix:**

1. Read the order notes.
2. Check **Attach the invoice to the "Order on-hold" e-mail** and **Attach the invoice to the "Order details" e-mail**.
3. Look at the DEXTORA log and the check **Invoice PDF can be made**.
4. If the **B2B** box shows **Generate invoice**, click it.
5. In the **B2B** box, click **Send invoice to customer**.

## Still a problem

1. Open **DEXTORA > Diagnostics**.
2. Click **Copy support report**.
3. Add the report to your support request.
