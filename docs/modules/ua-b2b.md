# Module: DEXTORA B2B Invoices for WooCommerce (`dextora-ua-b2b`)

| Item | Value |
|---|---|
| Module id | `ua-b2b` |
| Slug / name (ADR 0010) | `dextora-ua-b2b` / DEXTORA B2B Invoices for WooCommerce (owner decision 2026-12-15; first name "DEXTORA B2B for Ukraine") |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `ua` |
| Core API | `1.0` minimum |
| WooCommerce minimum | 9.9 (conditional fields in the block checkout, see §4.2) |
| Roadmap phase | 2 (ADR 0015) |
| Supports DEXTORA service | ERP and accounting integration: https://dextora.agency/en/services/integrations/erp-accounting-integration/ ([../handbook/BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md)) |
| Threat model (G0) | [../threat-models/ua-b2b.md](../threat-models/ua-b2b.md) (G0 status: approved by the owner on 2026-12-14) |
| Status | Implemented as 0.1.0 (test release, branch `feat/ua-b2b`); decisions of the build in §17 (approved by the owner on 2026-12-15), compatibility in §18. v1.x addition §16 not implemented |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Ukrainian shops sell to companies (ТОВ, ПП) and to individual entrepreneurs (ФОП). These buyers need to enter a tax code at checkout and receive an invoice ("рахунок на оплату") for a bank transfer. The module adds the business fields with checksum validation, a bank-transfer payment method, and a Ukrainian invoice PDF with the NBU payment QR code.

## 2. Scope v1

| Feature | Description |
|---|---|
| Business buyer switch | Checkbox "I buy as a business" at checkout. It shows the business fields. |
| Company name | Uses the WooCommerce `billing_company` field. Required when the switch is on. |
| Tax code | One field "ЄДРПОУ або РНОКПП". 8 digits → EDRPOU check. 10 digits → RNOKPP check. Required when the switch is on. |
| VAT payer number | Optional field "ІПН платника ПДВ", 12 digits, format check only (§7.3). |
| Phone check | Ukrainian numbers: normalise to `+380XXXXXXXXX`, check 9 digits after `+380` [S30]. Only when the billing country is UA. Input mask in the classic checkout. |
| Payment method "Invoice for bank transfer" | A WooCommerce gateway (like BACS). The order goes to "On hold". The customer gets the invoice PDF. |
| Invoice PDF | Ukrainian invoice with supplier and buyer details, items, totals, amount in words, VAT line, NBU payment QR code. |
| Invoice access | Link on the thank-you page, in My Account > Orders, attachment to the "On hold" and "Customer invoice" e-mails, button on the admin order screen. |
| Manual payment confirmation | The shop manager marks the order as paid (status change). No bank statement import in v1. |
| Validators in core | EDRPOU, RNOKPP and UA IBAN validators go to the core library (`dextora()->validate()`), because other modules use them. |

### 2.1 Not in v1

- Bank statement import or automatic payment matching.
- Tax invoice (податкова накладна), delivery note (видаткова накладна), act of work. (Possible later; owner decides.)
- Fiscal receipts (PRRO).
- Lookup of the company name by code in public registers.
- Currencies other than UAH for the invoice and the QR code (the NBU QR supports only UAH [S20]).

## 3. Settings

| Id | Type | Default | Notes |
|---|---|---|---|
| `fields_enabled` | toggle | on | Business fields at checkout. |
| `vat_field` | toggle | off | Show the optional VAT payer number field. |
| `phone_check` | select: off / validate / validate + mask | validate + mask | Mask only in classic checkout. |
| `supplier_name` | text (max 140) | — | Legal name of the seller. Required for invoices. Section `supplier` (see below). |
| `supplier_code` | edrpou or rnokpp | — | Checksum checked. |
| `supplier_iban` | iban | — | UA, 29 characters, mod-97 check. |
| `supplier_bank` | text | — | Bank name. |
| `supplier_address` | textarea | — | Legal address. |
| `supplier_vat_status` | select: not a VAT payer / VAT payer | not a VAT payer | Controls the VAT line. |
| `supplier_vat_number` | text | — | 12 digits when VAT payer. |
| `supplier_phone`, `supplier_email` | text, email | — | Shown on the invoice. |
| `logo` | media | — | PNG or JPEG only. No SVG (SECURITY.md). |
| `signature_image` | media | — | Optional facsimile of signature or stamp. PNG or JPEG only. |
| `signatory` | text | — | Position and name of the responsible person. |
| `invoice_prefix` | text `[A-Z0-9-]{0,10}` | — | Prefix of the invoice number. |
| `invoice_next_number` | number | 1 | Next sequence number. Change only with a confirmation. |
| `invoice_valid_days` | number | 3 | Validity period shown on the invoice. |
| `payment_purpose` | text template | `Оплата за рахунком № {number} від {date}, {vat}` | Max 140 characters after expansion (field limit, §7.4). |
| `qr_format` | select: 002 / 003 | 002 | See §7.4 and open question 3 (decision D1 in §17). |
| `qr_category_purpose` | text `[A-Z]{4}/[A-Z]{4}` | — | Required when `qr_format` = 003; no default (decision D5). |
| `email_attach_on_hold`, `email_attach_invoice` | toggle | on | Attachment per e-mail (§4.3). |
| `delete_documents` | toggle | off | Delete the invoice PDFs on uninstall (threat model 13-T). |
| `qr_enabled` | toggle | on | |
| `credit_footer` | toggle | off | Optional "Made with DEXTORA" footer on the PDF (guideline 10 [S1]: off by default). |

Section `supplier` (`supplier_name`, `supplier_code`, `supplier_iban`, `supplier_bank`): `capability` = `manage_options`, `audit` = `true` (MODULE-API.md §6.1). A shop manager sees these fields read-only. Every change writes a log line and sends an e-mail to the site admin address. Reason: a changed IBAN sends the buyers' money to another account ([../threat-models/ua-b2b.md](../threat-models/ua-b2b.md) AC-B2B-13). The invoice box marks open invoices "outdated" when these details differ from the details at generation.

Gateway settings (WooCommerce > Settings > Payments): enable, title, description, instructions, order status after checkout (default "On hold").

## 4. Front behaviour

### 4.1 Classic (shortcode) checkout

- Add fields with the `woocommerce_checkout_fields` filter.
- Show or hide the business fields with a small script when the switch changes. Without JS, the fields stay visible and optional; server validation still applies.
- Validate in `woocommerce_after_checkout_validation`. Add errors to the `WP_Error` object with the field key, so that WooCommerce highlights the field.
- Save in `woocommerce_checkout_create_order` with `$order->update_meta_data()` (HPOS-safe).
- Phone mask: format while the user types (`+380 XX XXX XX XX`). Server-side normalisation is the source of truth.

### 4.2 Block checkout

- Register the fields with `woocommerce_register_additional_checkout_field()` on `woocommerce_init` [S7]:
  - `dextora-ua-b2b/is-business` — `checkbox`.
  - `dextora-ua-b2b/tax-code` — `text`, `required` and `hidden` controlled by a JSON Schema rule on `is-business` (needs WooCommerce 9.9 [S7]).
  - `dextora-ua-b2b/vat-number` — `text`, optional, hidden unless `is-business`.
- Location: the values must be on the order and should pre-fill for a returning customer. `contact` and `address` fields are saved to the customer; `order` fields are saved to the order only [S7]. Choose the location in implementation after a test of both stores on WooCommerce 9.9 and the current release. (Open technical point; it does not change the user flow.)
- Company name: `billing_company` is a core address field. When the switch is on, the module makes it required with server validation in `woocommerce_blocks_validate_location_address_fields` [S7]. Whether a block-checkout core field can be made required on the client by condition is UNVERIFIED; fallback is a server error under the field.
- Validation: `validate_callback` of each field, plus `woocommerce_blocks_validate_location_{location}_fields` for cross-field rules [S7].
- Mirror: on `woocommerce_set_additional_field_value` the module also writes the canonical meta keys (§9). All module code reads only the canonical keys. Thus classic and block orders look the same.
- Phone: no supported API to put an input mask on a core block field is known. The module validates and normalises on the server only (UNVERIFIED that no API exists; check at implementation).
- Payment method "Invoice for bank transfer" in blocks: integration class extends `AbstractPaymentMethodType` and is registered on `woocommerce_blocks_payment_method_type_registration` [S7]. The JS part uses `registerPaymentMethod` from `@woocommerce/blocks-registry` as an external (do not install it from npm) [S7].

### 4.3 Other front parts

- Thank-you page: invoice download button and payment details block (text same as the invoice).
- My Account > Orders: "Invoice" action for orders with an invoice.
- E-mails: PDF attachment on "Order on-hold" and "Customer invoice / Order details" e-mails (setting per e-mail).
- Download URL: `?dextora-ua-b2b-invoice=<order id>&exp=<unix time>&sig=<signature>`. No direct file URL. No bare order key in the URL (SECURITY.md §9 rule 16).
  - Guest: `sig` = `HMAC-SHA256( order_id | order_key | exp )` with the module secret `link_key` (random, made at activation, kept in the secrets store). Compare with `hash_equals()`. Expiry: 24 hours (decision D2 in §17). The thank-you page and My Account make a fresh link on each view. E-mails carry the PDF as an attachment, not a link.
  - Logged-in: the user is the order customer, or has `edit_shop_orders`.
  - Response headers: `Content-Type: application/pdf`, `Content-Disposition: attachment` with a sanitised file name, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`.
  - Failed checks count per IP; HTTP 429 after the limit.

## 5. Admin behaviour

- Order screen box "B2B": customer type, tax code (with checksum status), VAT number, invoice number and date, buttons "Download invoice", "Regenerate invoice" (keeps the number, new file), "Send invoice to customer".
- Orders list: optional column "Tax code" and filter "Business orders".
- Module screen: settings form, invoice preview panel (sample order data), number sequence status.

## 6. Order flow and statuses

```mermaid
stateDiagram-v2
    [*] --> Pending: checkout submitted
    Pending --> OnHold: gateway "Invoice for bank transfer"
    OnHold --> Processing: manager confirms payment received
    OnHold --> Cancelled: manager cancels / hold stock time ends
    Processing --> Completed
```

| Event | WooCommerce status | Order note |
|---|---|---|
| Checkout with invoice gateway | On hold | "Invoice №X generated" |
| Manager confirms payment | Processing | standard status note |
| Invoice regenerated | no change | "Invoice №X regenerated by <user>" |

The invoice number is assigned once per order, at the first generation. Regeneration keeps the number.

## 7. Algorithms and formats

### 7.1 EDRPOU (8 digits)

Source: python-stdnum `ua/edrpou` [S21]. No official algorithm text from the tax service was found (UNVERIFIED as official).

1. Take digits d1..d7.
2. Weights: `[1,2,3,4,5,6,7]`. When the first digit is 3, 4 or 5 (code 30000000–59999999), use `[7,1,2,3,4,5,6]`.
3. `S = Σ di·wi`. When `S mod 11 < 10`, the check digit is `S mod 11`.
4. Else add 2 to each weight and compute `S2`. The check digit is `(S2 mod 11) mod 10`.
5. Compare with d8.

Test vectors (from [S21] and public registers): `00032106` valid (S = 28, 28 mod 11 = 6); `43005393` valid (second pass, 168 mod 11 = 3); `32855961` valid. Note: some older texts give the range as "30000000–60000000"; the reference code uses the first digit, so `60000000` takes the default weights. The NBU QR examples use fictitious codes that fail the checksum: do not use them as test vectors [S20].

### 7.2 RNOKPP (10 digits)

Source: python-stdnum `ua/rntrc` [S22].

1. Weights `[-1,5,7,9,4,6,10,5,7]` on d1..d9.
2. Check digit = `(Σ mod 11) mod 10`. Compare with d10.

Test vector: `1759013776` valid (Σ = 270, 270 mod 11 = 6) [S22]. Digits 1–5 relate to the birth date [S23]; the module does not use this. A person can refuse an RNOKPP for religious reasons and use a passport number; then the buyer buys as a private person in 0.1.0 (decision D3 in §17; open question 5).

### 7.3 VAT payer number (12 digits)

Rules: Order of the Ministry of Finance No. 1130 of 14.11.2014, item 1.6 [S24]. For a legal entity: digits 1–7 = first 7 digits of EDRPOU, 8–9 region code, 10–11 district code, 12 control digit. The control algorithm is set by the tax service and is not public [S24]. The module checks format only: 12 digits; for a legal entity, digits 1–7 equal the EDRPOU digits 1–7.

### 7.4 NBU payment QR code

Act: NBU Board Resolution No. 97 of 19.08.2025, in force from 01.11.2025 (repeals No. 68 of 2020); amendment No. 128 of 11.10.2025 [S20]. Formats 001, 002 and 003 are defined.

Common rules [S20]:

- Lines end with LF (recommended for 002, required for 003). An empty field is only the line end.
- Amount: `UAH` + number, `.` as separator, no decimals or exactly 2, shortest form (`UAH3`, not `UAH3.00`), max `999999999.99`, no leading zeros. Only UAH.
- Recipient code: EDRPOU (8) or RNOKPP (10).
- Error correction: M or Q (L is not allowed with the ₴ logo). QR version 10–20 in the text; examples use 8 and 9.
- A white circle with the ₴ sign in the centre is **mandatory** for 002 and 003. Circle diameter: 17 modules (version 10), 19 (11–12), 21 (13), 23 (14–15), 25 (16–17).
- The invoice text and the QR data must be identical (Annex 1, item 16).

Format 002 (default in v1). Data = `https://bank.gov.ua/qr/` + Base64URL(payload), no padding. Payload max 475 bytes, total max 507 bytes:

| # | Field | Max | Value from the module |
|---|---|---|---|
| 1 | Service tag | 3 B | `BCD` |
| 2 | Version | 3 B | `002` |
| 3 | Encoding | 1 B | `1` (UTF-8) |
| 4 | Function | 3 B | `UCT` |
| 5 | BIC | 11 B | empty (reserved) |
| 6 | Recipient | 140 chars | `supplier_name` |
| 7 | IBAN | 29 B | `supplier_iban` |
| 8 | Amount | 15 B | order total, e.g. `UAH1547.36` |
| 9 | Recipient code | 10 B | `supplier_code` |
| 10 | Purpose code | 4 B | empty (reserved) |
| 11 | Reference | 35 B | empty (reserved) |
| 12 | Payment purpose | 420 chars | expanded `payment_purpose` |
| 13 | Display | 70 chars | empty (reserved) |

Format 003 (option). Start `https://qr.bank.gov.ua/` + Base64URL(payload). Differences: function `UCT`/`ICT`/`XCT`; field 10 category/purpose `CCCC/PPPP` (ISO 20022, for example `SUPP/SUPP`); field 11 reference = invoice number; field 13 display up to 140; field 14 edit-lock mask (hex), fields 15–16 valid-until and created-at as `YYMMDDHHMMSS`; field 17 reserved [S20]. The module proposes: function `UCT`, reference = invoice number, lock mask that keeps all fields locked, valid-until = invoice validity. Category code is an open question (accountant).

Checks before rendering:

- Base64URL part ≤ 475 bytes and whole link ≤ 507 bytes (see the note below). When it is longer, the module does not cut the purpose (the text must match the invoice). It shows an admin error and generates the invoice without the QR.
- Currency is UAH. Else no QR.

Implementation in the core library (ADR 0009): `dextora()->nbu_qr()` (`Dextora\Core\Lib\Qr\NbuQr`, see [plugins/dextora/README.md](../../plugins/dextora/README.md#library)). Decisions taken from the act text, as built:

- The 475-byte limit applies to the Base64URL element: Annex 3 and Annex 4, table 1, row 2 give "475 B, Base64URL". The 507-byte limit applies to all data in the QR code (Annex 3 item 11, Annex 4 item 8). The builder checks both; with the 23-byte start code the link is at most 498 bytes. This is stricter than "raw payload ≤ 475 bytes".
- Characters: Annex 1 item 4 allows bytes 0x20–0xFF of Windows-1251 except 0x7F, 0x98, 0xA0, or the same characters in UTF-8. Thus `₴`, emoji and Latin letters with diacritics are rejected in both encodings. CR, LF, tabs and other controls are replaced or removed before the check (AC-B2B-07).
- Encoding: default Windows-1251 (`2`), because Annex 1 item 3 asks for the smallest data; UTF-8 (`1`) is an option. All NBU examples of 002 and 003 use `2`.
- Line end: LF only. Format 002 ends with the empty element 13 (two LF at the end), as the maximal example of Annex 3 (table 7).
- Start code: 002 uses `https://bank.gov.ua/qr/` (allowed with `https://qr.bank.gov.ua/`; all 002 examples use it); 003 uses `https://qr.bank.gov.ua/` only, never a bank's own start code.
- Error correction: Q when the link fits version 17 at Q (364 bytes in byte mode), else M (504 bytes at 17-M). Never L. QR version 10–17. The circle diameter follows Annex 1 item 11.
- A purpose or display text that starts with `?` is rejected: in 003 the `?` prefix turns the field into parameters or ISO 20022 XML (Annex 4 items 4.12–4.13).
- Amount: from integer kopiyky only; `UAH` + shortest form; 1 kopiyka … 999 999 999.99.

TODO(spec) — ambiguities of NBU Resolution No. 97 [S20], to confirm with banking-app tests (§13) or with the NBU:

1. Field 17 of 003 ("Electronic signature", reserved): the table marks it optional, but all four examples of Annex 4 put the text `RFU` in it, without a line end. The library follows the examples (`…\nRFU`). An empty field 17 is the other reading.
2. Format 002 example 1 of Annex 3 (table 3) has no element 13; example 3 (table 7) has it. The library always writes element 13.
3. Edit-lock mask (003 field 14): the example `FEFF` = "all locked except field 8" means bit N = field N, counted from bit 0. Then fields 16 and 17, which "must always be locked", do not fit into the 4 hex digits (0–FFFF). The library writes bits 0–15 (default `FFFF`).
4. Dates (003 fields 15–16, `YYMMDDHHMMSS`): the act gives no time zone. The library writes Kyiv time (`Europe/Kiev`).
5. Reference (003 field 11) has coding "A" (ISO 646), but Annex 4 example 3 puts `№` in it. The library allows ISO 646 only.
6. Amount below 1 hryvnia: "zeros before the amount are forbidden", but the act gives no example under 1. The library writes `UAH0.50`.
7. Recipient code: the act says only "the code required by the NBU". The library accepts EDRPOU (8) or RNOKPP (10) with a valid check digit. A person without RNOKPP (passport number, open question 5) gets no QR.
8. The shape of the ₴ sign is "defined by the NBU" (Annex 1 item 14), but the act has no vector. The library draws a simple stroked sign (`HryvniaSign`) until the official vector is known (open question 4).
9. The NBU examples contain errors: the IBANs of the 002 examples fail the MOD 97-10 check, the codes `40723823`–`40723825` fail the EDRPOU check, the IBAN of 003 example 1 has a trailing space, and the hex of its field 9 repeats field 8. The golden tests use only the examples that decode cleanly (002 example 3, 003 example 3) and only at the byte layer.

Library: chillerlan/php-qrcode 5.0.x — license MIT or Apache-2.0 (we use it under MIT), PHP ^7.4, only `ext-mbstring`; pure-PHP SVG output; logo space option [S25]. Version 6.x needs PHP 8.2, so stay on 5.x while the minimum is PHP 7.4. The ₴ sign shape is defined by NBU; we need the official vector (open question 4).

### 7.5 Invoice content

The law sets no mandatory form for an invoice for payment; the Supreme Court treats it as an information document, not a primary document [S26]. When a paid invoice is used as a primary document, it needs the details of Law 996-XIV, art. 9 [S27]. The NBU rules define an invoice as a document with a unique id, the payee details, the amount and the goods or service description [S20]. The module therefore includes:

- Title "Рахунок на оплату № {number} від {date}".
- Supplier: name, code, IBAN, bank, address, VAT status, phone, e-mail.
- Buyer: company name or person name, code, address, phone.
- Items: number, name, unit ("шт." default, product attribute override), quantity, price, sum. Shipping and fees as lines. Discounts as a line.
- Totals: total, VAT line ("Без ПДВ" or VAT amount per settings), amount in words in Ukrainian (hryvnias and kopiyky, correct grammatical forms).
- Validity date, payment purpose text, QR code with the caption "Скануйте для оплати".
- Responsible person, optional signature image.

Final content needs an accountant check (ROADMAP phase 2 exit criterion 3).

### 7.6 PDF engine

Choice: **dompdf 3.x** [S28].

| Option | License | PHP 7.4 | Cyrillic | Size | Decision |
|---|---|---|---|---|---|
| dompdf 3.1 | LGPL-2.1 (php-svg-lib LGPL-3.0+) | yes (^7.1) | DejaVu fonts bundled | ~8.6 MB unpacked | **Use.** Strip unused fonts in the build to cut the size. |
| mPDF 8.3 | GPL-2.0-only | yes | yes | ~92 MB unpacked, needs GD | Too big for a plugin zip. |
| TCPDF 6.x | LGPL-3.0+ | yes | yes | ~26 MB | Deprecated: no fixes, also no security fixes. Successor needs PHP 8.2. |

Rules:

- Bundle dompdf with Strauss and a module prefix (`Dextora\B2B\Vendor\…`), so that another plugin with dompdf does not conflict [S29].
- Options: `isRemoteEnabled = false`, `isPhpEnabled = false`, `isJavascriptEnabled = false`.
- `chroot` = a dedicated temporary folder per render (random name, outside the public invoice folder). The module puts into it only the rendered template and validated copies of the logo and signature images. It deletes the folder after the render.
- The template is a PHP file. Every value is escaped with `esc_html()`. No user HTML goes into the template.
- Logo and signature: read the local file of the attachment, never a URL. Check the type by content (PNG or JPEG), size and pixel dimensions, then re-encode the image (no metadata) into the temporary folder. Refuse stream wrappers (`phar://`, `file://`).
- Fonts: only the bundled fonts; no `@font-face` in the template; the font cache is not in a public folder.
- Font: DejaVu Sans with subsetting.

## 8. Callbacks and webhooks

None.

## 9. Data stored

| Where | Key | What | Personal data |
|---|---|---|---|
| Order meta | `_dextora_b2b_is_business` | yes/no | no |
| Order meta | `_dextora_b2b_tax_code` | EDRPOU or RNOKPP | RNOKPP: yes |
| Order meta | `_dextora_b2b_vat_number` | VAT payer number | yes for ФОП |
| Order meta | `_dextora_b2b_invoice_number`, `_dextora_b2b_invoice_date` | invoice id and date | no |
| Order meta | `_dextora_b2b_invoice_file` | relative path of the PDF | no |
| Customer meta | same keys for pre-fill | last used values | yes |
| Files | `wp-content/uploads/dextora-ua-b2b/<random>/<hash>.pdf` | invoice PDF | yes |
| Option | `dextora_ua_b2b_invoice_seq` | next number | no |

Invoice folder: outside the web root when the host allows it; else a random folder name and random file names (at least 128 bits, not derived from order data) with `index.php`. Do not rely on `.htaccess` deny rules: Nginx ignores them. Diagnostics request a probe file directly and warn when the server serves it. Files are served only through the download endpoint (§4.3). Privacy: export and erase hooks cover the customer meta. Order meta stays with the order (accounting).

Number sequence: increment in one SQL `UPDATE … SET option_value = option_value + 1` with a read inside a lock (`GET_LOCK`), or a small custom table with `AUTO_INCREMENT`. Decide in implementation; requirement: no duplicate numbers under parallel checkouts.

## 10. External services disclosure

None. The QR code is generated locally. The URL inside the QR code (`bank.gov.ua/qr/…`) is opened only by the payer's banking app.

## 11. Security notes

- Invoice download: signed link with expiry for guests, ownership or `edit_shop_orders` for logged-in users; no direct file URL; rate limit per IP on failed checks (§4.3).
- Supplier bank details: `manage_options`, audit log line and admin e-mail on each change (§3).
- No user-controlled HTML in the PDF (§7.6).
- Media uploads for logo and signature: type by content, PNG or JPEG only.
- Tax code values are digits only after sanitising; never output without escaping.
- Admin actions (regenerate, send) need `edit_shop_orders` and a nonce.

## 12. Edge cases

- Order total 0 → no invoice gateway.
- Order currency is not UAH → gateway hidden; admin warning.
- Multi-currency plugin switches the currency after the invoice → regenerate with a new note; QR amount follows the order.
- Order edited by the manager after the invoice (items, totals) → mark the invoice "outdated" in the order box; regenerate keeps the number.
- Refund of an invoice order → no change to the invoice.
- Guest order, then the customer registers → pre-fill comes only from that customer's saved meta.
- Code with spaces or dashes → strip before the check.
- EDRPOU with leading zeros → keep as a string, never cast to int.
- Long supplier name (> 140 characters) → settings validation error (QR field limit).
- Site in English → the invoice stays in Ukrainian; the checkout labels follow the site language.

## 13. Test plan

- Unit: EDRPOU and RNOKPP validators with valid, invalid and edge vectors (leading zeros, second pass, 30000000/59999999/60000000 boundaries); amount format; amount in words (0, 1, 2, 5, 11, 21, 1 000 001, kopiyky); QR payload builder (byte length, Base64URL without padding, LF endings); IBAN check.
- QR decode test: render the PNG, decode it with the decoder of chillerlan/php-qrcode (dev only, no extra dependency) in CI, compare the link (`plugins/dextora/tests/unit/Lib/Qr/QrRendererTest.php`). The SVG uses the same module matrix; it is checked for structure, the circle size and the absence of remote content.
- Manual QR test: scan with the apps of at least three Ukrainian banks (owner chooses) for 002 and 003, both encodings (`windows-1251`, `utf-8`), one small and one maximal payload. Also confirm TODO(spec) items 1 and 3 of §7.4.
- Integration: order meta on HPOS and posts storage; invoice sequence with parallel requests; e-mail attachments.
- E2E (Playwright, wp-env): classic and block checkout; business switch on/off; invalid code errors; guest and logged-in; invoice download from thank-you page and My Account; another customer's order key fails.
- Security (SECURITY.md G1/G2): download endpoint without key, with wrong key, other user; admin actions without nonce or with a low-capability user; PDF injection test (HTML in company name is printed as text).
- Visual: PDF snapshot compare for a fixed order.

## 14. Open questions for the owner

1. Plugin name and slug (`dextora-ua-b2b`, "DEXTORA B2B for Ukraine"). Decided: name "DEXTORA B2B Invoices for WooCommerce", slug unchanged (owner, 2026-12-15).
2. Do we add the delivery note (видаткова накладна) or the act in v1, or later?
3. QR format default: 002 (wide support, fewer fields) or 003 (reference, validity, edit lock)? Needs a test with banking apps.
4. Source of the official ₴ sign vector for the QR centre (request from NBU or take from the act annex).
5. Accept buyers without RNOKPP (passport number) in the tax code field?
6. Category/purpose code for format 003 (accountant).
7. Who is the accountant that checks the sample invoice?

## 15. Sources

S1, S7, S20–S30, S124, S173, S174 in [../SOURCES.md](../SOURCES.md).

## 16. v1.x: EDRPOU autofill ("bring your own key")

Owner decision 2026-12-14 (ADR 0008): this feature comes after 1.0, as a v1.x release. It is not part of the v1.0 scope.

### 16.1 Purpose

The buyer types the EDRPOU code. The checkout fills the company name (and the legal address where the source gives it). This saves time and cuts typing errors.

### 16.2 Data sources

| Source | Access | Data | Notes |
|---|---|---|---|
| Opendatabot API | API key on request ("пишіть нам на sales@opendatabot.com"); no public free tier found [S124] | v3 `GET https://opendatabot.com/api/v3/full-company/{code}?apiKey=…` → `data.registry` with `fullName`, `shortName`, `code`, `address`, `status`, `ceoName`, …; v4 `GET /api/v4/company/{code}` (blocks depend on the plan) | Price on request |
| YouScore (YouControl) API | API key (query `apiKey` or `Authorization: bearer`); plan "Start" 4,500 €/year for 4,000 transactions; trial 100 checks with a test key [S124] | `GET https://api.youscore.com.ua/v1/usr/{contractorCode}` → `name`, `code`, `address`, `status`, …; HTTP 202 = update in progress, poll again | Too expensive as a default for small shops |
| Official EDR open data (Ministry of Justice) | free bulk download, restored from 19.01.2026, weekly updates [S124] | no contacts, no exact address, no KVED | Bulk data set, not a lookup API; no free official live lookup API found; file format UNVERIFIED |

### 16.3 Design

- Adapter interface in the module: `lookup( string $edrpou ): ?CompanyData` with fields `name`, `short_name`, `address` (optional), `status` (optional). Each provider adapter maps its own response (fields listed in §16.2 from the provider specs; re-check them at implementation). YouScore can answer HTTP 202: the adapter retries once after a short delay, else returns no data.
- "Bring your own key": the shop enters its own provider key (secret field). No DEXTORA key, no DEXTORA proxy. Default: no provider (feature off).
- Flow: the checksum check passes first (§7.1). Then the browser calls a site endpoint (nonce, rate limit per IP and per session). The site calls the provider with `wp_safe_remote_get()`, timeout 5 s. The result is cached for 30 days per code (transient), so repeated orders do not spend provider quota.
- The buyer can always edit the filled values. Autofill never blocks checkout: on error or timeout the fields stay empty.
- Admin order screen: "Check company" button for manual lookup.

### 16.4 Settings

| Id | Type | Default |
|---|---|---|
| `autofill_provider` | select: none / Opendatabot / YouScore | none |
| `autofill_key` | secret | — |
| `autofill_fields` | multiselect: name, address | name |
| `autofill_cache_days` | number | 30 |

### 16.5 External services disclosure

The EDRPOU code (a public company identifier) goes to the chosen provider only after the admin enters a key. The readme lists each provider with terms and privacy links (owner confirms the URLs).

### 16.6 Security and tests

- Public lookup endpoint: rate limit, only 8-digit codes that pass the checksum, no other input reaches the provider.
- The provider response is treated as untrusted: sanitise, limit length, escape on output.
- Tests: adapter mapping with recorded fixtures; rate limit; timeout; cache; no request when the provider is "none".

### 16.7 Open questions

1. Default provider and whether to show a provider choice in the onboarding wizard (OPEN-QUESTIONS.md D15).
2. Use the free official open data set (bulk import into a local table) as an offline option? Large data set, no contacts (§16.2).

## 17. Decisions made in the 0.1.0 build

The TODO(spec) items and open points of this spec got the safest documented default. The owner can change each one; the code keeps it in one place.

| Id | Open point | Decision in 0.1.0 | Where |
|---|---|---|---|
| D1 | QR format default (open question 3) | Format **002** (the act's default format, more banking apps; the spec default). 003 is an option. Encoding: the library default Windows-1251 (Annex 1 item 3). | `SettingsSchema::DEFAULTS` |
| D2 | Expiry of the guest link (§4.3, RR-B2B-7) | **24 hours**; a link with an expiry further than 24 h + 60 s in the future is refused. | `LinkSigner::TTL` |
| D3 | Buyers without RNOKPP (open question 5) | **Not accepted** in the tax code field: only EDRPOU (8) or RNOKPP (10) with a valid check digit. Such a buyer orders with the switch off (private person). No unvalidated free text reaches the invoice or the QR code. | `BusinessInput` |
| D4 | Failed download limit (threat model 6-D proposal) | **20 failures per IP in 10 minutes**, then HTTP 429. Valid links and logged-in owners are never blocked. IP = `REMOTE_ADDR` only. | `RateLimiter` |
| D5 | Category/purpose code of format 003 (open question 6) | **No default.** The field is required when format 003 is chosen; without it the invoice has no QR code and an order note says why. The module does not invent an ISO 20022 code. | `SettingsSchema`, `QrFactory` |
| D6 | Logo and stamp limits (SR-B2B-18 proposal) | **PNG or JPEG, ≤ 1 MB, ≤ 2000 × 2000 px**, read from the header before the decode; re-encoded PNG copy without metadata (GD). Without GD: no images on the invoice. | `ImageCopy` |
| D7 | Block checkout field location (§4.2 open technical point) | Location **`order`**: values are saved on the order only, not on the customer. Smaller personal data footprint (threat model 3-I); no WooCommerce pre-fill path for guests (3-S). Pre-fill works in the classic checkout for the logged-in customer from the module's own customer meta. | `BlockCheckout` |
| D8 | Company required in the block checkout (§4.2 UNVERIFIED) | Server check in `woocommerce_store_api_checkout_update_order_from_request` (HTTP 400 `dextora_ua_b2b_company`); the field is not made required on the client. Verified on WooCommerce 11.3.2 with the Store API. | `BlockCheckout::update_order()` |
| D9 | Phone mask in the block checkout (§4.2 UNVERIFIED) | No mask; server validation through `woocommerce_blocks_validate_location_address_fields` (HTTP 400 with the field error). Classic checkout: the number is formatted when the field loses focus. | `BlockCheckout`, `assets/js/checkout-classic.js` |
| D10 | Number sequence (§9) | One options row; `UPDATE … SET option_value = LAST_INSERT_ID( value + 1 )`, then `SELECT LAST_INSERT_ID()` on the same connection; the row is created with `INSERT IGNORE` (never overwritten). No `GET_LOCK`, no custom table. | `Sequence` |
| D11 | Invoice folder (§9) | Constant `DEXTORA_UA_B2B_INVOICE_DIR` moves the folder outside the web root; else `uploads/dextora-ua-b2b/<32 hex>/<32 hex>.pdf` with `index.php`, `.htaccess`, `web.config`. Diagnostics remote check requests a probe file. On the Local (Nginx) test site the check gives "warn", as designed. | `Storage`, `Diagnostics` |
| D12 | VAT amount on the invoice for a VAT payer (§7.5) | The VAT line shows the stored order tax total. The module does not compute VAT itself. | `InvoiceBuilder` |
| D13 | Lines (§7.5) | Items after discounts with taxes, fees, and shipping as "Доставка"; unit "шт." or the product attribute `unit` (filter `dextora_ua_b2b_invoice_unit`). No separate discount line. | `InvoiceBuilder` |
| D14 | Invoice language with WPML/Polylang (owner request 2026-12-14) | The PDF stays in Ukrainian (I18N.md §2: fixed-language accounting document). Merchant texts of the gateway are translatable through `wpml-config.xml`. | `wpml-config.xml` |
| D15 | Display name (owner decisions 2026-12-14 and 2026-12-15) | "DEXTORA B2B Invoices for WooCommerce"; slug unchanged. | plugin header, readme, user docs |

Core services that MODULE-API.md §8 lists but core API 1.0 does not have yet (`sign()`, `rate_limit()`, `orders()`, `money()`): the module uses `hash_hmac()` + `hash_equals()`, a transient counter, `WC_Order` CRUD and an integer parser (`Money`) inside its own namespace. Replace them with the core services when they exist.

## 18. Compatibility (owner request 2026-12-14)

Checked on the Local test site (WordPress 7.2, PHP 8.2, WooCommerce 11.3.2, Nginx), plugins from wordpress.org, one at a time with the module active. Checks: module boots, classic and block fields registered, gateway registered, invoice regenerates, e-mail attachment present.

| Plugin | Version | Result |
|---|---|---|
| PDF Invoices & Packing Slips for WooCommerce | 6.0.1 | Pass. It bundles its own prefixed dompdf (`WPO\IPS\Vendor\Dompdf`); the module's Strauss-prefixed copy loads next to it. Separate documents and files; no shared hooks. |
| Checkout Field Editor (Checkout Manager) for WooCommerce | 2.2.2 | Pass. Field keys are unique (`dextora_ua_b2b_*`, `dextora-ua-b2b/*`). |
| LiteSpeed Cache | 7.9.5 | Pass. The download answers with `Cache-Control: private, no-store, max-age=0` and `X-LiteSpeed-Cache-Control: no-cache` [S174] (the effect of `no-cache` in that header is UNVERIFIED in the LiteSpeed docs). Not tested on a LiteSpeed web server (the test site runs Nginx). |
| TranslatePress | 3.4.2 | Pass. |
| Polylang | 3.9.3 | Pass. Polylang finds `plugins/dextora-ua-b2b/wpml-config.xml` and reads the 3 admin-text keys (gateway title, description, instructions). |
| WPML | — | Not tested (paid). WPML reads `wpml-config.xml` from the root folder of the plugin [S173]. The nested `admin-texts` syntax for an option array is UNVERIFIED against WPML docs; Polylang reads it (row above). |

Multi-currency: the payment method is shown only when the store currency is UAH; the invoice and the QR code use the stored order total and currency; a non-UAH order gets an invoice without the QR code and an order note.

