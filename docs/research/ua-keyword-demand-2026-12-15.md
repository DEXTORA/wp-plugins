# UA search demand for DEXTORA modules (read 2026-12-15)

This study gives the Google search demand in Ukraine for the planned modules and candidates. It is an input of [ADR 0015](../decisions/0015-module-order-by-demand-and-competition.md). Competitor data: [ua-competitors-2026-12-15.md](ua-competitors-2026-12-15.md).

Method:

- Tool: Google Keyword Planner [S172]. Location: Ukraine. Network: Google. Period: December 2025 – November 2026. Read on 2026-12-15.
- The Google Ads account has no spend. Keyword Planner then shows average monthly searches only as ranges (0–10, 10–100, 100–1K, 1K–10K, 10K–100K). Exact numbers are not available.
- Part A: 87 queries with plugin intent ("<service> woocommerce", "<service> api", "<service> wordpress"), in Ukrainian, Russian and English.
- Part B: "Discover new keywords" from 10 seed words, language Russian, 638 ideas. These show the demand for the service or brand itself (merchant side), not for a plugin.
- "Competition" in brackets is the Keyword Planner ad competition (Low, Medium, High). It is not the plugin competition of the competitor study.
- "No data" means fewer than 10 searches a month, or the tool returned no row.
- The tool created a draft plan "Plan from Dec 15, 2026, 2 AM" in the account. No campaign was made.
- Queries are written exactly as typed in the tool, so some are in Russian.

## A. Plugin-intent queries (87 queries, all languages)

| Monthly searches | Queries (competition) |
|---|---|
| 100–1K | monobank api, olx api, dubidoc, yoast seo (−90 % year over year), llms txt |
| 10–100 | плагины woocommerce; qr код для оплаты счета; wayforpay woocommerce (Medium); wayforpay wordpress; оплата частями приватбанк подключить; нова пошта woocommerce (Medium); новая почта woocommerce; nova poshta woocommerce; meest api; binotel wordpress; интеграция crm с сайтом; checkbox woocommerce (Medium); прро для интернет магазина / магазину (Medium); fondy woocommerce; portmone woocommerce (Medium); liqpay woocommerce (High); чат бот для сайту; seo плагин wordpress; rank math; как попасть в chatgpt; qr код нбу; rozetka delivery api; keycrm woocommerce (High); фіскальний чек інтернет магазин (Medium); вчасно каса інтеграція (High); dilovod api; geo оптимізація (High) |
| 0–10 | рассрочка для интернет магазина |
| No data | B2B invoice + woocommerce; EDRPOU; installments + woocommerce; Nova Poshta plugin phrases; Rozetka, Prom and Hotline feeds + woocommerce; NBU rate; SalesDrive, LP-CRM, Ringostat CRM phrases; Dilovod + woocommerce; BAS / 1C; notifications; mono and Flitt plugins; AI traffic (UA) |

## B. Service and brand demand (Discover ideas, 10 seeds, 638 ideas)

| Monthly searches | Queries (competition) |
|---|---|
| 10K–100K | wayforpay, частинами |
| 1K–10K | woocommerce; оплата частинами; прро / п рро; keycrm / key crm; вебчек; оплата частинами монобанк; оплата частинами приватбанк; вейфорпей; розетка маркетплейс; xstore |
| 100–1K | нова пошта api / api нова пошта / nova poshta api; rozetka маркетплейс; рахунок на оплату (High); бланк рахунка на оплату (High); шаблон рахунку на оплату (High); рахунок на оплату бланк скачать бесплатно; прро монобанк; моно оплата частинами; авто оплата частинами |
| 10–100 | плагин wordpress; prom xml; woocommerce b2b; b2b woocommerce; many global WooCommerce terms |

## Demand by module

The table takes the highest range found for each module. "Plugin" = part A, "Service" = part B.

| Module | Plugin intent | Service demand | Main queries |
|---|---|---|---|
| `dextora-ua-b2b` | 10–100 | 100–1K | qr код нбу; рахунок на оплату (High); woocommerce b2b |
| `dextora-wayforpay` | 10–100 | 10K–100K | wayforpay; вейфорпей; wayforpay woocommerce (Medium) |
| `dextora-ua-installments` | 10–100 | 10K–100K | частинами; оплата частинами монобанк / приватбанк; оплата частями приватбанк подключить |
| `dextora-ua-prro` | 10–100 | 1K–10K | прро; вебчек; прро монобанк; checkbox woocommerce (Medium); вчасно каса інтеграція (High) |
| `dextora-ua-iban-payments` | 100–1K | — | monobank api; qr код для оплаты счета |
| `dextora-ua-delivery` | 10–100 | 100–1K | nova poshta api; нова пошта woocommerce (Medium); rozetka delivery api; meest api |
| `dextora-ua-rozetka-feed` | no data | 1K–10K | розетка маркетплейс; rozetka маркетплейс; prom xml |
| `dextora-assistant` | 10–100 | — | чат бот для сайту; как попасть в chatgpt |
| `dextora-ua-crm-bridge` | 10–100 | 1K–10K | keycrm; keycrm woocommerce (High); binotel wordpress; интеграция crm с сайтом |
| `dextora-dilovod` | 10–100 | — | dilovod api |
| `dextora-ua-nbu-pricing` | no data | — | — |
| General SEO / GEO plugin (not planned) | 100–1K | — | yoast seo; llms txt; geo оптимізація (High); rank math |
| OLX.ua (candidate) | 100–1K | — | olx api |
| E-signature (candidate) | 100–1K | — | dubidoc |

## Limits

- Ranges are wide. Two modules in the same range can differ by a factor of ten.
- Plugin-intent demand in Ukraine is low for all modules (10–100 at most, except API queries). Service demand shows the size of the merchant base, not the number of plugin buyers.
- Some merchants search on wordpress.org, not on Google. This study does not measure that.

## Sources

S172 in [../SOURCES.md](../SOURCES.md).
