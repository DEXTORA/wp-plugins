# UA competitor study for DEXTORA modules (checked 2026-12-15)

This study refreshes [ua-wave1-2026-12-14.md](ua-wave1-2026-12-14.md) and [ua-wave2-2026-12-14.md](ua-wave2-2026-12-14.md) with numbers. It covers the planned UA modules, the UA candidates and one new candidate: AI visibility (GEO) for WooCommerce.

Method:

- wordpress.org data comes from the public plugin API on 2026-12-15 [S149]: `query_plugins` (per_page 50, about 190 search terms in English and Ukrainian) and `plugin_information` per slug. Plugin URL = `https://wordpress.org/plugins/<slug>/`.
- "Threads" = `support_threads_resolved / support_threads` from the API (last two months).
- "HPOS" and "Blocks" (Cart and Checkout blocks) = "yes" only when the plugin readme or changelog says so. "n/s" = not stated.
- "Model": "free" = no paid version stated; "freemium" = a paid Pro or Premium version is stated; "SaaS" = the plugin needs a paid external account for some functions.
- Paid and off-directory data comes from vendor pages, GitHub and CodeCanyon [S150]–[S164]. AI visibility data comes from vendor changelogs [S165]–[S171]. "not public" = the page shows no price or date.
- Installs on wordpress.org are bands (0, 10, 20 … 1,000, 2,000 …). "0" means fewer than 10.

Gap types: **nothing exists**, **only paid**, **outdated**, **weak free** (free plugins exist but have fewer than about 100 installs or miss key functions), **strong free** (a maintained free plugin with users covers the need).
Competition strength: 1 = no real competitor, 5 = a strong free plugin with many users covers the need.

## Summary

| Module | Best competitor | Its installs | Last update | Gap type | Score |
|---|---|---|---|---|---|
| B2B invoices (EDRPOU, NBU QR) | morkva IBAN Gateway (NBU QR only, no invoice PDF, no EDRPOU fields) | 0 | 2026-12-14 | Nothing exists (UA invoice + EDRPOU); weak free (NBU QR) | 2 |
| WayForPay | CatCode Card Payments with WayForPay | 30 | 2026-12-12 | Weak free; official plugin outdated (GitHub only) | 2 |
| Installments (PrivatBank, mono, A-Bank) | CatCode Instalments (all 3 banks, HPOS + Blocks; paid version 990 UAH/yr) | 0 | 2026-12-10 | Weak free; paid exists | 2 |
| Delivery: Nova Poshta | morkva UA Shipping (free TTN) | 1,000 | 2026-12-10 | Strong free | 4 |
| Delivery: Rozetka Delivery | SmartyParcel (labels + COD, SaaS, no Checkout block); CatCode "Rozetka Delivery & Justin" 990 UAH/yr | 7,000 | 2026-11-13 | Only paid / SaaS; weak free | 3 |
| Delivery: Meest | Meest for WooCommerce (official) | 100 | 2026-01-23 | Outdated | 2 |
| Assistant (AI chat connector) | AI Engine | 90,000 | 2026-12-12 | Strong free (global); nothing UA-specific | 4 |
| IBAN auto-confirm | CatCode IBAN Smart Invoice "Pro" add-on | 0 (free base) | 2026-12-12 | Only paid | 2 |
| CRM bridge (SalesDrive, LP-CRM, KeyCRM, Binotel, Ringostat) | Official free plugins off wordpress.org: SalesDrive (cabinet download), KeyCRM (GitLab v1.0.24, 2026-02-24); paid morkva and CatCode | n/a | 2026-02-24 (KeyCRM) | Official free off-directory (SalesDrive, KeyCRM); nothing exists (LP-CRM, Binotel, Ringostat) | 3 |
| PRRO (Checkbox, Vchasno) | morkva Checkbox Integration (Checkbox's own wiki recommends it; Pro 1,799 UAH/yr) | 400 | 2026-12-14 | Freemium leader; weak free multi-provider | 3 |
| Dilovod | morkva Dilovod Integration, 1,799 UAH/yr | n/a (paid) | 2026-12-08 (v2.0.10) | Only paid | 2 |
| NBU pricing | FOX Currency Switcher (generic, NBU source not stated) | 50,000 | 2026-12-10 | Nothing UA-specific; strong generic free | 3 |
| E-signature (Dubidoc, Vchasno EDO) | none | — | — | Nothing exists | 1 |
| Kasta | CatCode Market Feeds Pro (Kasta in Pro), 890 UAH/yr | n/a (paid) | 2026-12-03 (v1.6.0) | Only paid | 2 |
| OLX.ua | WP Desk "OLX WooCommerce" ($79/yr, covers Ukraine); Tidelist (free) | n/a / 0 | 2026-12-07 / 2026-11-04 | Only paid; weak free | 3 |
| SMS / Viber / Telegram notify | WSMS (WP SMS) (TurboSMS in a list of 260+ gateways) | 7,000 | 2026-12-09 | Weak free for UA gateways; strong free for Telegram only | 3 |
| Marketplace feeds (Rozetka, Prom, Epicentr, Hotline, Price.ua, Allo) | morkva UA Marketplaces (Rozetka + Prom) | 100 | 2026-12-14 | Freemium; weak free for Epicentr, Hotline, Price.ua; nothing for Allo | 3 |
| Plata by mono | morkva Plata by Mono | 600 | 2026-12-14 | Freemium (installments in Pro); official outdated | 3 |
| Flitt / Portmone | Flitt (official, wp.org); Portmone (official, GitHub only) | 200 / n/a | 2026-09-01 / 2026-08-27 | Weak free (Flitt); official off-directory (Portmone) | 3 |
| BAS / 1C CommerceML | Data Exchange for WooCommerce and 1C | 1,000 | 2026-06-27 | Strong free (Russian-language) | 4 |
| AI visibility (GEO) for WooCommerce | Yoast SEO (llms.txt free); Website LLMs.txt | 10,000,000 / 50,000 | 2026-12-14 / 2026-12-01 | Strong free for llms.txt and crawler rules; only paid for AI-referred orders; nothing for host 403/429 checks | 4 |

## Paid and off-directory offers (vendor pages, 2026-12-15)

Prices are per year for one site unless marked. "Version / date" is the vendor changelog entry.

**morkva** ([shop](https://morkva.co.ua/shop/)) [S150]: 1 domain, updates and support for 1 year.

| Product | Price (UAH) | Version / date | HPOS / Blocks on the page |
|---|---|---|---|
| UA Shipping Pro (NP, Ukrposhta, Rozetka; no Meest on the page) | 1,999 /yr | 1.17.6, 2026-12-10 | yes / yes |
| Multi-FOP add-on for UA Shipping Pro | 9,500 one-time | not public | n/s |
| Checkbox Pro | 1,799 /yr | 3.2.3, 2026-12-14 | yes (2.5.0) / n/s |
| Vchasno Kasa | free (links to wp.org) | 1.0.7 | yes (0.8.0) / n/s |
| Plata by Mono Extended Pro | 999 /yr | 1.20.1, 2026-12-03 | n/s |
| LiqPay Extended Pro | 999 /yr | 1.1.19, 2026-12-09 | n/s / yes (0.8) |
| IBAN Pro | 999 /yr | 0.5.1, 2026-11-23 | yes / yes |
| UA Marketplaces Pro | 1,799 /yr | 2.0.1 (last dated entry 1.5.34, 2026-10-02) | n/s |
| Dilovod Integration | 1,799 /yr | 2.0.10, 2026-12-08 | yes (1.8.0) / n/s |
| Sales Drive Extended Pro | 1,799 /yr | 1.2.11 (last dated entry 1.2.10, 2026-10-29) | n/s |
| KeyCRM Extended Pro | 1,799 /yr | 2.3.9 (last dated entry 2.3.7, 2026-09-24) | yes / n/s |
| All Access (15 plugins) | 4,299 /yr | — | — |

morkva sells no TurboSMS or installments product (shop and sitemap).

**CatCode** ([modules](https://catcode.com.ua/modules/), [llms.txt](https://catcode.com.ua/llms.txt)) [S151]: annual per-site licence, 7-day trial; Pro functions keep working after the term, only updates and support stop. All Access: 4,990 UAH/yr (657 Pro modules, OpenCart + WooCommerce).

| Module | Price (UAH/yr) | Version / date | HPOS / Blocks |
|---|---|---|---|
| Nova Poshta Premium | 1,590 | 1.4.7, 2026-12-06 | yes / yes |
| Ukrposhta | 890 | 1.3.0, 2026-11-08 | yes / yes (1.2.2) |
| WayForPay | 990 | 1.1.11, 2026-12-12 | yes / yes |
| Instalments (PrivatBank, mono, A-Bank) | 990 | 1.3.1, 2026-12-10 | yes / yes |
| Multi PRRO Connector (Vchasno.Kasa, Checkbox, Є-Чек) | 1,590 | 1.4.0, 2026-12 | yes / n/s |
| Market Feeds (Rozetka/Prom free; Epicentr, Kasta, Google, Meta in Pro) | 890 | 1.6.0, 2026-12-03 | yes / yes |
| IBAN Smart Invoice (+ Monobank auto-match) | 890 | 1.0.6, 2026-11-12 | yes / yes |
| KeyCRM Sync | 990 | 0.2.1, 2026-11-12 | yes / yes |
| SalesDrive Sync | 990 | 0.3.1, 2026-11 | yes / yes |
| Flitt (Fondy) | 990 | 1.2.5, 2026-12-12 | yes / yes |

CatCode prices from llms.txt only (pages not opened) [S151]: Meest 890; Rozetka Delivery & Justin 990; RozetkaPay 990; Portmone 890; Mono Acquiring 990; LiqPay 990; Hutko / PUMB instalments 890; Epicentr price/stock 990; Marketplace waybills (Rozetka/Epicentr) 990; OLX 990; Telegram + Viber/SMS (TurboSMS, Alpha SMS) 990; Form Leads to CRM 990.

**Other vendors**

| Vendor / product | Price | Last update | Notes |
|---|---|---|---|
| UA Checkout ([site](https://ua-checkout.com/)) [S152] | Pro 790 UAH/month per store, 5 days free | wp.org 0.3.0, 2026-11-08 | Hosted checkout; WooCommerce connector free. |
| LimeHippo Pro add-ons | not public (site behind a bot check) | wp.org 0.5.118 / 1.0.2 | Freemius licensing. |
| Zlatnyk, ELEMENTARNO [S149][S152] | free | 2026-12-13 / 2026-11-21 | ELEMENTARNO roadmap: Meest, Portmone, RozetkaPay, Vchasno Kasa, KeyCRM, Rozetka/Prom feeds. |
| WP Desk "OLX WooCommerce" ([page](https://wpdesk.net/products/olx-woocommerce/)) [S153] | $79/yr, 1 site | 2026-12-07 | Covers OLX Ukraine; "Works with WooCommerce 11.0–11.4". |
| WSMS All-in-One (TurboSMS page) [S154] | $59/yr, 1 site | — | TurboSMS integration page links to WSMS. |
| SmartyParcel paid plans | not public (site did not answer) | wp.org 1.24.1, 2026-11-13 | — |
| CodeCanyon [S157] | 0 items | — | Searches: nova poshta, ukrposhta, wayforpay, monobank, privatbank, liqpay, rozetka, prom.ua, keycrm, salesdrive, turbosms, kasta. |
| No-code: ApiX-Drive [S155] | Free 100 actions; Start $19/month (yearly) | — | Binotel, LP-CRM, Kasta connectors. |
| No-code: Albato [S155] | Free 100 transactions; Pro $15/month | — | — |
| KeyCRM native integrations [S156] | $19/month base + $19/month platform integrations + $9 per extra 200 orders | — | — |

**Official service plugins**

| Service | Official plugin | Where | Version / date | HPOS / Blocks |
|---|---|---|---|---|
| WayForPay [S158] | Word-Press-Woocommerce | [GitHub](https://github.com/wayforpay/Word-Press-Woocommerce) | 1.0, last commit 2025-04-15 | no / no (code) |
| Plata by mono | monopay; mono-checkout | wp.org | 3.2.1, 2024-09-24; 1.11.0, 2025-06-02 | n/s (monopay code has a blocks class) |
| PrivatBank installments | none found | — | — | — |
| A-Bank | abank-pay (card payments, not installments) | wp.org | 2.0.0, 2025-12-03 | n/s |
| Flitt | flitt-payment-gateway-for-woocommerce | wp.org | 4.1.9, 2026-09-01 | yes / yes (code declares both) |
| Portmone [S158] | WordPress module | [GitHub](https://github.com/Portmone/WordPress) | last commit 2026-08-27 | yes / yes (code) |
| Nova Post | nova-post-for-woocommerce | wp.org | 2.6.1, 2026-11-09 | n/s |
| Meest | meest-for-woocommerce | wp.org | 1.5.5, 2026-01-23 | yes (code) / n/s |
| Rozetka Delivery | none found | — | — | — |
| Checkbox [S160] | none; [wiki](https://wiki.checkbox.ua/uk/integration/woocommerce) recommends morkva `checkbox` | — | — | — |
| Vchasno.Kasa [S161] | CMS page names no plugin | — | — | — |
| Dilovod [S162] | none; [help](https://help.dilovod.ua/uk/article/integraciya-z-wordpress-woocommerce-1vdsgjo/) says WooCommerce is a "third-party integration" (page updated 2023-07-25) | — | — | — |
| SalesDrive [S159] | own plugin, download in the SalesDrive cabinet | cabinet only | not public | not public |
| KeyCRM [S156] | open-source plugin | [GitLab](https://gitlab.com/GetBetter/keycrm-public/shopping-cart-plugins/woocommerce) | 1.0.24, last commit 2026-02-24; help: tested WP 6.7.2–6.8.2, WC 9.5.1–10.0.2 | yes (code) / n/s |
| LP-CRM, Binotel, Ringostat [S164] | none found | — | — | — |
| TurboSMS [S163] | none; links to WSMS | — | — | — |
| AlphaSMS [S163] | own plugin (zip) | [page](https://alphasms.ua/integration/e-commerce-cms/woo-commerce/) | 1.2, page updated 2026-11-16 | n/s |
| SMS Club [S163] | sends users to third-party SB SMS Sender; old wp.org plugin 4.8 (2021) | — | — | — |
| Kasta, Dubidoc, Vchasno EDO, Price.ua, Allo, Epicentr | none found | — | — | — |


## 1. B2B invoices: EDRPOU / IPN fields, UA invoice (рахунок) PDF, NBU payment QR

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Notes |
|---|---|---|---|---|---|---|---|---|---|
| [mrkv-iban-gateway-for-woocommerce](https://wordpress.org/plugins/mrkv-iban-gateway-for-woocommerce/) | Ihor Kit (morkva) | 0 | none | 2026-12-14 | 7.2 | 0/0 | Freemium | yes / yes | Added 2026-11-11. NBU QR, bank buttons. Free: one account. Pro: buyer name in purpose, any status, instructions, customer email, shortcode. No invoice PDF, no EDRPOU fields. |
| [catcode-iban-smart-invoice](https://wordpress.org/plugins/catcode-iban-smart-invoice/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | Freemium | yes / yes | QR + Monobank/Privat24 buttons on the thank-you page. |
| [limehippo-ua-payments](https://wordpress.org/plugins/limehippo-ua-payments/) | LimeHippo | 0 | none | 2026-12-02 | 7.1.5 | 0/0 | Freemium | n/s / yes | IBAN transfer with QR, manual reconciliation. |
| [elementarno-ukraine-for-woocommerce](https://wordpress.org/plugins/elementarno-ukraine-for-woocommerce/) | Mykhailo Brych | 20 | none | 2026-11-21 | 7.1.5 | 1/1 | Free | yes / yes | All-in-one UA bundle. |
| [woocommerce-pdf-invoices-packing-slips](https://wordpress.org/plugins/woocommerce-pdf-invoices-packing-slips/) | WP Overnight | 300,000 | 100% (1,867) | 2026-11-25 | 7.2 | 21/30 | Freemium | — | Generic invoice PDF. No UA requisites, no NBU QR. |
| [wc-qr-payment](https://wordpress.org/plugins/wc-qr-payment/) | WebBaker | 400 | 100% (1) | 2026-05-21 | 7.0.9 | 0/0 | Free | n/s | Bank-transfer QR (not UA-specific per readme). |

Country analogues for scale: [wpify-woo](https://wordpress.org/plugins/wpify-woo/) (CZ/SK CRN/VAT + QR) 5,000 installs, 98% (50); [jim-soft-swiss-qr-invoice](https://wordpress.org/plugins/jim-soft-swiss-qr-invoice/) 500; [wc-bacs-paybysquare](https://wordpress.org/plugins/wc-bacs-paybysquare/) 500.
Search terms "ЄДРПОУ", "edrpou", "ІПН", "рахунок на оплату", "рахунок-фактура": no plugin with EDRPOU fields or a UA invoice PDF.

Paid or off-directory: none found (morkva and CatCode sell only the IBAN/QR gateways; CodeCanyon 0 items).
**Verdict:** nothing exists for a UA invoice PDF with EDRPOU and NBU QR. NBU QR alone exists in two new freemium gateways with 0 installs. **Score 2:** new competitors in the QR part, none in the invoice part; the CZ/SK analogue shows demand (5,000 installs).

## 2. WayForPay

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Notes |
|---|---|---|---|---|---|---|---|---|---|
| [catcode-card-payments-with-wayforpay-for-woocommerce](https://wordpress.org/plugins/catcode-card-payments-with-wayforpay-for-woocommerce/) | CatCode | 30 | 100% (1) | 2026-12-12 | 7.2 | 1/1 | Free on wp.org (CatCode sells Premium for other plugins) | yes / yes | Added 2026-08-23, v1.0.8. |
| [zlatnyk](https://wordpress.org/plugins/zlatnyk/) | maksymkotenko | 0 | none | 2026-12-13 | 7.2 | 0/0 | Free | yes / yes | LiqPay, monobank, WayForPay, Flitt in one. Added 2026-11-30, v0.1.2. |
| [justy-pay](https://wordpress.org/plugins/justy-pay/) | JUSTY | 0 | none | 2026-11-30 | 7.1.5 | 0/0 | Freemium (add-on on justy-pay.pro) | yes / yes | LiqPay, WayForPay, Stripe. Added 2026-11-30. |
| [ua-checkout](https://wordpress.org/plugins/ua-checkout/) | allidevelop | 0 | 100% (1) | 2026-11-08 | 7.1.5 | 0/0 | SaaS (Pro plan) | n/s | Full external checkout; WayForPay is one of 13 payment providers. |
| Official `wayforpay/Word-Press-Woocommerce` (GitHub only) | WayForPay | n/a | n/a | see vendor data | n/a | n/a | Free | No [S110a] | Not in the wordpress.org directory. |

Paid: CatCode WayForPay 990 UAH/yr [S151]. CodeCanyon: 0 items [S157].
**Verdict:** weak free. Three new wp.org plugins (0–30 installs) appeared in Aug–Nov 2026. The official plugin (v1.0, last commit 2025-04-15) stays outside the directory with no HPOS or Blocks. **Score 2.**

## 3. Installments (PrivatBank "Оплата частинами", monobank "Покупка частинами", A-Bank)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Notes |
|---|---|---|---|---|---|---|---|---|---|
| [catcode-instalments-for-woocommerce](https://wordpress.org/plugins/catcode-instalments-for-woocommerce/) | CatCode | 0 | none | 2026-12-10 | 7.2 | 0/0 | Free (no paid version stated in the readme) | yes / yes | Added 2026-11-16, v1.3.1. All 3 banks, PrivatBank test mode, monobank sandbox, signature checks, auto "handover" confirmation by status. |
| [toloka-monobank](https://wordpress.org/plugins/toloka-monobank/) | bulhakov | 0 | none | 2026-10-12 | 7.1.5 | 0/0 | Free ("no paid version") | n/s / yes | monobank only. |
| [limehippo-ua-payments](https://wordpress.org/plugins/limehippo-ua-payments/) | LimeHippo | 0 | none | 2026-12-02 | 7.1.5 | 0/0 | Freemium | n/s / yes | Installments in the paid Pro add-on [S110a]. |
| [mrkv-monobank-extended](https://wordpress.org/plugins/mrkv-monobank-extended/) | Ihor Kit (morkva) | 600 | 92% (11) | 2026-12-14 | 7.2 | 1/1 | Freemium | yes / yes | Readme: "Оплата частинами (як окремий метод оплати)" is in the Pro version. |
| [ua-checkout](https://wordpress.org/plugins/ua-checkout/) | allidevelop | 0 | 100% (1) | 2026-11-08 | 7.1.5 | 0/0 | SaaS | n/s | mono and PrivatBank installments, A-Bank and PUMB through Tranzzo. |
| [woo-installments](https://wordpress.org/plugins/woo-installments/) | Fahad Mahmood | 10 | 100% (2) | 2026-11-25 | 7.1.5 | 0/0 | Freemium | n/s | Generic deposit split, not a bank product. |

Paid: CatCode Instalments 990 UAH/yr (the wp.org readme does not state the free/paid split) [S151]. morkva: installments only inside Plata by Mono Pro (999 UAH/yr). No official PrivatBank plugin found.
**Verdict:** weak free. The registry said "nothing established"; this is still true by installs, but CatCode now ships the full 3-bank set on wp.org with HPOS and Blocks. **Score 2:** feature parity exists, users do not yet.

## 4. Delivery: Nova Poshta, Rozetka Delivery, Meest

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Carriers / notes |
|---|---|---|---|---|---|---|---|---|---|
| [wc-ukr-shipping](https://wordpress.org/plugins/wc-ukr-shipping/) (SmartyParcel) | kirillbdev | 7,000 | 92% (56) | 2026-11-13 | 7.1.5 | 0/0 | SaaS: bulk labels and live rates on paid plans | yes / **no** (FAQ: "doesn't support checkout blocks") | NP, Nova Post, Ukrposhta, **Rozetka Delivery, Meest**, Nova Global + EU carriers. FAQ: COD for NP, Ukrposhta, Meest and Rozetka Delivery. Needs a SmartyParcel account. |
| [morkva-ua-shipping](https://wordpress.org/plugins/morkva-ua-shipping/) | Ihor Kit (morkva) | 1,000 | 98% (29) | 2026-12-10 | 7.1.5 | 1/1 | Freemium | yes / yes | NP, Ukrposhta, Rozetka Delivery (branch selection only), Nova Global. Pro: NP COD labels, auto labels, price by weight, label email, Ukrposhta international. |
| [nova-post-for-woocommerce](https://wordpress.org/plugins/nova-post-for-woocommerce/) | Nova Post (official) | 200 | none | 2026-11-09 | 7.1.5 | 1/3 | Free | n/s / n/s | Added 2025-10-28, v2.6.1. |
| [meest-for-woocommerce](https://wordpress.org/plugins/meest-for-woocommerce/) | Meest (official) | 100 | 100% (2) | 2026-01-23 | 6.7.12 | 0/0 | Free | n/s / n/s | No update for 11 months. |
| [limehippo-ua-shipping](https://wordpress.org/plugins/limehippo-ua-shipping/) | LimeHippo | 0 | none | 2026-11-21 | 7.1.5 | 0/0 | Freemium (Pro via Freemius) | n/s / yes | NP, Ukrposhta, **Meest, Rozetka Delivery** shipments + Checkbox/Vchasno receipts. Pro: import of existing shipments, partial returns, automation. |
| [catcode-delivery-with-nova-poshta-for-woocommerce](https://wordpress.org/plugins/catcode-delivery-with-nova-poshta-for-woocommerce/) | CatCode | 40 | none | 2026-12-12 | 7.2 | 0/0 | Freemium ("Nova Poshta Premium" adds COD) | n/s / yes | NP only. |
| [elementarno-ukraine-for-woocommerce](https://wordpress.org/plugins/elementarno-ukraine-for-woocommerce/) | Mykhailo Brych | 20 | none | 2026-11-21 | 7.1.5 | 1/1 | Free | yes / yes | Bundle incl. NP. |
| [ua-checkout](https://wordpress.org/plugins/ua-checkout/) | allidevelop | 0 | 100% (1) | 2026-11-08 | 7.1.5 | 0/0 | SaaS | n/s | NP + Ukrposhta in an external checkout. |
| Old NP plugins: [wc-nova-poshta-for-shop](https://wordpress.org/plugins/wc-nova-poshta-for-shop/) 10 (2026-09-25), [integrate-np-shipping](https://wordpress.org/plugins/integrate-np-shipping/) 10 (2019), [nova-poshta-declarations](https://wordpress.org/plugins/nova-poshta-declarations/) 10 (2017), [woo-nova-poshta-shipping](https://wordpress.org/plugins/woo-nova-poshta-shipping/) 0 (2019) | — | — | — | — | — | — | — | — | Abandoned. |

**Verdict:**

- Nova Poshta: strong free (morkva free TTN, HPOS + Blocks, 1,000 installs). **Score 4.**
- Rozetka Delivery: the registry said "waybills: nothing exists". This is no longer true. SmartyParcel (7,000 installs) lists Rozetka Delivery labels and COD, but through a paid SaaS account and without Checkout block support. LimeHippo (0 installs) also creates Rozetka Delivery shipments. **Score 3.**
- Meest: official plugin last updated 2026-01-23, tested to WP 6.7.12 (its code declares HPOS). SmartyParcel (SaaS), LimeHippo (0) and CatCode Meest (890 UAH/yr) also cover it. **Score 2.**
- Paid: morkva UA Shipping Pro 1,999 UAH/yr [S150]; CatCode Nova Poshta Premium 1,590 UAH/yr; CatCode Rozetka Delivery & Justin 990 UAH/yr [S151]. CodeCanyon: 0 items [S157].

## 5. Assistant (AI chat connector)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | Notes |
|---|---|---|---|---|---|---|---|---|
| [ai-engine](https://wordpress.org/plugins/ai-engine/) | Jordy Meow | 90,000 | 98% (894) | 2026-12-12 | 7.2 | 19/19 | Freemium | Chatbot, MCP server; own API keys. |
| [tidio-live-chat](https://wordpress.org/plugins/tidio-live-chat/) | Tidio | 70,000 | 96% (395) | 2026-12-02 | 7.2 | 1/1 | SaaS | Live chat + AI chatbots. |
| [smartsupp-live-chat](https://wordpress.org/plugins/smartsupp-live-chat/) | Smartsupp | 20,000 | 94% (131) | 2026-12-14 | 7.2 | 0/0 | SaaS | "AI shopping assistant". |
| [chatway-live-chat](https://wordpress.org/plugins/chatway-live-chat/) | Chatway | 20,000 | 100% (785) | 2026-12-10 | 7.2 | 12/12 | SaaS | AI chatbot agent, MCP. |
| [hyve-lite](https://wordpress.org/plugins/hyve-lite/) | Themeisle | 7,000 | 88% (7) | 2026-12-09 | 7.2 | 0/0 | Freemium | Trained on posts and products. |
| [geeky-bot](https://wordpress.org/plugins/geeky-bot/) | GeekyBot | 6,000 | 100% (4) | 2026-12-11 | 7.2 | 0/1 | Freemium | WooCommerce product Q&A. |
| [mxchat-basic](https://wordpress.org/plugins/mxchat-basic/) | MxChat | 2,000 | 100% (31) | 2026-12-14 | 7.2 | 7/10 | Freemium | — |
| [woowbot-woocommerce-chatbot](https://wordpress.org/plugins/woowbot-woocommerce-chatbot/) | QuantumCloud | 800 | 96% (19) | 2026-12-09 | 7.1.5 | 1/1 | Freemium | Adds to cart in chat. |
| [storeagent-ai-for-woocommerce](https://wordpress.org/plugins/storeagent-ai-for-woocommerce/) | Josh Kohlbach | 700 | 100% (5) | 2026-11-12 | 7.1.5 | 1/1 | Freemium | WooCommerce agent + MCP. |

No Ukrainian-language AI chat plugin found (searches in Ukrainian: 0 results).
**Verdict:** strong free and SaaS offers exist globally; nothing UA-specific (UA CRM, Nova Poshta tracking in chat). The module is a connector for DEXTORA's own service, so the plugin competes on the service, not on the plugin. **Score 4.**

## 6. IBAN payment with automatic confirmation

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Auto-confirm |
|---|---|---|---|---|---|---|---|---|---|
| [catcode-iban-smart-invoice](https://wordpress.org/plugins/catcode-iban-smart-invoice/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | Freemium | yes / yes | Only in the separate "IBAN Smart Invoice — Pro" add-on (Monobank Personal API webhook + automatic matching). |
| [mrkv-iban-gateway-for-woocommerce](https://wordpress.org/plugins/mrkv-iban-gateway-for-woocommerce/) | morkva | 0 | none | 2026-12-14 | 7.2 | 0/0 | Freemium | yes / yes | No (manual "On hold" → status; Pro list has no auto-match). |
| [limehippo-ua-payments](https://wordpress.org/plugins/limehippo-ua-payments/) | LimeHippo | 0 | none | 2026-12-02 | 7.1.5 | 0/0 | Freemium | n/s / yes | No (manual). |
| [zirkel-iban-for-woocommerce](https://wordpress.org/plugins/zirkel-iban-for-woocommerce/) | zirkel.design | 0 | none | 2026-12-13 | 7.2 | 0/0 | Free | — | Stripe virtual IBAN (not UA banks). |
| GitHub `908Inc/iban-woo` (Opendatabot) | 908Inc | n/a | n/a | 2026-09-30 [S110b] | n/a | n/a | Needs paid Opendatabot keys | n/s | Yes, through Opendatabot Autoclient. |

Paid: CatCode IBAN Smart Invoice Pro 890 UAH/yr (Monobank auto-match) [S151]; morkva IBAN Pro 999 UAH/yr (no auto-match in its feature list) [S150].
**Verdict:** only paid. **Score 2.**

## 7. CRM bridge (SalesDrive, LP-CRM, KeyCRM, Binotel, Ringostat)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Scope |
|---|---|---|---|---|---|---|---|---|---|
| [catcode-form-leads-to-crm](https://wordpress.org/plugins/catcode-form-leads-to-crm/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | Free | n/s | **Form leads** to KeyCRM, **SalesDrive** (`POST /handler/`), NetHunt, KeepinCRM, Telegram. Added 2026-11-10. Not WooCommerce orders. |
| [catcode-order-sync-with-keycrm-for-woocommerce](https://wordpress.org/plugins/catcode-order-sync-with-keycrm-for-woocommerce/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | Free | yes / yes | Orders → KeyCRM. |
| [oleksa-sync-for-keycrm](https://wordpress.org/plugins/oleksa-sync-for-keycrm/) | Oleksandr Mykhailenko | 0 | none | 2026-10-20 | 7.1.5 | 0/0 | Free ("no paid version") | yes / yes | Two-way: products, stock, orders. |
| [synchronization-status-keycrm](https://wordpress.org/plugins/synchronization-status-keycrm/) | Stepan WP | 10 | 100% (1) | 2026-08-15 | 7.1.5 | 0/0 | Free | n/s | Status sync only. |
| [stiv-stock-sync-for-keycrm](https://wordpress.org/plugins/stiv-stock-sync-for-keycrm/) | Stepan WP | 0 | none | 2026-08-15 | 7.1.5 | 0/1 | Free | n/s | Stock only. |
| [anycrm-for-woocommerce](https://wordpress.org/plugins/anycrm-for-woocommerce/) | kvlkstudio | 0 | none | 2026-11-25 | 7.2 | 0/0 | Free | yes / yes | Orders → anyCRM (UA CRM). |
| [ua-checkout](https://wordpress.org/plugins/ua-checkout/) | allidevelop | 0 | 100% (1) | 2026-11-08 | 7.1.5 | 0/0 | SaaS | n/s | KeyCRM, SalesDrive from its external checkout. |
| [woo-retailcrm](https://wordpress.org/plugins/woo-retailcrm/) (Simla.com) | Simla.com | 400 | 60% (2) | 2026-11-30 | 7.1.5 | 0/0 | SaaS | yes (4.7.0) / n/s | RetailCRM, not a UA CRM. |

LP-CRM, Binotel, Ringostat, Phonet: 0 wordpress.org results (only [domopage](https://wordpress.org/plugins/domopage/) mentions LP-CRM, 0 installs).
Off-directory: SalesDrive gives its own WordPress plugin in the SalesDrive cabinet (version not public) [S159]. KeyCRM has an official open-source plugin on GitLab (1.0.24, 2026-02-24, HPOS in code) [S156]. Paid: morkva Sales Drive Extended Pro and KeyCRM Extended Pro (1,799 UAH/yr each); CatCode SalesDrive Sync and KeyCRM Sync (990 UAH/yr each).
**Verdict:** the registry said "nothing exists" for SalesDrive. This is wrong: SalesDrive and KeyCRM have free official plugins outside wordpress.org, and two vendors sell paid ones. LP-CRM, Binotel and Ringostat still have nothing (only ApiX-Drive / Albato [S155]). **Score 3** for SalesDrive and KeyCRM, **1** for LP-CRM, Binotel, Ringostat.

## 8. PRRO (Checkbox, Vchasno.Kasa)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks | Notes |
|---|---|---|---|---|---|---|---|---|---|
| [checkbox](https://wordpress.org/plugins/checkbox/) | morkva | 400 | 96% (12) | 2026-12-14 | 7.2 | 0/0 | Freemium | yes / n/a | FAQ: UKTZED codes and the Ukrainian name attribute are in the paid version. |
| [mrkv-vchasno-kasa](https://wordpress.org/plugins/mrkv-vchasno-kasa/) | morkva | 100 | 88% (5) | 2026-12-14 | 7.2 | 0/0 | Freemium | yes / n/a | Some functions need morkva Pro plugins (Plata by Mono PRO, LiqPay PRO, UA Shipping PRO). |
| [catcode-prro-connector](https://wordpress.org/plugins/catcode-prro-connector/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | Freemium | yes / n/a | Checkbox, Vchasno.Kasa, **Є-Чек** (Open API 2.0, since 1.3.0). Free readme lists "UKTZED code per product". Pro edition adds refund receipts and more. |
| [limehippo-ua-shipping](https://wordpress.org/plugins/limehippo-ua-shipping/) | LimeHippo | 0 | none | 2026-11-21 | 7.1.5 | 0/0 | Freemium | n/s | Checkbox + Vchasno.Kasa receipts inside the delivery plugin. |
| [elementarno-ukraine-for-woocommerce](https://wordpress.org/plugins/elementarno-ukraine-for-woocommerce/) | Mykhailo Brych | 20 | none | 2026-11-21 | 7.1.5 | 1/1 | Free | yes | Bundle. |

Paid: morkva Checkbox Pro 1,799 UAH/yr [S150]; CatCode Multi PRRO Connector 1,590 UAH/yr [S151]. Checkbox's own wiki recommends the morkva plugin [S160].
**Verdict:** freemium leader (400 installs, UKTZED paid) with the service's endorsement; a free multi-provider plugin that lists UKTZED per product now exists (CatCode, 0 installs). **Score 3.**

## 9. Dilovod

wordpress.org: 0 plugins for "dilovod" and "діловод". Paid: morkva Dilovod Integration, 1,799 UAH/yr, 2.0.10 (2026-12-08), HPOS since 1.8.0 [S150]. Dilovod's help page calls WooCommerce a "third-party integration" [S162].
**Verdict:** only paid (one vendor). **Score 2.**

## 10. NBU pricing (store in USD/EUR, sell in UAH by the NBU rate + margin)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | NBU source |
|---|---|---|---|---|---|---|---|---|
| [woocommerce-currency-switcher](https://wordpress.org/plugins/woocommerce-currency-switcher/) (FOX) | PluginUs.NET | 50,000 | 88% (250) | 2026-12-10 | 7.2 | 0/1 | Freemium | n/s ("more than 7 aggregators") |
| [woo-multi-currency](https://wordpress.org/plugins/woo-multi-currency/) (CURCY) | VillaTheme | 20,000 | 86% (227) | 2026-12-04 | 7.1.5 | 0/4 | Freemium | n/s |
| [woocommerce-product-price-based-on-countries](https://wordpress.org/plugins/woocommerce-product-price-based-on-countries/) | Oscar Gare | 20,000 | 96% (264) | 2026-12-01 | 7.1.5 | 8/8 | Freemium | n/s |
| [yaycurrency](https://wordpress.org/plugins/yaycurrency/) | YayCommerce | 7,000 | 96% (114) | 2026-12-09 | 7.2 | 1/1 | Freemium | n/s |
| [exchange-rates](https://wordpress.org/plugins/exchange-rates/) | falselight | 800 | 84% (10) | 2026-12-10 | 7.2 | 0/0 | Free | **Yes** (NBU, PrivatBank, monobank, Minfin) — display widgets only, not WooCommerce prices |
| [premmerce-woocommerce-multi-currency](https://wordpress.org/plugins/premmerce-woocommerce-multi-currency/) | Premmerce (UA) | 200 | 60% (2) | 2026-12-06 | 7.2 | 0/0 | Freemium | n/s |
| [exchange-rate-privatbank](https://wordpress.org/plugins/exchange-rate-privatbank/) | Maksym Marko | 10 | none | 2026-08-15 | 7.1.5 | 0/0 | Free | PrivatBank rate block only |

**Verdict:** nothing UA-specific; generic multi-currency switchers are strong but show converted prices for display and do not state an NBU source. **Score 3.**

## 11. E-signature (Dubidoc, Vchasno EDO)

wordpress.org searches "dubidoc", "vchasno edo", "Вчасно ЕДО", "електронний підпис", "кеп", "diia", "eusign", "електронний документообіг": 0 relevant plugins.
**Verdict:** nothing exists. **Score 1.**

## 12. Kasta

wordpress.org searches "kasta", "Kasta маркетплейс": 0 plugins. Paid: CatCode Market Feeds Pro includes Kasta (890 UAH/yr) [S151]. Also ApiX-Drive and Horoshop's native integration [S110b]. No official plugin; Kasta Hub gives an API token.
**Verdict:** only paid. **Score 2.**

## 13. OLX.ua

| Plugin | Author | Installs | Updated | Tested | Model | Notes |
|---|---|---|---|---|---|---|
| [tidelist](https://wordpress.org/plugins/tidelist/) | Hawk Minds | 0 | 2026-11-04 | 7.1.5 | Free | v0.1.0. OLX channel for Bulgaria, Poland, Romania, Portugal, **Ukraine**, Kazakhstan. Merchant registers an own OLX developer app. Dry-run by default. |
| [presencefactor-product-sync-for-woocommerce](https://wordpress.org/plugins/presencefactor-product-sync-for-woocommerce/) | Factory Direct | 0 | 2026-08-06 | 7.0.9 | Free | OLX.bg only. |
| [desperado-house-product-sync-for-pik](https://wordpress.org/plugins/desperado-house-product-sync-for-pik/) | desperadohouse | 0 | 2026-10-14 | 7.1.5 | Free | olx.ba only. |

Paid: WP Desk "OLX WooCommerce" $79/yr (covers Ukraine, updated 2026-12-07) [S153]; CatCode OLX 990 UAH/yr [S151].
**Verdict:** the registry said "nothing exists for UA". This is wrong: two paid plugins and one free plugin (Tidelist, 0 installs, v0.1.0) cover OLX.ua. **Score 3.**

## 14. SMS / Viber / Telegram notifications (TurboSMS, AlphaSMS, SMSClub)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | UA gateways |
|---|---|---|---|---|---|---|---|---|
| [wp-sms](https://wordpress.org/plugins/wp-sms/) (WSMS) | VeronaLabs | 7,000 | 82% (107) | 2026-12-09 | 7.2 | 1/2 | Freemium | TurboSMS in a list of 260+ (free/Pro split unverified, S110b) |
| [notification-for-telegram](https://wordpress.org/plugins/notification-for-telegram/) | rainafarai | 4,000 | 98% (72) | 2026-11-12 | 7.1.5 | 1/1 | Free | Telegram (store owner) |
| [telsender](https://wordpress.org/plugins/telsender/) | pechenki | 5,000 | 100% (13) | 2026-01-29 | 6.9.12 | 0/0 | Free | Telegram (CF7, Woo) |
| [woosms-sms-module-for-woocommerce](https://wordpress.org/plugins/woosms-sms-module-for-woocommerce/) (BulkGate) | BulkGate | 1,000 | 82% (12) | 2026-11-30 | 7.2 | 0/0 | SaaS (own gateway) | SMS + Viber, not UA providers |
| [woocommerce-apg-sms-notifications](https://wordpress.org/plugins/woocommerce-apg-sms-notifications/) | Art Project Group | 300 | 96% (23) | 2026-12-06 | 7.2 | 0/0 | Free | n/s for UA |
| [smsfly](https://wordpress.org/plugins/smsfly/) | SMS-Fly (UA) | 80 | none | **2024-07-03** | 6.5.15 | 0/0 | Free | SMS-Fly |
| [yespo-cdp](https://wordpress.org/plugins/yespo-cdp/) (Yespo, ex eSputnik) | Yespo | 30 | none | 2026-10-05 | 7.1.5 | 0/0 | SaaS | Email/SMS/Viber CDP |
| [elementarno-ukraine-for-woocommerce](https://wordpress.org/plugins/elementarno-ukraine-for-woocommerce/) | Mykhailo Brych | 20 | none | 2026-11-21 | 7.1.5 | 1/1 | Free | TurboSMS SMS/Viber + Telegram |
| [catcode-order-notifications-with-telegram-for-woocommerce](https://wordpress.org/plugins/catcode-order-notifications-with-telegram-for-woocommerce/) | CatCode | 20 | none | 2026-12-12 | 7.1.5 | 0/0 | Freemium | Telegram |
| [sms-club-messages](https://wordpress.org/plugins/sms-club-messages/) (official) | Sms Club | 10 | none | **2021-10-02** | 5.8.20 | 0/0 | Free | SMSClub, no Woo events |
| [sb-sms-sender](https://wordpress.org/plugins/sb-sms-sender/) | Max Shostak | 20 | 60% (2) | 2021-06-21 | 5.7.22 | 0/0 | Free | SMSClub |

Off-directory: AlphaSMS has its own plugin (1.2, page updated 2026-11-16) [S163]. TurboSMS points to WSMS (All-in-One $59/yr) [S154]. Paid: CatCode Telegram + Viber/SMS (TurboSMS, Alpha SMS) 990 UAH/yr [S151].
**Verdict:** weak free for UA SMS/Viber gateways (stale or off-directory official plugins, bundles with 0–20 installs); strong free for Telegram admin alerts. **Score 3.**

## 15. Marketplace feeds (Rozetka, Prom, Epicentr, Hotline, Price.ua, Allo)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | Targets / notes |
|---|---|---|---|---|---|---|---|---|
| [ua-marketplace](https://wordpress.org/plugins/ua-marketplace/) | morkva | 100 | 86% (12) | 2026-12-14 | 7.2 | 0/0 | Freemium | Rozetka + Prom. Free: daily update, regular price. Pro: hourly / 4 h / 12 h, sale price, per-product Rozetka category, two languages. HPOS yes. |
| [yml-for-yandex-market](https://wordpress.org/plugins/yml-for-yandex-market/) | icopydoc | 10,000 | 96% (72) | 2026-12-11 | 7.1.5 | 1/1 | Freemium | Generic YML ("and not only"). |
| [market-exporter](https://wordpress.org/plugins/market-exporter/) | Anton Vanyukov | 1,000 | 96% (45) | 2025-05-26 | 6.8.13 | 0/0 | Free | Generic YML. Stale. |
| [xml-for-hotline](https://wordpress.org/plugins/xml-for-hotline/) | icopydoc | 100 | 100% (4) | 2024-12-15 | 6.6.12 | 0/0 | Freemium (Pro on icopydoc.ru) | Hotline. Stale. |
| [catcode-market-feeds-for-woocommerce](https://wordpress.org/plugins/catcode-market-feeds-for-woocommerce/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | n/s | Rozetka, Prom; changelog mentions an Epicentr description. |
| [smt-toolkit](https://wordpress.org/plugins/smt-toolkit/) | Serg Moody | 0 | none | 2026-12-14 | 7.2 | 0/0 | Free | 1.8.0: shared YML feed for Oberemo, **Hotline, E-Katalog, Price.ua** with hourly change checks. |
| [factorial2000-catalog-sync](https://wordpress.org/plugins/factorial2000-catalog-sync/) | kmax | 0 | 100% (2) | 2026-12-02 | 7.1.5 | 0/0 | Freemium | Imports Prom/YML supplier feeds; Pro publishes to UA marketplaces. |
| [itg-rztka](https://wordpress.org/plugins/itg-rztka/) | IT Guild | 20 | 74% (3) | 2020-01-24 | 5.2.31 | 0/0 | Free | Rozetka. Abandoned. |
| [woo-product-feed-pro](https://wordpress.org/plugins/woo-product-feed-pro/) (AdTribes) | Josh Kohlbach | 80,000 | 94% (1,072) | 2026-11-13 | 7.1.5 | 10/12 | Freemium | Global channels; UA marketplaces not stated. |

Allo, Epicentr (dedicated), Kasta: 0 dedicated plugins.
Paid: morkva UA Marketplaces Pro 1,799 UAH/yr [S150]; CatCode Market Feeds Pro 890 UAH/yr (Epicentr, Kasta); CatCode Epicentr price/stock 990 UAH/yr [S151].
**Verdict:** freemium for Rozetka/Prom (key options paid); paid or 0-install newcomers for Epicentr, Hotline and Price.ua; nothing for Allo. **Score 3.**

## 16. Plata by mono (card payments)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks |
|---|---|---|---|---|---|---|---|---|
| [monopay](https://wordpress.org/plugins/monopay/) (official) | plata by mono | 1,000 | 50% (8) | **2024-09-24** | 6.5.15 | 0/0 | Free | n/s / n/s |
| [mrkv-monobank-extended](https://wordpress.org/plugins/mrkv-monobank-extended/) | morkva | 600 | 92% (11) | 2026-12-14 | 7.2 | 1/1 | Freemium (installments, manual status check in Pro) | yes (0.3.2) / yes (0.8.0) |
| [mono-checkout](https://wordpress.org/plugins/mono-checkout/) (official) | plata by mono | 100 | 86% (3) | 2025-06-02 | 6.8.13 | 0/0 | Free | n/s / n/s |
| [catcode-card-payments-with-mono-for-woocommerce](https://wordpress.org/plugins/catcode-card-payments-with-mono-for-woocommerce/) | CatCode | 0 | 100% (1) | 2026-12-12 | 7.2 | 0/0 | Free on wp.org | yes / yes |
| [zlatnyk](https://wordpress.org/plugins/zlatnyk/) | maksymkotenko | 0 | none | 2026-12-13 | 7.2 | 0/0 | Free | yes / yes |
| [yevhenb-payments-with-mono-for-woocommerce](https://wordpress.org/plugins/yevhenb-payments-with-mono-for-woocommerce/) | Yevhen B. | 0 | none | 2026-07-14 | 7.0.9 | 0/0 | Free | n/s |

Paid: morkva Plata by Mono Extended Pro 999 UAH/yr [S150]; CatCode Mono Acquiring 990 UAH/yr [S151].
**Verdict:** freemium leader with users (morkva 600, card payments free, installments paid); official plugins outdated. **Score 3.**

## 17. Flitt (ex Fondy) and Portmone

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS / Blocks |
|---|---|---|---|---|---|---|---|---|
| [flitt-payment-gateway-for-woocommerce](https://wordpress.org/plugins/flitt-payment-gateway-for-woocommerce/) (official) | flittpayments | 200 | 100% (1) | 2026-09-01 | 6.9.12 | 0/0 | Free | n/s / partial (falls back to redirect on the block checkout) |
| [catcode-card-payments-with-fondy-for-woocommerce](https://wordpress.org/plugins/catcode-card-payments-with-fondy-for-woocommerce/) | CatCode | 0 | none | 2026-12-12 | 7.2 | 0/0 | Free on wp.org | yes / yes |
| [zlatnyk](https://wordpress.org/plugins/zlatnyk/) | maksymkotenko | 0 | none | 2026-12-13 | 7.2 | 0/0 | Free | yes / yes |
| Portmone: only inside [ua-checkout](https://wordpress.org/plugins/ua-checkout/) (0 installs, SaaS) | — | — | — | — | — | — | — | — |

Off-directory: Portmone has an official module on GitHub (last commit 2026-08-27; code declares HPOS and Cart/Checkout blocks), not on wordpress.org [S158]. Flitt's code also declares HPOS and blocks. Paid: CatCode Flitt 990 UAH/yr, CatCode Portmone 890 UAH/yr [S151].
**Verdict:** weak free (Flitt, 200 installs); the registry said "nothing dedicated" for Portmone, but an official current module exists off-directory. **Score 3.**

## 18. BAS / 1C exchange (CommerceML)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | HPOS | Language |
|---|---|---|---|---|---|---|---|---|---|
| [woocommerce-and-1centerprise-data-exchange](https://wordpress.org/plugins/woocommerce-and-1centerprise-data-exchange/) | sgtpep | 1,000 | 92% (29) | 2026-06-27 | 7.0.9 | 0/0 | Free | n/s | EN/RU |
| [e-commerce-data-interchange](https://wordpress.org/plugins/e-commerce-data-interchange/) (EDI) | Aleksandr Levashov | 700 | 96% (9) | 2026-10-25 | 7.1.5 | 0/1 | Free | yes | RU |
| [wc1c-maincore](https://wordpress.org/plugins/wc1c-maincore/) | WC1C | 50 | none | 2026-09-05 | 7.1.5 | 0/0 | Free | yes | RU/EN |
| [rushop](https://wordpress.org/plugins/rushop/) | dmitryvolkovpnz | 0 | 100% (1) | 2026-10-29 | 7.1.5 | 0/0 | Free | yes | RU |
| [gersync](https://wordpress.org/plugins/gersync/) | vigilansnoctis | 0 | none | 2026-11-12 | 7.1.5 | 0/0 | Free | yes | EN |
| [ua-checkout](https://wordpress.org/plugins/ua-checkout/) | allidevelop | 0 | 100% (1) | 2026-11-08 | 7.1.5 | 0/0 | SaaS (Pro plan) | n/s | BAS/1C "Exchange with website" |

**Verdict:** strong free, but Russian-language or English; no BAS-branded Ukrainian plugin. **Score 4.**

## 19. AI visibility (GEO) for WooCommerce (new candidate)

Proposed functions: (a) check that the host lets AI crawlers in (GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot; detect 403/429); (b) report WooCommerce orders from AI assistants through WooCommerce order attribution; (c) check product schema for AI answers.

### 19.1 Big SEO suites (versions from vendor changelogs)

| Plugin | Installs | Updated | llms.txt | AI crawler rules | AI referral analytics | AI brand tracking |
|---|---|---|---|---|---|---|
| [wordpress-seo](https://wordpress.org/plugins/wordpress-seo/) (Yoast) [S165] | 10,000,000 | 2026-12-14 | Free since 25.3 (2025-06-10); manual page pick 25.6 (2025-07-29) | Premium 21.5 (2023-10-31): GPTBot, CCBot, Google-Extended; Premium 28.9 (2026-11-18): agent ability for bot rules | Not found | AI Brand Insights in Yoast SEO AI+, "$29.90/month, billed annually ($358.80 plus VAT)" (2025-10-01) |
| [seo-by-rank-math](https://wordpress.org/plugins/seo-by-rank-math/) [S166] | 4,000,000 | 2026-12-14 | Free since 1.0.250 (2025-07-31) | Not found (robots.txt validator only, PRO 3.0.92) | PRO 3.0.97 (2025-09-26): "AI Search Traffic" (Gemini, ChatGPT) | AI Visibility 1.0.273 (2026-06-30), needs a Rank Math AI plan (about $6.99–$19.49/month billed annually, sale price on 2026-12-15) |
| [all-in-one-seo-pack](https://wordpress.org/plugins/all-in-one-seo-pack/) (AIOSEO) [S167] | 2,000,000 | 2026-12-03 | Lite since 4.8.4 (2025-06-25); llms-full.txt Pro 4.8.8 (2025-10-08) | 4.8.0 (2025-02-28): "Block AI Crawlers" (Lite code: GPTBot, CCBot, Google-Extended) | Not found (sister plugin MonsterInsights has it) | AI Insights beta 4.9.1 (2025-11-26), plan conflicting in docs |
| [wp-seopress](https://wordpress.org/plugins/wp-seopress/) [S168] | 300,000 | 2026-10-29 | PRO since 9.5 (2026-01-27) | PRO: ChatGPT bot 6.6 (2023-05-03), Claude 8.4 (2024-12-11), DeepSeek 9.1 (2025-08-27) | Not found | Not found |
| [jetpack](https://wordpress.org/plugins/jetpack/) [S170] | 3,000,000 | 2026-12-09 | Free since 16.1 (2026-08-10) | Free per-bot toggles since 16.1 (training blocked by default) | Not found | — |
| [google-analytics-for-wordpress](https://wordpress.org/plugins/google-analytics-for-wordpress/) (MonsterInsights) [S169] | 2,000,000 | 2026-12-09 | — | — | "AI Traffic Report" 9.8.0 (2025-09-10), sessions, purchases, revenue; paid plan (Pro vs "Plus and above": sources conflict) | — |
| WooCommerce core order attribution [S171] | 7,000,000 | 2026-12-10 | — | — | No AI source type in the doc (Referral, Organic, UTM, Direct, Web Admin, Unknown). Experimental Agentic Checkout API added 10.4.0 (2025-12-10), removed 11.2.0 (2026-10-07). | — |

### 19.2 Dedicated wordpress.org plugins (151 matched; top by installs)

| Plugin | Author | Installs | Rating | Updated | Tested | Threads | Model | Functions |
|---|---|---|---|---|---|---|---|---|
| [website-llms-txt](https://wordpress.org/plugins/website-llms-txt/) | Ryan Howard | 50,000 | 94% (12) | 2026-12-01 | 7.2 | 3/3 | Free | llms.txt; WooCommerce product visibility rules; optional Visibility Kit AI-referral script. |
| [squirrly-seo](https://wordpress.org/plugins/squirrly-seo/) ("GEO Plugin by Squirrly SEO") | Squirrly | 30,000 | 92% (682) | 2026-12-13 | 7.2 | 1/1 | Freemium/SaaS | SEO + AEO + GEO suite. |
| [better-robots-txt](https://wordpress.org/plugins/better-robots-txt/) | Pagup | 5,000 | 90% (102) | 2026-12-09 | 7.2 | 0/0 | Freemium | AI crawler groups, OAI-AdsBot. FAQ: an Allow rule does not fix a host, firewall or CDN 403; a diagnostic request with a crawler UA does not verify access. |
| [vigia](https://wordpress.org/plugins/vigia/) | Fernando Tellado | 2,000 | 100% (19) | 2026-12-13 | 7.2 | 2/2 | Free | 60+ AI crawlers log, robots.txt, PHP 403 block, llms.txt, Markdown for WooCommerce products, JSON-LD. |
| [block-ai-crawlers](https://wordpress.org/plugins/block-ai-crawlers/) | lastsplash (a11n) | 2,000 | 88% (8) | 2026-11-01 | 7.1.5 | 1/1 | Free | robots.txt block rules. |
| [dark-visitors](https://wordpress.org/plugins/dark-visitors/) (Known Agents) | Known Agents | 1,000 | 96% (6) | 2026-12-14 | 7.2 | 1/1 | SaaS | AI bot tracking, robots.txt. |
| [lovedbyai-seo-for-llms-and-ai-search](https://wordpress.org/plugins/lovedbyai-seo-for-llms-and-ai-search/) | LovedByAI | 1,000 | 88% (5) | 2026-12-13 | 7.2 | 1/1 | SaaS (paid plans) | AI crawler + AI referral reports; paid: ChatGPT ACP feed (2.7.0), UCP catalog (2.8.0) for WooCommerce. |
| [llm-bot-tracker-by-hueston](https://wordpress.org/plugins/llm-bot-tracker-by-hueston/) | Hueston | 1,000 | 60% (2) | 2025-09-24 | 6.8.13 | 0/1 | Free | AI bot log. Stale. |
| [llmagnet-llm-txt-generator](https://wordpress.org/plugins/llmagnet-llm-txt-generator/) | llmagnet | 600 | 100% (6) | 2026-12-12 | 7.2 | 0/1 | Freemium | llms.txt, AI bot traffic; WooCommerce commerce analytics in the paid Pro add-on. |
| [aeo-god-mode](https://wordpress.org/plugins/aeo-god-mode/) | Arielle Phoenix | 300 | 100% (4) | 2026-11-25 | 7.1.5 | 1/1 | Freemium | Free: AI crawler controls, crawler log, schema, llms.txt. Pro: AI referrals, "leads and sales that came from AI search" (1.6.95). |
| [convertnow-analytics](https://wordpress.org/plugins/convertnow-analytics/) | Prateek Zare | 100 | 100% (9) | 2026-12-10 | 7.2 | 3/3 | Free | "ChatGPT and AI traffic" reports. |
| [airefs-ai-search-analytics-tracking](https://wordpress.org/plugins/airefs-ai-search-analytics-tracking/) | Airefs | 60 | 100% (2) | 2026-12-10 | 7.0.9 | 1/1 | SaaS | AI search impressions and clicks. |

Also relevant: [independent-analytics](https://wordpress.org/plugins/independent-analytics/) 100,000 (tracks ChatGPT referrals; 2.16.4 "ChatGPT traffic is being tracked again"), [burst-statistics](https://wordpress.org/plugins/burst-statistics/) 200,000 (WooCommerce sales attribution only in "Burst Pro Business"), [woocommerce-google-adwords-conversion-tracking-tag](https://wordpress.org/plugins/woocommerce-google-adwords-conversion-tracking-tag/) (Pixel Manager) 40,000 (server-side purchase conversions for ChatGPT ads).

Ukrainian-language offer: wordpress.org searches "llms.txt україна", "штучний інтелект seo", "ШІ пошук", "ai боти": 0 results. [nemynai-seo-autopilot](https://wordpress.org/plugins/nemynai-seo-autopilot/) (0 installs, Ukrainian translation) is an AI copywriter with a paid "GEO Mode" (Pro €19 one-time), not a visibility checker.

**Verdict:**

- (a) Host 403/429 check for AI crawler user agents: no plugin found that states it tests the host response. Better Robots.txt says a UA test does not prove access. **Nothing exists** (but it is a small function).
- (b) AI-referred WooCommerce orders: **only paid** (MonsterInsights paid plan, Rank Math PRO traffic only, AEO God Mode Pro, LLMagnet Pro, Burst Pro). WooCommerce core shows these orders as a generic "Referral".
- (c) Product schema for AI: strong free coverage from the SEO suites; llms.txt is free in Yoast, Rank Math, AIOSEO and Jetpack.
- **Score 4:** very crowded (151 matched plugins; free llms.txt and crawler toggles in 10M + 4M + 3M installs suites). A narrow free WooCommerce module (a + b) has a gap, but low barriers to copy.

## Sources

All sources were accessed on 2026-12-15. The full list with URLs is in [../SOURCES.md](../SOURCES.md), section "Market study 2026-12-15".

- wordpress.org plugin API: S149.
- Vendors and paid offers: S150 (morkva), S151 (CatCode), S152 (UA Checkout, ELEMENTARNO), S153 (WP Desk OLX), S154 (WSMS), S155 (ApiX-Drive, Albato), S156 (KeyCRM), S157 (CodeCanyon).
- Official service pages and repositories: S156 (KeyCRM), S158 (WayForPay, Portmone), S159 (SalesDrive), S160 (Checkbox), S161 (Vchasno), S162 (Dilovod), S163 (TurboSMS, AlphaSMS, SMS Club), S164 (Binotel).
- AI visibility (GEO): S165 (Yoast), S166 (Rank Math), S167 (AIOSEO), S168 (SEOPress), S169 (MonsterInsights), S170 (Jetpack, Site Kit), S171 (WooCommerce).
- Earlier studies: S110a, S110b.

Not reachable on 2026-12-15: https://smartyparcel.com/pricing (no price in the response), https://limehippo.com/ (bot check), salesdrive.ua (HTTP 429).
