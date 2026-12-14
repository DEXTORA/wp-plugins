# Sources

All sources were checked on 2026-12-14 unless a note says otherwise. "UNVERIFIED" in a doc means the fact has no primary confirmation yet.
Test credentials published by providers are referenced by link only. They are not copied into this repo.

## WordPress and wordpress.org

| Id | Source | URL |
|---|---|---|
| S1 | Detailed Plugin Guidelines (last updated 2026-03-11) | https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ |
| S2 | Plugin info API (slug check), e.g. | https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=dextora |
| S3 | Introducing Plugin Dependencies in WordPress 6.5 | https://make.wordpress.org/core/2024/03/05/introducing-plugin-dependencies-in-wordpress-6-5/ |
| S4 | How your readme.txt works | https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/ |
| S5 | Plugin Developer FAQ (naming, slugs, accounts, framework plugins, one submission at a time) | https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/ |
| S6 | 10up action-wordpress-plugin-deploy (2.3.0) and action-wordpress-plugin-asset-update (2.2.0) | https://github.com/10up/action-wordpress-plugin-deploy , https://github.com/10up/action-wordpress-plugin-asset-update |
| S11 | PHP Sodium extension (bundled since PHP 7.2) | https://www.php.net/manual/en/book.sodium.php |
| S12 | `site_status_tests` filter | https://developer.wordpress.org/reference/hooks/site_status_tests/ |
| S13 | WordPress version check API (current 7.2, minimum PHP 7.4); requirements page | https://api.wordpress.org/core/version-check/1.7/ , https://wordpress.org/about/requirements/ |
| S19 | i18n improvements in WordPress 6.7 (warning for early translation loading) | https://make.wordpress.org/core/2024/10/21/i18n-improvements-6-7/ |
| S100 | Common APIs: Security (sanitizing, escaping, validation, nonces) | https://developer.wordpress.org/apis/security/ |
| S101 | `maybe_unserialize()`; PHP `unserialize()` warning | https://developer.wordpress.org/reference/functions/maybe_unserialize/ , https://www.php.net/manual/en/function.unserialize.php |
| S102 | `wp_safe_remote_get()`, `wp_http_validate_url()` | https://developer.wordpress.org/reference/functions/wp_safe_remote_get/ , https://developer.wordpress.org/reference/functions/wp_http_validate_url/ |
| S103 | `wp_check_filetype_and_ext()`, `upload_mimes` | https://developer.wordpress.org/reference/functions/wp_check_filetype_and_ext/ , https://developer.wordpress.org/reference/hooks/upload_mimes/ |
| S85 | Plugin Check plugin (2.2.0) and CLI; GitHub action | https://wordpress.org/plugins/plugin-check/ , https://github.com/WordPress/plugin-check , https://github.com/wordpress/plugin-check-action |
| S86 | Plugin Check and 2FA mandatory for new submissions (2024-10-01) | https://make.wordpress.org/plugins/2024/10/01/plugin-check-and-2fa-now-mandatory-for-new-plugin-submissions/ |
| S91 | SVN access and SVN passwords | https://make.wordpress.org/meta/handbook/tutorials-guides/svn-access/ |
| S95 | Reporting plugin security issues | https://developer.wordpress.org/plugins/wordpress-org/plugin-security/reporting-plugin-security-issues/ |
| S145 | wordpress.org plugin directory search code (`class-plugin-search.php`): field boosts, update and Tested-up-to decay, installs, support, rating, locale weights (read 2026-12-14) | https://github.com/WordPress/wordpress.org/blob/trunk/wordpress.org/public_html/wp-content/plugins/plugin-directory/class-plugin-search.php |
| S146 | Plugin translations on wordpress.org (readme and name are translatable; sub-projects Stable, Stable Readme, Development, Development Readme); Polyglots handbook for plugin authors (PTE requests) | https://make.wordpress.org/plugins/2015/09/01/plugin-translations-on-wordpress-org/ , https://make.wordpress.org/polyglots/handbook/plugin-theme-authors-guide/ |
| S147 | GitHub: classifying a repository with topics (max. 20 topics, lower case, hyphens) | https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/classifying-your-repository-with-topics |
| S148 | FTC rule on consumer reviews and testimonials (16 CFR Part 465); FTC Endorsement Guides (16 CFR Part 255, review procurement); EU Directive 2019/2161 (fake reviews) | https://www.ftc.gov/legal-library/browse/rules/rule-use-consumer-reviews-testimonials , https://www.ecfr.gov/current/title-16/chapter-I/subchapter-B/part-255 , https://eur-lex.europa.eu/eli/dir/2019/2161/oj |

## WooCommerce

| Id | Source | URL |
|---|---|---|
| S7 | HPOS recipe book; Cart and Checkout blocks compatibility; payment method integration; Additional Checkout Fields (guide: WC 8.9+; conditional fields: WC 9.9+) | https://developer.woocommerce.com/docs/features/high-performance-order-storage/recipe-book/ , https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/ , https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/checkout-payment-methods/payment-method-integration/ , https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/additional-checkout-fields/ , https://developer.woocommerce.com/docs/block-development/tutorials/how-to-additional-checkout-fields-guide/ , https://developer.woocommerce.com/docs/block-development/tutorials/how-to-conditional-additional-fields/ |
| S8 | Logging in WooCommerce | https://developer.woocommerce.com/docs/best-practices/data-management/logging/ |
| S9 | WooCommerce trademark guidelines | https://woocommerce.com/trademark-guidelines/ |
| S14 | WooCommerce plugin info (11.3.2, requires WP 7.0, PHP 7.4) | https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=woocommerce |
| S15 | WooCommerce server requirements | https://woocommerce.com/document/server-requirements/ |
| S16 | From PHP 7.4 to 8.1 (proposal, 2026-09-08) | https://developer.woocommerce.com/2026-09-08/from-php-7-4-to-8-1/ |
| S17 | Version support policy (L-1) | https://developer.woocommerce.com/docs/contribution/contributing/version-support-policy/ |

## Accessibility

| Id | Source | URL |
|---|---|---|
| S18 | WCAG 2.2 | https://www.w3.org/TR/WCAG22/ |

## Ukraine: codes, QR, invoices, phone

| Id | Source | URL |
|---|---|---|
| S20 | NBU Board Resolution No. 97 of 19.08.2025 (QR code for credit and instant credit transfers), in force 01.11.2025; amendment No. 128 of 11.10.2025 | https://bank.gov.ua/admin_uploads/law/19082025_97.pdf , https://bank.gov.ua/admin_uploads/law/11102025_128.pdf |
| S21 | python-stdnum `ua/edrpou` (reference implementation; no official algorithm text found) | https://raw.githubusercontent.com/arthurdejong/python-stdnum/master/stdnum/ua/edrpou.py |
| S22 | python-stdnum `ua/rntrc` | https://sources.debian.org/src/python-stdnum/2.2-1/stdnum/ua/rntrc.py |
| S23 | RNOKPP structure (secondary sources; DPS brochure seen only as a search snippet) | https://www.svitstyle.com.ua/?p=46463 , https://od.tax.gov.ua/data/material/000/623/742996/broshura_03.01.2024.doc |
| S24 | Ministry of Finance Order No. 1130 of 14.11.2014, item 1.6 (VAT payer number structure); 12-digit numbers for ФОП since 09.03.2020 | https://kodeksy.com.ua/print/norm_akt/source-МФУ/type-Наказ/1130-14.11.2014.htm , https://buhplatforma.com.ua/news/20061-z-9-bereznya-tlki-dlya-novozarestrovanih-fopv-platnikv-pdv-pn-sklada-12-znakv |
| S26 | Supreme Court position, case No. 915/641/19 (invoice is not a primary document) — secondary report | https://news.dtkt.ua/law/jurisprudence/62706-ci-je-raxunok-na-oplatu-za-tovar-ci-poslugu-pervinnim-dokumentom-poziciia-vs |
| S27 | Law of Ukraine No. 996-XIV, art. 9 | https://zakon.rada.gov.ua/laws/show/996-14 |
| S30 | ITU E.164 national numbering plans (Ukraine: +380 + 9 digits; PDF fetch failed, length from index snippet — UNVERIFIED) | https://www.itu.int/oth/T0202 |
| S31 | IBAN in Ukraine: NBU Board Resolution No. 162 of 28.12.2018 (IBAN by DSTU-N 7167:2010 / ISO 13616); NBU Q&A on IBAN (29 characters: `UA`, 2 check digits, 6-digit NBU id, 19-character account). The MOD 97-10 algorithm is from ISO 13616 / ISO 7064 (standards not readable by tools; the algorithm is checked against the valid IBANs of the NBU QR examples [S20]) | https://bank.gov.ua/admin_uploads/law/28122018_162.pdf , https://finliteracy.bank.gov.ua/admin_uploads/article/Q&A_IBAN.pdf |
| S32 | RFC 4648 §5, Base64URL (alphabet `-` `_`, padding can be skipped) | https://www.rfc-editor.org/rfc/rfc4648 |

## PHP libraries and build tools

| Id | Source | URL |
|---|---|---|
| S25 | chillerlan/php-qrcode (5.0.x: PHP ^7.4, MIT or Apache-2.0; 6.x needs PHP 8.2) | https://packagist.org/packages/chillerlan/php-qrcode |
| S28 | dompdf (LGPL-2.1, PHP ^7.1), mPDF (GPL-2.0-only), TCPDF (deprecated notice) | https://packagist.org/packages/dompdf/dompdf , https://packagist.org/packages/mpdf/mpdf , https://github.com/tecnickcom/TCPDF |
| S29 | Strauss; php-scoper | https://github.com/BrianHenryIE/strauss , https://github.com/humbug/php-scoper |
| S89 | Reproducible builds: archives, SOURCE_DATE_EPOCH | https://reproducible-builds.org/docs/archives/ , https://reproducible-builds.org/specs/source-date-epoch/ |

## Payment providers and banks

| Id | Source | URL |
|---|---|---|
| S40 | WayForPay Purchase (fields, signature, serviceUrl, answer). Re-checked 2026-12-14 for the G0 threat model: the page example string and key do not reproduce the published signature | https://wiki.wayforpay.com/en/view/852102 (UA: https://wiki.wayforpay.com/view/852102) |
| S41 | WayForPay transaction statuses and reason codes | https://wiki.wayforpay.com/en/view/852131 |
| S42 | WayForPay Refund | https://wiki.wayforpay.com/en/view/852115 |
| S43 | WayForPay Check Status | https://wiki.wayforpay.com/en/view/852117 |
| S44 | WayForPay test details | https://wiki.wayforpay.com/en/view/852472 |
| S45 | Existing plugins (wordpress.org plugin API data, 2026-12-14); WayForPay module list and GitHub module | https://wordpress.org/plugins/ , https://wiki.wayforpay.com/en/view/852554 , https://github.com/wayforpay/Word-Press-Woocommerce |
| S50 | PrivatBank handbook page for online-shop installments (links to a GitBook that returns 404) | https://privatbank.ua/handbook/kredyty_dlya_kliyentiv_internet_mahazyniv_pid_yednaty_vid_PryvatBanku |
| S51 | "API Оплата Частинами в Інтернеті" (Google Doc; bank ownership likely, not proven) | https://docs.google.com/document/d/1d8GQLf8IVyrxgWnFyYdoSyQVpTsK_2FLXYLvZM7R0-c |
| S52 | monobank "Покупка частинами" API docs | https://monobank.ua/api-docs/chast |
| S53 | monobank installments Swagger (sandbox host) | https://u2-demo-ext.mono.st4g3.com/v2/api-docs |
| S54 | plata by mono acquiring API (separate product) | https://monobank.ua/api-docs/acquiring |
| S55 | A-Bank: no public API docs found (search of bank site and developer pages, 2026-12-14) | — |
| S56 | Tranzzo: A-Bank installments as a payment method | https://docs.tranzzo.com/docs/payment-methods/buy-now-pay-later/abank/ |
| S60 | PCI SSC: updates for merchants validating to SAQ A (2025-01-30) | https://blog.pcisecuritystandards.org/important-updates-announced-for-merchants-validating-to-self-assessment-questionnaire-a |
| S61 | PCI SSC FAQ 1588 | https://www.pcisecuritystandards.org/faqs/1588/ |
| S62 | RFC 6151, §2.3: HMAC-MD5 has no known practical MAC attack; not for new protocol designs | https://www.rfc-editor.org/rfc/rfc6151 |

## Delivery carriers

| Id | Source | URL |
|---|---|---|
| S110 | Delivery plugins on wordpress.org (plugin API data, 2026-12-14): `morkva-ua-shipping`, `wc-ukr-shipping`, `nova-post-for-woocommerce`, `catcode-delivery-with-nova-poshta-for-woocommerce`, `limehippo-ua-shipping`, `meest-for-woocommerce` | https://wordpress.org/plugins/ |
| S111 | Nova Poshta API 2.0 docs (mirror of developers.novaposhta.ua, which blocks automated reading): addresses, waybills, print forms, registers, counterparties, tracking, error codes; API key steps | https://api-portal.novapost.com/api-docs-ua , https://novaposhta.ua/for-business/cooperation/integration/ |
| S112 | Rozetka Delivery OpenAPI ("RZ-Delivery") | https://rz-delivery.rozetka.ua/api/docs/ |
| S113 | Meest openAPI v3.0: official Postman collection (2020); current wiki not readable by tools | https://documenter.getpostman.com/view/12823986/TVRq1QqQ , https://wiki.meest-group.com/api/ua/v3.0/openAPI |
| S114 | Rozetka Delivery registration process | https://help.rozetka.delivery/p28-registration-process.html |
| S115 | Nova Poshta API 2.0, general information on the official API portal (JSON and XML endpoints, API key in the business cabinet, HTTP 200 also for logic errors). The portal does not document print-form URLs or HTTP 303 answers (checked 2026-12-14) | https://api-portal.novapost.com/api-docs-ua/eng/general-information.md |

## Security tooling and GitHub

| Id | Source | URL |
|---|---|---|
| S70 | GitHub rulesets: available rules | https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets |
| S71 | About code owners | https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/about-code-owners |
| S72 | Secret scanning; push protection | https://docs.github.com/en/code-security/secret-scanning/introduction/about-secret-scanning , https://docs.github.com/en/code-security/secret-scanning/introduction/about-push-protection |
| S73 | WordPress Coding Standards (3.4.1) | https://github.com/WordPress/WordPress-Coding-Standards |
| S74 | PHPCompatibilityWP (stable 2.1.8) | https://github.com/PHPCompatibility/PHPCompatibilityWP |
| S75 | PHPStan rule levels (0–10); szepeviktor/phpstan-wordpress | https://phpstan.org/user-guide/rule-levels , https://github.com/szepeviktor/phpstan-wordpress |
| S76 | Psalm security analysis; configuration; humanmade/psalm-plugin-wordpress | https://psalm.dev/docs/security_analysis/ , https://psalm.dev/docs/running_psalm/configuration/ , https://github.com/humanmade/psalm-plugin-wordpress |
| S77 | Semgrep in CI; registry rulesets `p/php`, `p/wordpress`, `p/secrets`, `p/owasp-top-ten` | https://docs.semgrep.dev/deployment/add-semgrep-to-ci , https://semgrep.dev/p/wordpress |
| S78 | CodeQL supported languages (no PHP) | https://codeql.github.com/docs/codeql-overview/supported-languages-and-frameworks/ |
| S79 | gitleaks-action | https://github.com/gitleaks/gitleaks-action |
| S80 | Composer CLI (`audit`, `licenses`) | https://getcomposer.org/doc/03-cli.md |
| S81 | npm audit | https://docs.npmjs.com/cli/v11/commands/npm-audit |
| S82 | OSV-Scanner GitHub Action | https://google.github.io/osv-scanner/github-action/ |
| S83 | composer-license-checker; license-checker-rseidelsohn (deprecated, successor `@lizenz/checker`) | https://github.com/dominikb/composer-license-checker , https://github.com/RSeidelsohn/license-checker-rseidelsohn |
| S84 | GNU license list (GPL compatibility) | https://www.gnu.org/licenses/license-list.html |
| S87 | ZAP baseline scan; zaproxy/action-baseline | https://www.zaproxy.org/docs/docker/baseline-scan/ , https://github.com/zaproxy/action-baseline |
| S88 | PHP `hash_equals()` | https://www.php.net/manual/en/function.hash-equals.php |
| S90 | Deployments and environments (required reviewers) | https://docs.github.com/en/actions/reference/workflows-and-actions/deployments-and-environments |
| S92 | Security hardening for GitHub Actions | https://docs.github.com/en/actions/security-for-github-actions/security-guides/security-hardening-for-github-actions |
| S93 | Artifact attestations; actions/attest-build-provenance | https://docs.github.com/en/actions/security-for-github-actions/using-artifact-attestations/using-artifact-attestations-to-establish-provenance-for-builds , https://github.com/actions/attest-build-provenance |
| S94 | Private vulnerability reporting | https://docs.github.com/en/code-security/security-advisories/working-with-repository-security-advisories/configuring-private-vulnerability-reporting-for-a-repository |
| S96 | Patchstack for plugin vendors (mVDP) | https://patchstack.com/for-plugins/ |
| S97 | Wordfence Vulnerability Management Portal for vendors | https://www.wordfence.com/threat-intel/vendor/vulnerability-management-portal/ |
| S98 | CVE CNA list (Patchstack, Wordfence, WPScan) | https://www.cve.org/PartnerInformation/ListofPartners |
| S99 | Dependabot supported ecosystems | https://docs.github.com/en/code-security/dependabot/ecosystems-supported-by-dependabot/supported-ecosystems-and-repositories |

## Market studies and wave-2 services

| Id | Source | URL |
|---|---|---|
| S110a | Market study 1 (2026-12-14): wordpress.org plugin API data for UA niches (Nova Poshta, Ukrposhta, Meest, Rozetka, LiqPay, monobank, PrivatBank installments, WayForPay, Flitt/Portmone, Checkbox/Vchasno, KeyCRM/SalesDrive/LP-CRM, feeds, UA helpers). Primary data: plugin pages `https://wordpress.org/plugins/<slug>/` and the plugin info API | https://api.wordpress.org/plugins/info/1.2/ |
| S110b | Market study 2 (2026-12-14): IBAN auto-confirm, freight carriers, marketplaces, accounting, notifications, call tracking, EDRPOU autofill, e-signature, address autocomplete, PRRO. Primary links inside the study, e.g. Raiffeisen Open API, PrivatBank open banking handbook, Delivery API PDF, Hotline spec, OLX developer docs, TurboSMS API, Vchasno integration, Dubidoc API, Diia integration | https://raiffeisen.ua/en/aem/korporatyvnym-klientam/open-api.html , https://privatbank.ua/handbook/openbanking-for-developers , https://hotline.ua/ua/about/pricelists_specs/ , https://developer.olxgroup.com/docs/authorization-flow , https://turbosms.ua/en/api.html , https://vchasno.ua/en/integration/ , https://dubidoc.com.ua/api , https://integration.diia.gov.ua/en/signature.html |
| S120 | monobank open API (personal: client-info, statement, webhook; terms on corporate use); provider (corporate) API | https://api.monobank.ua/docs/ , https://api.monobank.ua/docs/corporate.html |
| S121 | PrivatBank Autoclient API v3.0.0 (Google Doc linked from the bank's integration page) | https://privatbank.ua/business/intehratsiya , https://docs.google.com/document/d/1yf6acBnDho_gGJtRBxfUM32PORu01J5ZmLeKp_v8k0o/edit |
| S122 | NBU open data API for developers (exchange rates; publication rule "до 15:30 / після 15:30") | https://bank.gov.ua/ua/open-data/api-dev , https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?json |
| S123 | Dilovod API; API Q&A; prices (API from ПРОФІ +) | https://help.dilovod.ua/uk/article/api-dilovod-1gwt3m0/ , https://help.dilovod.ua/uk/article/api-dilovod-zapitannya-i-vidpovidi-lkkiux/ , https://dilovod.ua/prices/ |
| S124 | Company lookup: Opendatabot API specs; YouScore Swagger and pricing; EDR open data restored 19.01.2026 | https://docs.opendatabot.com/ , https://opendatabot.com/apidocsV3.php , https://api.youscore.com.ua/swagger/index.html , https://youscore.com.ua/en/pricing , https://minfin.com.ua/ua/2026/01/19/166546366/ , https://medoc.ua/blog/vidnovleno-dostup-do-dr-u-formi-vidkritih-danih-minjust- |
| S130 | Checkbox API: OpenAPI spec 2.113.1, ReDoc, wiki | https://api.checkbox.ua/api/openapi.json , https://api.checkbox.ua/api/redoc , https://wiki.checkbox.ua/uk/api/specification |
| S131 | Vchasno.Kasa Device Manager API, Fiscal API, cloud and devices | https://wiki-kasa.vchasno.ua/uk/DeviceManager/Functionality/API , https://wiki-kasa.vchasno.ua/uk/DeviceManager/Functionality/FiscalAPI |
| S132 | UKTZED on receipts for excise goods: DPS explanations (secondary reports; official law text not readable by tools — UNVERIFIED wording) | https://news.dtkt.ua/state/cash-handling/114494-za-nezaznacennia-kodu-ukt-zed-v-fiskalnomu-ceku-straf-roziasnennia-dps , https://news.dtkt.ua/state/cash-handling/99642-xto-zoboviazanii-zaznacati-kod-ukt-zed-u-fiskalnix-cekax |
| S140 | KeyCRM OpenAPI spec 1.2.0; help: stock webhook, order automation webhook | https://docs.keycrm.app/api.yaml , https://help.keycrm.app/en/products-and-warehouse/transferring-balance-changes-via-webhook , https://help.keycrm.app/en/products-and-warehouse-management/sync-ordage |
| S141 | SalesDrive OpenAPI 3.1 spec | https://api.salesdrive.me/swagger/openapi-uk.php |
| S142 | LP-CRM API v2 | https://lp-crm.biz/api/ , https://lp-crm.biz/api/openapi.json |
| S143 | Ringostat API: callback, forms integration, webhooks | https://help.ringostat.com/en/articles/6312685-api-ringostat-api-request-to-connect-2-numbers , https://help.ringostat.com/en/articles/6249426-advanced-integration-with-forms , https://help.ringostat.com/en/articles/6417559-webhooks-other-events |
| S144 | Binotel API 4.0 sample code (vendor files mirrored in a third-party repo; official docs did not answer) — 3P | https://github.com/GregoryBiter/binotel-sdk-php |
