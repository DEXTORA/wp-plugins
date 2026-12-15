# Threat model: DEXTORA B2B for Ukraine (`dextora-ua-b2b`)

<!--
Gate G0 (handbook/SECURITY.md §3). Written before any code of the module.
Update this file when a data flow, an endpoint or an external service changes. The reviewer approves it in a pull request.
-->

| Item | Value |
|---|---|
| Module | `dextora-ua-b2b` (module id `ua-b2b`) |
| Version of this model | 1 |
| Author / reviewer | DEXTORA team / owner or named security reviewer (SECURITY.md §3) |
| Status | Draft. G0 status: **Approved by the owner on 2026-12-14** |
| Scope | v1.0 scope of [../modules/ua-b2b.md](../modules/ua-b2b.md) §2–§15. The v1.x EDRPOU autofill (§16 of the spec) is out of scope; see §10 |
| Related | [core.md](core.md) (core threat model), [../handbook/SECURITY.md](../handbook/SECURITY.md), [../handbook/MODULE-API.md](../handbook/MODULE-API.md), ADR [0009](../decisions/0009-owner-defaults-for-open-questions.md) (NBU QR builder in the core library), [0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md) |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). "UNVERIFIED" marks a statement about WordPress, WooCommerce or a library that has no source id yet.

Rating scale, id scheme and layers are the same as in [core.md](core.md). Ids here: `SR-B2B-nn`, `AC-B2B-nn`, `T-B2B-nn`.

### Dependencies on the core

The module relies on these core controls. The core threat model covers them:

- Settings REST route, capability and nonce checks, field sanitisers (`edrpou`, `iban`, `media`, `text` with `max_length`) — SR-CORE-01 … SR-CORE-05.
- Secrets store for the signed-link key — SR-CORE-07, SR-CORE-08.
- Log redaction — SR-CORE-09.
- Validators `edrpou()`, `rnokpp()`, `iban_ua()`, `phone_ua()` and the NBU QR payload builder in the core library (ADR 0009) — SR-CORE-46.
- Rate limit `dextora()->rate_limit()` — SR-CORE-34.
- Per-section capability in the settings schema — SR-CORE-45.

## 1. Assets

| Id | Asset | Where | Property to protect |
|---|---|---|---|
| B1 | Buyer business data: tax code (EDRPOU of a company; RNOKPP of a person — personal data), VAT payer number, company name, phone | checkout input | Integrity (valid codes), confidentiality (RNOKPP, phone) |
| B2 | Stored business data | order meta `_dextora_b2b_*` through `WC_Order` CRUD (HPOS and posts) [S7]; WooCommerce copies of block checkout additional field values [S7]; customer meta for pre-fill | Confidentiality, integrity |
| B3 | Invoice PDF files | `wp-content/uploads/dextora-ua-b2b/<random>/<hash>.pdf` (spec §9) | Confidentiality (personal and commercial data), integrity (a financial document) |
| B4 | Supplier payment details | settings `supplier_name`, `supplier_code`, `supplier_iban`, `supplier_bank` | Integrity: a changed IBAN sends the buyer's money to another account |
| B5 | Invoice number sequence | option `dextora_ua_b2b_invoice_seq` | Integrity: unique, no gaps caused by races (accounting) |
| B6 | NBU QR payload | built from B4, order total and the purpose text [S20] | Integrity: amount, IBAN, recipient and purpose must equal the invoice text (Annex 1, item 16 [S20]) |
| B7 | Signed-link key | module secret `link_key` in `dextora_ua_b2b_secrets` | Confidentiality |
| B8 | Logo and signature / stamp image | media library attachments | Integrity of documents; the stamp image can help forge documents |
| B9 | Order status of invoice orders | WooCommerce order | Integrity: only a manager confirms payment (spec §6) |
| B10 | Checkout availability | classic and block checkout | Availability |

## 2. Actors

| Id | Actor | Trust | Notes |
|---|---|---|---|
| P1 | Site administrator | Trusted | `manage_options`, `manage_woocommerce` |
| P2 | Shop manager | Partly trusted | `manage_woocommerce`, `edit_shop_orders`, `upload_files` by WooCommerce defaults (UNVERIFIED, no source id yet). An insider or a stolen account can change payee details |
| P3 | Customer (logged in) | Untrusted | Own orders only |
| P4 | Guest shopper | Untrusted | Has the order key of own orders (thank-you URL) |
| P5 | Anonymous attacker or bot | Untrusted | Calls checkout, Store API, download endpoint |
| P6 | Malicious or vulnerable plugin | Untrusted code in the same process | See RR-CORE-1 |
| P7 | Compromised or vulnerable dependency | Untrusted | dompdf 3.x, php-svg-lib, chillerlan/php-qrcode 5.0.x [S25][S28] |
| P8 | Mail path and mailbox | Semi-trusted | Mail server, the buyer's mailbox, forwarded e-mails |
| P9 | Payer's banking app | External consumer | Reads the QR payload; trusts it as payment data |
| P10 | Attacker with a database copy | Untrusted | Reads order meta and customer meta |

## 3. Data-flow diagram

```mermaid
flowchart LR
    subgraph ZB["Trust zone: browser"]
        SB[Shopper browser]
        AB[Admin / shop manager browser]
    end
    subgraph ZS["Trust zone: WordPress site"]
        CC[Classic checkout handler]
        SAPI[Store API checkout]
        INV[Invoice builder]
        QR[Core NBU QR builder]
        DL[Download endpoint]
        ADM[Order screen actions]
        SET[Core settings REST]
        MED[Media library]
        PRIV[Privacy exporter / eraser]
        UNI[uninstall.php]
        OUT[Thank-you page, My Account, order box]
    end
    subgraph ZL["Trust zone: third-party libraries in process"]
        PDF[dompdf]
        QRL[php-qrcode]
    end
    subgraph ZD["Trust zone: storage"]
        DB[(Order meta, customer meta, options)]
        FS[(uploads/dextora-ua-b2b)]
    end
    subgraph ZX["Trust zone: external"]
        MAIL[Mail server / buyer mailbox]
        BANK[Payer banking app]
    end
    SB -- "1. classic checkout POST" --> CC
    SB -- "2. Store API checkout (JSON)" --> SAPI
    CC -- "3. validated meta" --> DB
    SAPI -- "3. validated meta" --> DB
    DB -- "4. order + settings" --> INV
    INV -- "5. validated fields" --> QR
    QR -- "5. payload" --> QRL
    INV -- "4. escaped HTML" --> PDF
    PDF -- "4. PDF bytes" --> FS
    SB -- "6. signed link or login" --> DL
    FS -- "6. PDF stream" --> DL
    DL -- "6. PDF" --> SB
    INV -- "7. attachment" --> MAIL
    AB -- "8. supplier settings (REST, nonce)" --> SET
    SET -- "8. sanitised settings" --> DB
    AB -- "9. logo / stamp upload" --> MED
    MED -- "9. attachment id" --> SET
    AB -- "10. regenerate / send / download (nonce)" --> ADM
    ADM -- "10. job" --> INV
    DB -- "11. stored values" --> OUT
    OUT -- "11. escaped HTML" --> SB
    PRIV -- "12. export / erase" --> DB
    UNI -- "13. delete own data" --> DB
    UNI -- "13. delete PDFs (opt-in)" --> FS
    BANK -- "5. scans QR in the PDF" --> SB
```

Flow list:

| # | Flow | Initiator | Crosses boundary |
|---|---|---|---|
| 1 | Classic checkout POST with business switch, company, tax code, VAT number, phone | P3, P4, P5 | Browser → site |
| 2 | Block checkout: Store API request with additional field values [S7] | P3, P4, P5 | Browser → site (REST) |
| 3 | Save to order meta (HPOS-safe CRUD) and customer meta; mirror of block field values to canonical keys | site | Site → storage |
| 4 | Invoice build: number, amount in words, escaped template, dompdf render, file write | site (checkout, e-mail, admin action) | Site → third-party library → filesystem |
| 5 | NBU QR payload build, QR render into the PDF, scan by the payer's banking app | site → P9 | Site → library → external consumer |
| 6 | Invoice download through the endpoint | P3, P4, P1, P2, P5 | Browser → site; storage → browser |
| 7 | E-mail with the PDF attachment | site | Site → mail |
| 8 | Supplier settings save | P1, P2 | WP admin → site (REST) |
| 9 | Logo and signature image upload and selection | P1, P2 | WP admin → site → media library |
| 10 | Order screen actions: download, regenerate, send; orders list column and filter | P1, P2 | WP admin → site |
| 11 | Render of stored values: thank-you page, My Account, admin order box, e-mails | site | Site → browser |
| 12 | Personal data export and erase | P1 (WordPress privacy tools) | WP admin → site → storage |
| 13 | Uninstall | P1, WP-CLI | Site → storage, filesystem |

## 4. Trust boundaries

| Boundary | Crossed by flows | Controls |
|---|---|---|
| Browser → site (classic checkout, Store API, download endpoint) | 1, 2, 6 | WooCommerce checkout nonce and Store API rules; server-side validation of every field on both checkouts; client-side mask is UX only; signed link or ownership check; rate limit on failed downloads (SECURITY.md §9 rules 2, 11) |
| REST / AJAX / admin-post (module and core) | 2, 8, 10 | Core settings route (SR-CORE-01 … 05); admin actions with nonce + `edit_shop_orders`; per-section `manage_options` for payee details (SR-B2B-20) |
| WP admin → site (screens) | 9, 10, 11 | Escaping per context; media checks by content [S103] |
| Site → third-party libraries (dompdf, php-qrcode) | 4, 5 | Only escaped, validated input; dompdf with remote, PHP and JavaScript off and a `chroot`; bundled fonts only; Strauss prefix [S29]; dependency audit (G1) |
| Site → storage (database, filesystem) | 3, 4, 6, 13 | `WC_Order` CRUD only [S7]; random folder and file names; path check with `realpath()`; deny rules; exact deletes |
| Site → mail | 7 | Attachment only for the order of the e-mail; allowlist of e-mail ids |
| Site → payer banking app (QR) | 5 | Payload built only from validated fields; length limits; UAH only; payload equals invoice text [S20] |
| Provider → callback | none | Spec §8: the module has no callback. T-B2B-30 checks that the module adds no public route except the download endpoint |
| Site → outbound APIs | none in v1.0 | Spec §10: no external service. The URL in the QR is opened only by the payer's app. T-B2B-31: HTTP spy over checkout, invoice build and e-mail → 0 outbound requests |

## 5. STRIDE per flow

Columns: Imp = impact, Lik = likelihood (scale in [core.md](core.md)).

### Flow 1 — Classic checkout input

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 1-S | Spoofing | Buyer enters the code of another company to get an invoice in its name | M | M | Checksum proves format only, not identity. Invoice is an information document [S26]; manager confirms payment by hand | Spec §6; RR-B2B-3 | M (business risk, not technical) |
| 1-T | Tampering | Bot or user skips the JS: invalid tax code, 9 digits, letters, hidden-field values while the switch is off | M | H | Server validation in `woocommerce_after_checkout_validation`: strip spaces and dashes; digits only; 8 → EDRPOU check, 10 → RNOKPP check [S21][S22]; VAT 12 digits; company required when the switch is on; values of hidden fields ignored when the switch is off | §9 rule 2; T-B2B-01, T-B2B-02 | L |
| 1-T2 | Tampering | Phone mask bypassed (mask is client-side only) | L | H | Server normalises to `+380XXXXXXXXX` and checks 9 digits after `+380` [S30, UNVERIFIED length] only when billing country is UA; the mask is not a control | T-B2B-03 | L |
| 1-R | Repudiation | Buyer denies the entered code | L | L | Value stored on the order with the order date; WooCommerce order history | T-B2B-04 | L |
| 1-I | Information disclosure | Error text echoes raw input back into the page | L | M | Error texts are fixed strings; no input in the text | T-B2B-05 | L |
| 1-D | Denial of service | Very long field values | L | M | `max_length` per field (company 140 — QR field limit [S20] for the supplier; buyer company: 255, proposal) | T-B2B-01 | L |
| 1-E | Elevation of privilege | n/a: checkout runs with the rights of the shopper; no capability is derived from input | — | — | — | — | — |

### Flow 2 — Block checkout (Store API)

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 2-S | Spoofing | n/a beyond 1-S; Store API session rules are WooCommerce controls | — | — | — | — | — |
| 2-T | Tampering | Direct Store API request with invalid or missing values, or `is-business` false with a tax code | M | H | `validate_callback` per field and `woocommerce_blocks_validate_location_{location}_fields` for cross-field rules [S7]; `billing_company` required by server validation when the switch is on [S7]; the JSON Schema `required`/`hidden` rule is UX only | T-B2B-06 (I: Store API POST with bad values → 400 with field error) | L |
| 2-T2 | Tampering | Client sends an order total or currency to influence the invoice | H | M | Invoice and QR amounts come only from the stored order total in minor units (`dextora()->money()`); currency must be UAH | §9 rule 6; T-B2B-07 | L |
| 2-R | Repudiation | Same as 1-R | L | L | Same as 1-R | T-B2B-04 | L |
| 2-I | Information disclosure | Validation error leaks internal data | L | L | Fixed error texts | T-B2B-05 | L |
| 2-D | Denial of service | n/a beyond WooCommerce Store API limits | — | — | — | — | — |
| 2-E | Elevation of privilege | n/a: no capability involved | — | — | — | — | — |

### Flow 3 — Storage of business data

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 3-S | Spoofing | Pre-fill shows the saved tax code of another person to a guest who types the victim's e-mail (AC-B2B-20) | M | M | Pre-fill only from the customer meta of the logged-in user; never from guest orders by e-mail | T-B2B-08 | L |
| 3-T | Tampering | Classic and block orders differ; code reads the WooCommerce field copy that a later edit changed | M | M | Mirror to canonical keys on `woocommerce_set_additional_field_value` [S7]; all module code reads only canonical keys | T-B2B-09 (I, HPOS on and off) | L |
| 3-T2 | Tampering | Direct `update_post_meta()` breaks HPOS sync | M | M | `WC_Order` CRUD only (MODULE-API.md §8) | Semgrep rule; T-B2B-09 | L |
| 3-R | Repudiation | n/a: order history is WooCommerce data | — | — | — | — | — |
| 3-I | Information disclosure | RNOKPP and phone in the database copy (P10) and in two places (canonical key + WooCommerce copy) | M | M | Store only what the invoice needs; the eraser covers both places (flow 12); no tax code or phone in logs | §9 rule 14; T-B2B-10, T-B2B-24 | M (database copy stays readable; RR-B2B-1) |
| 3-D | Denial of service | n/a | — | — | — | — | — |
| 3-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 4 — Invoice build and PDF file

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 4-S | Spoofing | Forged invoice outside the site with the shop's logo and stamp | M | M | Out of technical scope; UI warns that the stamp image is a public media file (SR-B2B-18) | RR-B2B-2 | M |
| 4-T | Tampering | HTML or CSS injection through company name, address, product names, notes: `<img src=http://…>`, `<link>`, `<style>@import`, `<script>` | H | H | Template prints only `esc_html()` values in text nodes; no user HTML; dompdf `isRemoteEnabled = false`, `isPhpEnabled = false`, `isJavascriptEnabled = false` (spec §7.6) | §9 rule 10; T-B2B-11 (HTML in company name prints as text; HTTP spy shows 0 requests) | L |
| 4-T2 | Tampering | Local file read through dompdf (`file://`, `phar://`, `../` in an image path) | H | L | `chroot` = a dedicated temporary folder per render that holds only the rendered template and validated, re-encoded image copies (spec §7.6); image sources built only from attachment ids, checked with `realpath()` under the uploads base; any stream wrapper refused; folder deleted after the render | §9 rules 9, 10; T-B2B-12 | L |
| 4-T3 | Tampering | Duplicate invoice numbers under parallel checkouts | M | M | Atomic increment (`GET_LOCK` or `AUTO_INCREMENT` table, spec §9); number assigned once per order; regeneration keeps the number | T-B2B-13 (I: 20 parallel requests → 20 unique numbers) | L |
| 4-R | Repudiation | Manager denies a regeneration or a send | M | L | Order note "Invoice №X regenerated by <user>" (spec §6) and log line with user id | T-B2B-14 | L |
| 4-I | Information disclosure | PDF reachable by a direct URL (AC-B2B-04); `.htaccess` deny rules have no effect on Nginx (UNVERIFIED for every host) | H | M | Random folder name (32 hex) and random file name (32 hex), not derived from order id; `index.php` and deny rules; no direct link anywhere; diagnostics check that a direct request to a probe file returns 403/404, else "warn" with the fix | T-B2B-15, T-B2B-16 | L |
| 4-D | Denial of service | Checkout spam or repeated regeneration burns CPU; a large order exhausts memory | M | M | Build once per order and reuse the file; regeneration only by admin action; build in Action Scheduler where no e-mail waits; on failure the checkout and the e-mail still work, with an order note and a log line | ARCHITECTURE.md §12; T-B2B-17 | L |
| 4-E | Elevation of privilege | Code execution through a dompdf flaw or a font file in a web folder (P7) | H | L | Bundled DejaVu fonts only; no `@font-face` in the template; font directory and font cache outside the public invoice folder and read-only after build; dompdf pinned, Strauss-prefixed [S29]; `composer audit`, OSV-Scanner (G1) and Dependabot (G5) | G1 "Dependencies"; T-B2B-18 | M (zero-day in dompdf; RR-B2B-4) |

Note A — spec §7.6 now sets the dedicated temporary `chroot` folder. Whether dompdf 3.x refuses every file outside `chroot` is UNVERIFIED; T-B2B-12 checks it.

### Flow 5 — NBU QR payload

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 5-S | Spoofing | QR points the payer to a non-NBU URL | H | L | Prefix is a constant: `https://bank.gov.ua/qr/` (002) or `https://qr.bank.gov.ua/` (003) [S20] | T-B2B-19 | L |
| 5-T | Tampering | Field injection: LF or CR in `supplier_name` or in the purpose shifts the fields of the payload; buyer text reaches the purpose | H | M | Core QR builder (ADR 0009) takes typed fields; strips CR, LF and control characters; the purpose template expands only `{number}`, `{date}`, `{vat}` from server values; no buyer input in any QR field | §9 rule 10; SR-CORE-46; T-B2B-20 | L |
| 5-T2 | Tampering | Amount or IBAN in the QR differs from the invoice text | H | M | One value object feeds the PDF text and the QR; amount from order total in minor units, format `UAH` + shortest form [S20]; IBAN mod-97 + `UA` + 29 characters; recipient code passes EDRPOU or RNOKPP check | §9 rule 6; T-B2B-21 (decode the QR in CI, compare with the invoice text) | L |
| 5-R | Repudiation | n/a: the payer's bank keeps the transfer record | — | — | — | — | — |
| 5-I | Information disclosure | n/a: the QR holds the supplier's public payment data and the invoice number only | — | — | — | — | — |
| 5-D | Denial of service | Over-long payload (> 475 bytes for 002) breaks the code | L | M | Byte-length check; no cut of the purpose; invoice without QR + admin error (spec §7.4); field limits 140 / 29 / 15 / 10 / 420 [S20] | T-B2B-22 | L |
| 5-E | Elevation of privilege | n/a: output only | — | — | — | — | — |

### Flow 6 — Invoice download

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 6-S | Spoofing | Guest guesses or iterates order ids (IDOR, AC-B2B-01); leaked link used later (AC-B2B-03) | H | H | Guest access needs a signed link: `HMAC-SHA256( order_id \| order_key \| expiry )` with the module secret `link_key`; compare with `dextora()->sign()->equals()` [S88]; expiry 24 hours (proposal, owner confirms); thank-you and My Account pages make a fresh link per view; e-mails carry the attachment, not a link | §9 rules 7, 16; T-B2B-23 | L |
| 6-S2 | Spoofing | Logged-in customer opens another customer's invoice (AC-B2B-02) | H | M | Logged-in access: `$order->get_customer_id() === get_current_user_id()`, or `edit_shop_orders` for staff | T-B2B-23 | L |
| 6-T | Tampering | Path traversal through the request or a changed `_dextora_b2b_invoice_file` meta (`../../wp-config.php`, absolute path, `phar://`) (AC-B2B-05) | H | L | The request carries only the order id; the path comes from meta, is joined to the invoice base folder, resolved with `realpath()`, must stay inside it and end in `.pdf` | T-B2B-25 | L |
| 6-R | Repudiation | n/a for v1.0; failed attempts are logged (6-D) | — | — | — | — | — |
| 6-I | Information disclosure | PDF cached by a proxy or indexed; browser sniffs the type | M | M | Headers: `Content-Type: application/pdf`, `Content-Disposition: attachment` with a sanitised file name, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, `X-Robots-Tag: noindex` | T-B2B-26 | L |
| 6-D | Denial of service | Brute force on links | M | M | Failed checks counted per IP (`dextora()->rate_limit()`): after 20 failures in 10 minutes (proposal) HTTP 429 + log line; valid links never blocked | §9 rule 11; T-B2B-27 | L |
| 6-E | Elevation of privilege | Signed-link key leaks through log, REST or support report | H | L | Key in the secrets store; never shown (SR-CORE-07) | T-B2B-28 | L |

Note B — spec §4.3 now uses the signed link with expiry (SR-B2B-11, SECURITY.md §9 rule 16).

### Flow 7 — E-mail attachment

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 7-S | Spoofing | n/a: mail authentication (SPF, DKIM) is a host setting | — | — | — | — | — |
| 7-T | Tampering | Attachment of the wrong order's invoice when the e-mail filter receives another object | H | L | Attach only when the e-mail id is in the allowlist (`customer_on_hold_order`, `customer_invoice`; ids UNVERIFIED, confirm at implementation) and the e-mail object is the `WC_Order` of that invoice | T-B2B-29 | L |
| 7-R | Repudiation | Manager sends an invoice to a changed billing e-mail | M | L | "Send invoice" adds an order note with the user and the masked recipient | T-B2B-14 | L |
| 7-I | Information disclosure | Forwarded or intercepted e-mail exposes the PDF | M | M | Outside site control; PDF holds only invoice data | RR-B2B-5 | M |
| 7-D | Denial of service | PDF build fails and blocks the e-mail | M | L | E-mail goes without attachment; order note + log line | T-B2B-17 | L |
| 7-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 8 — Supplier settings

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 8-S | Spoofing | CSRF changes the supplier IBAN | H | M | Core settings route: nonce + capability (SR-CORE-02) | T-CORE-02; T-B2B-32 | L |
| 8-T | Tampering | Shop manager (insider or stolen account) changes `supplier_iban`, `supplier_code` or `supplier_name` to divert payments (AC-B2B-13) | H | M | Payee section `supplier` needs `manage_options` with `audit` on (MODULE-API.md §6.1, spec §3, SR-CORE-45); change writes a log line and sends an e-mail to the site admin address with old and new last 4 characters; invoice order box shows "outdated" when the payee details differ from the snapshot hash stored at generation | T-B2B-33 | M (an admin account compromise stays possible) |
| 8-T2 | Tampering | Invalid IBAN, code or over-long name | M | M | Field types `iban` (UA, 29, mod-97) and `edrpou`; `supplier_name` max 140 (QR limit [S20]); `invoice_prefix` pattern `[A-Z0-9-]{0,10}`; purpose ≤ 140 characters after expansion (spec §3) | SR-CORE-05; T-B2B-34 | L |
| 8-R | Repudiation | Who changed the payee details | M | M | Log line with user id (SR-CORE-06) + admin e-mail | T-B2B-33 | L |
| 8-I | Information disclosure | n/a: payee details are printed on every invoice by design | — | — | — | — | — |
| 8-D | Denial of service | `invoice_next_number` set lower than issued numbers → duplicates | M | L | Change needs a confirmation; the value must be greater than the highest issued number | T-B2B-35 | L |
| 8-E | Elevation of privilege | n/a beyond 8-T | — | — | — | — | — |

### Flow 9 — Logo and stamp upload

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 9-S | Spoofing | n/a: media library login | — | — | — | — | — |
| 9-T | Tampering | SVG with script, PNG/PHP polyglot, wrong extension, decompression bomb (AC-B2B-12) | H | M | Media library only; type by content with `wp_check_filetype_and_ext()` and `wp_get_image_mime()` [S103]; PNG and JPEG only; no SVG; size ≤ 1 MB and ≤ 2000 × 2000 px (proposal) read from the header before decode; the PDF uses a re-encoded copy without metadata | §9 rule 9; T-B2B-36 | L |
| 9-R | Repudiation | n/a: media library records the uploader | — | — | — | — | — |
| 9-I | Information disclosure | Stamp or signature image is public at its media URL | M | H | UI text under the field: "This image is public on your site. Anyone with the link can copy it."; field optional | T-B2B-37 | M (RR-B2B-2) |
| 9-D | Denial of service | n/a beyond size limits | — | — | — | — | — |
| 9-E | Elevation of privilege | Attachment id of another user's private file chosen through REST | L | L | `media` field accepts only image attachments that pass the checks above | T-B2B-36 | L |

### Flow 10 — Order screen actions, list column and filter

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 10-S | Spoofing | CSRF on "Regenerate" or "Send invoice" (AC-B2B-14) | M | M | Nonce per action and order | §9 rule 1; T-B2B-38 | L |
| 10-T | Tampering | Customer or subscriber calls the admin-post or AJAX action (AC-B2B-15) | M | M | `edit_shop_orders` (spec §11) | G1 negative tests; T-B2B-38 | L |
| 10-R | Repudiation | See 4-R, 7-R | — | — | — | T-B2B-14 | L |
| 10-I | Information disclosure | Filter "Business orders" or column query leaks data through SQL | M | L | WooCommerce order query with meta arguments; no raw SQL | §9 rule 3; T-B2B-39 | L |
| 10-D | Denial of service | Regeneration flood | L | L | Lock per order during a build | T-B2B-17 | L |
| 10-E | Elevation of privilege | Manual payment confirmation by a non-staff user | H | L | Status change stays in WooCommerce with its own checks; the module adds an order note with the user id when an invoice order goes from on hold to processing | T-B2B-40 | L |

### Flow 11 — Render of stored values

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 11-S | Spoofing | n/a | — | — | — | — | — |
| 11-T | Tampering | Stored XSS through company name, tax code or VAT number in the admin order box, orders list, thank-you page, My Account, e-mails (AC-B2B-21) | H | M | Late escape by context (`esc_html`, `esc_attr`, `esc_url`) | §9 rule 2; G1 PHPCS `EscapeOutput`; T-B2B-41 | L |
| 11-R | Repudiation | n/a | — | — | — | — | — |
| 11-I | Information disclosure | Invoice link or payment block shown on an order of another customer | M | L | Same ownership checks as flow 6 | T-B2B-23 | L |
| 11-D | Denial of service | n/a | — | — | — | — | — |
| 11-E | Elevation of privilege | n/a beyond 11-T | — | — | — | — | — |

### Flow 12 — Privacy export and erase

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 12-S | Spoofing | n/a: WordPress privacy tools confirm the request by e-mail | — | — | — | — | — |
| 12-T | Tampering | Eraser removes accounting data that the shop must keep | M | M | Eraser removes customer meta always; order meta and PDFs follow the WooCommerce store setting for order personal data (owner and accountant confirm; open question) | T-B2B-24 | M (RR-B2B-1) |
| 12-R | Repudiation | n/a: WordPress logs privacy requests | — | — | — | — | — |
| 12-I | Information disclosure | Export misses data (RNOKPP, VAT number, phone) or the WooCommerce copies of block field values | M | M | Exporter registered through `wp_privacy_personal_data_exporters` (MODULE-API.md §12) covers customer meta, canonical order meta and the WooCommerce copies; privacy policy text from the `privacy` manifest | T-B2B-10 | L |
| 12-D | Denial of service | Large export | L | L | Paged exporter (WordPress pages) | T-B2B-10 | L |
| 12-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 13 — Uninstall

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 13-S | Spoofing | Direct request to `uninstall.php` | M | M | Check `WP_UNINSTALL_PLUGIN`; exit when it is not defined | T-B2B-42 | L |
| 13-T | Tampering | Uninstall deletes order meta (accounting) or files outside the invoice folder (symlink, `..`) | H | L | Keep order meta and notes (MODULE-API.md §13); delete PDFs only when "Delete generated documents on uninstall" is on; delete only regular `.pdf` files under the resolved invoice folder; no symlink follow | T-B2B-43 | L |
| 13-R | Repudiation | n/a | — | — | — | — | — |
| 13-I | Information disclosure | `link_key` stays after uninstall | L | L | Options and secrets deleted; old links stop working after a reinstall | T-B2B-43 | L |
| 13-D | Denial of service | n/a | — | — | — | — | — |
| 13-E | Elevation of privilege | n/a | — | — | — | — | — |

## 6. Abuse cases

Template cases AC-1 … AC-3 cover provider callbacks. The module has no callback and no automatic payment status (spec §6, §8), so they are n/a. AC-4 maps to AC-B2B-15. AC-5 maps to AC-B2B-24.

| Id | Abuse case | Expected result | Test id |
|---|---|---|---|
| AC-B2B-01 | Guest iterates `?dextora-ua-b2b-invoice=<id>` without a valid signature | 403; after the limit 429; log line | T-B2B-23, T-B2B-27 |
| AC-B2B-02 | Logged-in customer A opens the invoice of customer B | 403 | T-B2B-23 |
| AC-B2B-03 | Signed link used after expiry or with a changed `exp` | 403 | T-B2B-23 |
| AC-B2B-04 | Direct request to `/wp-content/uploads/dextora-ua-b2b/…` | 403 or 404; diagnostics "warn" when the server serves it | T-B2B-15, T-B2B-16 |
| AC-B2B-05 | `_dextora_b2b_invoice_file` set to `../../../wp-config.php` or `phar://…` | Refused; log line; no file served | T-B2B-25 |
| AC-B2B-06 | Company name `<img src="https://attacker.example/x">` or `<style>@import url(…)</style>` | Printed as text; 0 outbound requests during the build | T-B2B-11 |
| AC-B2B-07 | Payee name or purpose with LF / CR / control characters | Characters removed; QR fields keep their positions | T-B2B-20 |
| AC-B2B-08 | Payload longer than 475 bytes (format 002) | Invoice without QR; admin error; purpose not cut | T-B2B-22 |
| AC-B2B-09 | Store API request tries to set the order total or currency used by the invoice | Invoice and QR use the stored order total; non-UAH → no QR, gateway hidden | T-B2B-07 |
| AC-B2B-10 | Store API or classic POST with an invalid tax code, with the switch off but a code present, or with the company empty | 400 / checkout error under the field; no order meta | T-B2B-02, T-B2B-06 |
| AC-B2B-11 | Phone `+380 12` or letters, sent with JS off | Server error under the field (billing country UA) | T-B2B-03 |
| AC-B2B-12 | Logo upload: SVG, PNG with PHP code, `.php.png`, 30,000 × 30,000 px bomb | Refused; no file used in the PDF | T-B2B-36 |
| AC-B2B-13 | Shop manager changes the supplier IBAN | 403, no field saved. An admin change writes a log line, sends the admin e-mail and sets the "outdated" flag on open invoices | T-B2B-33 |
| AC-B2B-14 | CSRF on "Regenerate invoice" or "Send invoice" | 403; no new file; no e-mail | T-B2B-38 |
| AC-B2B-15 | Customer or subscriber calls the admin actions | 403 | T-B2B-38 |
| AC-B2B-16 | 20 parallel checkouts with the invoice gateway | 20 unique invoice numbers | T-B2B-13 |
| AC-B2B-17 | Checkout spam to force many PDF builds | One build per order; the build runs in Action Scheduler where no e-mail waits | T-B2B-17 |
| AC-B2B-18 | Erase request for a customer with RNOKPP | Customer meta erased; order meta per the store setting; export lists all values | T-B2B-10, T-B2B-24 |
| AC-B2B-19 | E-mail filter receives an order that is not the invoice order | No attachment | T-B2B-29 |
| AC-B2B-20 | Guest types a victim's e-mail at checkout | No pre-fill of the victim's tax code | T-B2B-08 |
| AC-B2B-21 | Tax code field with `"><script>` sent by a direct POST | Rejected by validation; any stored value escaped on output | T-B2B-41 |
| AC-B2B-22 | Logo attachment file path changed to a stream wrapper | Refused | T-B2B-12 |
| AC-B2B-23 | Known CVE in dompdf or php-qrcode | G1 dependency check fails; release blocked | G1 `composer audit`, OSV-Scanner |
| AC-B2B-24 | `link_key`, tax code or phone visible in a log, REST response, page source or support report | Never | T-B2B-28, G2 log redaction test |

## 7. Residual risks

| Id | Risk | Why it stays | Proposed acceptance |
|---|---|---|---|
| RR-B2B-1 | RNOKPP and phone stay in order meta and PDFs after an erase request when the store keeps order data | Accounting retention vs erase right: legal decision | Owner and accountant decide; document in the privacy text |
| RR-B2B-2 | The stamp or signature image is public in the media library | Rule 9 of SECURITY.md requires the media library | UI warning (SR-B2B-18); owner accepts |
| RR-B2B-3 | A buyer enters a valid code of another company | Checksum is not identity; no register lookup in v1.0 | Manager confirms payment by hand; owner accepts |
| RR-B2B-4 | Unknown flaw in dompdf or php-qrcode | Third-party code | Input is escaped text only; G1/G5 dependency controls; owner accepts |
| RR-B2B-5 | Forwarded e-mail or mailbox compromise exposes the PDF | Outside the site | Owner accepts |
| RR-B2B-6 | Admin account compromise changes payee details | Admin is trusted by WordPress | Admin e-mail on change (SR-B2B-20); owner accepts |
| RR-B2B-7 | Signed link works for anyone who has it until expiry | Bearer link by design | Short expiry (proposal 24 h); owner confirms |

## 8. Review record

| Item | Value |
|---|---|
| Approval | Pending: owner or named security reviewer (SECURITY.md §3) |
| Pull request | Pending |
| G0 status | Approved by the owner on 2026-12-14 |
| Spec changes made for this model | Spec §3 (payee section `manage_options` + audit), §4.3 (signed link with expiry), §7.6 (dedicated temporary `chroot`), §9 (invoice folder), §11 |
| Next review | Before v1.x autofill code (§10); when a flow or an endpoint changes |

## 9. Security requirements for phase 2 code

| Id | Requirement | Test | Layer | Gate |
|---|---|---|---|---|
| SR-B2B-01 | Classic checkout validates on the server: strip spaces and dashes; digits only; 8 digits → EDRPOU check, 10 → RNOKPP check; VAT number 12 digits and, for a legal entity, digits 1–7 equal EDRPOU digits 1–7 [S24]; company required when the switch is on. | T-B2B-01 (U, vectors of spec §13), T-B2B-02 (I) | U, I | G1 |
| SR-B2B-02 | Values of business fields are ignored and not stored when the switch is off. | T-B2B-02 | I | G1 |
| SR-B2B-03 | The phone is normalised and checked on the server for billing country UA. The client mask is not a control. | T-B2B-03 (I with JS off; E classic) | I, E | G1 |
| SR-B2B-04 | Block checkout validates every field with `validate_callback` and the location validation hook on the server; a Store API request with invalid values returns 400 with a field error [S7]. | T-B2B-06 | I | G1 |
| SR-B2B-05 | Business data is saved only through `WC_Order` CRUD and works with HPOS on and off; block values are mirrored to canonical keys; module code reads only canonical keys. | T-B2B-09, T-B2B-04 (value on the order after checkout) | I | G1 |
| SR-B2B-06 | Pre-fill reads only the customer meta of the logged-in user. | T-B2B-08 | I | G1 |
| SR-B2B-07 | Checkout errors use fixed texts with no user input. | T-B2B-05 | I | G1 |
| SR-B2B-08 | Invoice and QR amounts come from the stored order total in minor units; currency must be UAH. | T-B2B-07 | U, I | G1 |
| SR-B2B-09 | The invoice template prints only escaped values in text nodes. dompdf runs with remote, PHP and JavaScript off and a `chroot` of a dedicated temporary folder with only the rendered template and validated image copies; the folder is deleted after the render. | T-B2B-11 (HTTP spy = 0 requests), T-B2B-12 | I | G1, G2 |
| SR-B2B-10 | Invoice files are outside the web root when the host allows it; else folder and file names are random (≥ 128 bits), not derived from order data, with `index.php`; no reliance on `.htaccess`; diagnostics probe direct access (SECURITY.md §9 rule 16). | T-B2B-15, T-B2B-16 | I | G1 |
| SR-B2B-11 | Guest download needs a signed link `HMAC-SHA256( order_id \| order_key \| expiry )` with `link_key`, compared with `hash_equals` [S88], expiry 24 h (proposal). Logged-in download needs ownership or `edit_shop_orders`. | T-B2B-23 | I, E | G1, G2 |
| SR-B2B-12 | The download path comes only from meta, resolved with `realpath()` inside the invoice folder, extension `.pdf`, no stream wrapper. | T-B2B-25 | U, I | G1 |
| SR-B2B-13 | Download responses send `application/pdf`, `attachment`, `nosniff`, `private, no-store`, `noindex`. | T-B2B-26 | I | G1 |
| SR-B2B-14 | Failed download checks are rate limited per IP; HTTP 429 after the limit; valid links never blocked. | T-B2B-27 | I | G2 |
| SR-B2B-15 | Invoice numbers are unique under parallel requests and assigned once per order. `invoice_next_number` cannot go below the highest issued number. | T-B2B-13, T-B2B-35 | I | G1 |
| SR-B2B-16 | QR payload: constant prefix per format; typed fields from validated settings and server values; CR, LF and control characters removed; field limits per [S20]; ≤ 475 bytes for 002; no cut of the purpose; no QR for non-UAH. | T-B2B-19, T-B2B-20, T-B2B-22 | U | G1 |
| SR-B2B-17 | The QR content equals the invoice text: CI decodes the rendered QR and compares every field. | T-B2B-21 | I | G1 |
| SR-B2B-18 | Logo and stamp: media library only, PNG or JPEG by content [S103], no SVG, ≤ 1 MB and ≤ 2000 × 2000 px (proposal), re-encoded copy for the PDF; the stamp field shows the "public image" warning. | T-B2B-36, T-B2B-37 | I, E | G1 |
| SR-B2B-19 | Admin actions (regenerate, send, download) need a nonce and `edit_shop_orders`; each writes an order note and a log line with the user id. | T-B2B-38, T-B2B-14 | I | G1 |
| SR-B2B-20 | Payee details (`supplier_name`, `supplier_code`, `supplier_iban`, `supplier_bank`) are in a settings section with `capability` = `manage_options` and `audit` = `true` (MODULE-API.md §6.1). A change logs the user, sends an e-mail to the site admin address, and marks open invoices "outdated" by a snapshot hash. | T-B2B-33 | I | G1 |
| SR-B2B-21 | Every stored business value is escaped by context in the order box, orders list, thank-you page, My Account and e-mails. | T-B2B-41 (E with XSS payload) + PHPCS `EscapeOutput` | E | G1 |
| SR-B2B-22 | The orders list filter and column use the WooCommerce order query; no raw SQL. | T-B2B-39 | I | G1 |
| SR-B2B-23 | E-mail attachment only for allowlisted e-mail ids and the matching `WC_Order`; a build failure sends the e-mail without the attachment and adds an order note. | T-B2B-29, T-B2B-17 | I | G1 |
| SR-B2B-24 | The privacy exporter returns customer meta, canonical order meta and the WooCommerce copies of block values. The eraser removes customer meta, and order data per the store setting. | T-B2B-10, T-B2B-24 | I | G1 |
| SR-B2B-25 | Logs and public hooks carry the order id, never the tax code, VAT number or phone. | T-B2B-28 + G2 log redaction test | I | G2 |
| SR-B2B-26 | The module registers no public route except the download endpoint and makes no outbound request in v1.0. | T-B2B-30, T-B2B-31 (HTTP spy) | I, E | G1 |
| SR-B2B-27 | One PDF build per order; builds run in Action Scheduler when no e-mail waits; a lock per order blocks parallel builds. | T-B2B-17 | I | G1 |
| SR-B2B-28 | dompdf and php-qrcode are pinned, Strauss-prefixed [S29], and use bundled fonts only; the font cache is not in a public folder. | T-B2B-18 + G1 dependency and license checks | I | G1 |
| SR-B2B-29 | `uninstall.php` checks `WP_UNINSTALL_PLUGIN`, deletes options and secrets, keeps order meta, deletes PDFs only on opt-in, never follows symlinks or leaves the invoice folder. | T-B2B-42, T-B2B-43 | I | G1 |
| SR-B2B-30 | An invoice order that goes from on hold to processing gets an order note with the user id. | T-B2B-40 | I | G1 |
| SR-B2B-31 | Settings validation: `supplier_name` ≤ 140, IBAN `UA` + 29 characters + mod-97, `supplier_code` checksum, `invoice_prefix` `[A-Z0-9-]{0,10}`, expanded purpose ≤ 140 characters. | T-B2B-34 | U | G1 |
| SR-B2B-32 | Module settings saves pass the core nonce and capability checks. | T-B2B-32 (reuses T-CORE-02, T-CORE-04 for module `ua-b2b`) | I | G1 |
| SR-B2B-33 | The order key is never written to logs; the signed-link key is never shown. | T-B2B-28 | I | G2 |

## 10. Out of scope: v1.x EDRPOU autofill

Spec §16 adds a public lookup endpoint and outbound calls to Opendatabot or YouScore [S124]. Write version 2 of this model before any code of that feature. Known threats to cover then:

- Public endpoint abuse that spends the shop's provider quota (rate limit per IP and session, checksum first, 30-day cache).
- Provider key leakage (secret field, never in the browser).
- Untrusted provider answer in checkout fields (sanitise, length limits, escape).
- Fixed provider hosts as constants; `wp_safe_remote_get()` [S102].
- New "External services" readme entry and privacy text.
