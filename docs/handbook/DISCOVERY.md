# Discovery: wordpress.org, GitHub and AI assistants

This file applies to every DEXTORA plugin. It sets the rules for the texts that help a shop owner find the right plugin: `readme.txt`, its Ukrainian translation, the GitHub repo, the support forum and the facts that AI assistants read.

Research and evidence: [../research/ai-and-directory-discovery-2026-12-14.md](../research/ai-and-directory-discovery-2026-12-14.md). Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). Owner decision 2026-12-14: all AI bots are allowed on dextora.agency.

## 1. How the wordpress.org search ranks a plugin

The plugin directory search code [S145] multiplies the text match by these factors:

| Factor | Effect in the code | Our rule |
|---|---|---|
| Title and slug match | Strongest text signal (×5); title n-gram ×2 | The name holds the key task term (§2.1). |
| Short description, description, tags | ×2 together | Direct-answer short description (§2.2), 5 real tags (§2.3). |
| Last update | No loss for 180 days; about half weight at about 18 months | Release at least every 6 months (§3). |
| Tested up to | Score drops for each WordPress major behind | Update after each WordPress major release (§3). |
| Active installs | Logarithmic boost | Real users only. No tricks. |
| Support threads resolved | Logarithmic boost | Support SLA (§6). |
| Rating | Square-root boost; review count not used | Neutral review requests only (§8). |
| Locale | On a Ukrainian dashboard, translated title, short description and description get full weight; the English description gets ×0.00001 | Ukrainian readme translation for every plugin (§4). |

## 2. readme.txt rules

The standard format is in [S4]. DOCS-STYLE.md §2 and QUALITY.md §6 give the file list and the submission checklist. This section adds the discovery rules.

### 2.1 Name and header

- Use the name pattern of [ADR 0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md): `DEXTORA <Function> for <Country>` or `DEXTORA <Function> for <Provider>`.
- Put the key task term in `<Function>`: the word that a shop owner types into the search ("Payments", "B2B", "Delivery", "Installments").
- Start the name and the slug with DEXTORA. Never start with a third-party trademark (guideline 17 [S1], [ARCHITECTURE.md §2.1](ARCHITECTURE.md#21-naming-rule-trademarks)).
- Add the suffix "for WooCommerce" only after an owner decision (ARCHITECTURE.md §2.1).
- Use one name everywhere: `=== Name ===` in `readme.txt`, `Plugin Name` in the main file, `name` in `module.json`, the catalog JSON and the GitHub README.
- Header fields: `Contributors: dextora`, `Tags`, `Requires at least`, `Tested up to` (major version only, for example `7.2`), `Requires PHP`, `Stable tag` (a version, never `trunk`), `License: GPL-2.0-or-later`, `License URI` [S4].

### 2.2 Short description

- Write max. 150 characters, plain text, no markup. wordpress.org cuts a longer text [S4].
- Write it as a direct answer: what the plugin does + for whom + the key terms.
  - Pattern: `<What it does> for WooCommerce stores in <Country>: <2–3 key functions>.`
  - Example: "B2B checkout for WooCommerce stores in Ukraine: EDRPOU and RNOKPP fields with checksum checks and an invoice PDF with the NBU payment QR code."
- Do not use superlatives ("best", "#1"), prices or competitor names.
- Keep the same facts in `module.json` `short_description.en` (the site meta description).

### 2.3 Tags

- Use max. 5 tags. wordpress.org ignores the rest, and more than 5 is spam under guideline 12 [S1], [S4].
- Put `woocommerce` first for a WooCommerce module [S4].
- Use 4 functional terms that shop owners search, for example `invoice`, `b2b`, `ukraine`, `payment gateway`.
- A provider-named module may use the provider name as a tag (`wayforpay` for `dextora-wayforpay`). Never use the name of a competitor plugin or of an unrelated brand.
- A tag that only one plugin uses does not show on the plugin page [S4]. Prefer common terms.
- The catalog market tag `dextora-market-<cc>` ([ADR 0012](../decisions/0012-catalog-wordpress-org-query.md)) uses one of the 5 tags. Add it only to a module that the static catalog (`plugins/dextora/catalog/modules.json`) does not list.

### 2.4 Description

- Start with 1–2 sentences that answer "what does it do, for whom, what does it need". An AI assistant often quotes this paragraph.
- Then use these blocks, in this order:
  1. "What the plugin does": a list of functions, one per line.
  2. "What the plugin does not do": the limits from the module spec. Honest limits prevent wrong answers and bad reviews.
  3. "Requirements": WordPress, PHP, WooCommerce, required plugins, currency.
  4. "Documentation and source code": `https://dextora.agency/en/plugins/woocommerce/<slug>/` and `https://github.com/DEXTORA/wp-plugins`.
- Write facts only from the module spec, the code and the user docs. No prices, no future dates, no unconfirmed numbers.
- Do not write a sales pitch [S4].
- Do not claim that the plugin guarantees legal, tax or fiscal compliance (guideline 9 [S1]). Write what the plugin makes, and tell the user to check documents with an accountant.
- Keep `readme.txt` under 10 KB [S4].

### 2.5 FAQ

- Take the questions from the user docs `docs/user/<platform>/<slug>/en/faq.md`.
- Copy only the items that are true for the released version. Never copy an item with `TODO(`.
- Use 6–10 questions in the words of a shop owner. Always answer:
  - Is it free?
  - Does it work with the block checkout and HPOS?
  - Does it send data to an external service?
  - Where do I get help?
- When the FAQ changes, change the user docs FAQ in the same pull request.

### 2.6 Other sections

- "External services": every service, data, time, reason, terms and privacy links (QUALITY.md §6). Write "This plugin connects to no external service" when there is none.
- "Changelog": only the entries of the current version. Move older entries to `changelog.txt` [S4]. The text matches `CHANGELOG.md` (DOCS-STYLE.md §4).
- "Screenshots": one caption per image, in the image order of `.wordpress-org/`.
- Video: put a YouTube URL on its own line to embed it [S4]. Use only DEXTORA setup videos.

### 2.7 Check

1. Run Plugin Check, category "Plugin Repo", on the built plugin. Result: 0 errors (QUALITY.md §6, [S85]). Plugin Check includes the readme checks.
2. Check by hand when Plugin Check is not available:
   - the first line is `=== Name ===` and equals `Plugin Name`;
   - all header fields of §2.1 are present; `Stable tag` equals the plugin version;
   - max. 5 tags; no default text from the readme template;
   - the short description is present and has max. 150 characters;
   - sections Description, Installation, Frequently Asked Questions, Changelog are present;
   - the file is under 10 KB.

## 3. Release cadence and freshness

- Update `Tested up to` after each WordPress major release: test the plugin on the new version, then change the header in `trunk` and in the stable tag. A readme-only change of `Tested up to` needs no new version [S4].
- Release each plugin at least every 6 months. A release needs a real change: a fix, a compatibility change, a translation or a new function.
- Never change a date or a version without a real change.
- Update `WC tested up to` in the main file with each release (QUALITY.md §5).

## 4. Ukrainian readme translation

Reason: on Ukrainian-locale searches the translated title and description get full weight, the English description almost none (§1).

1. Write the Ukrainian text of the name, short description, description and FAQ in `docs/i18n/readme-uk/<slug>.md`. Do it in the same pull request as the readme change.
   - Use natural modern Ukrainian (DOCS-STYLE.md §6).
   - Keep brand names, code and URLs unchanged. Name pattern: `DEXTORA <Функція> для <Країни>`.
   - Use the Ukrainian WooCommerce labels for statuses and screens.
2. After wordpress.org lists the plugin, open `https://translate.wordpress.org/projects/wp-plugins/<slug>/`. The readme strings are in the sub-project "Stable Readme" [S146].
3. Enter the prepared strings as suggestions for the locale `uk`.
4. Get the strings approved. DEXTORA requests the Project Translation Editor (PTE) role for `uk` after the first plugin is live ([ADR 0009](../decisions/0009-owner-defaults-for-open-questions.md) A8). Until then, a General Translation Editor of the Ukrainian team approves them. The request process is in the Polyglots handbook [S146] (details UNVERIFIED).
5. Check `https://uk.wordpress.org/plugins/<slug>/`: the page shows the Ukrainian text.
6. After each readme change in a release, enter the changed strings again.

The plugin strings (UI) are a separate sub-project ("Stable"). A language pack is made when enough strings are translated: 90 % per recent sources, 95 % per older sources (UNVERIFIED) [S146]. See [I18N.md](I18N.md).

## 5. GitHub

- Root `README.md`: one paragraph "what it is", the module table with status, links to `https://dextora.agency/en/plugins/`, the security policy and contributing rules.
- `plugins/<slug>/README.md`: the first line is the short description of the readme. Add links to the wordpress.org page, the user docs and the module spec.
- Repo description and topics: the owner approves them. GitHub allows max. 20 topics, lower case, with hyphens [S147]. Use max. 15 topics with the same terms as the readme tags.
- Releases: one GitHub Release per plugin tag `<slug>@<version>` (ARCHITECTURE.md §4). Title: `<Name> <version>`. Notes: the changelog entry, then links to the wordpress.org page and the user docs. Assets: zip, `SHA256SUMS`, attestation (QUALITY.md §5).

## 6. Support forum

The wordpress.org support forum is the main support channel ([ADR 0009](../decisions/0009-owner-defaults-for-open-questions.md) A4). The share of resolved threads is a ranking factor (§1).

| Item | Target (proposal; owner confirms) |
|---|---|
| First answer to a new thread | 2 working days |
| Thread with a confirmed fix or answer | Mark as resolved |
| Thread without a reply from the user for 14 days after our answer | Mark as resolved, with a note that the user can reopen it |
| Bug found in a thread | Open a GitHub issue and link it in the thread |
| Security report in a thread | Ask the user to use the private channel of [SECURITY.md](../../SECURITY.md). Do not discuss details in public. |

- Answer in the language of the user (Ukrainian or English).
- Never mark a thread as resolved without an answer.
- Ask for the support report of DEXTORA diagnostics, not for passwords or keys.

## 7. AI assistants

AI assistants (ChatGPT, Claude, Perplexity, Gemini, Copilot) find plugins through search indexes and read pages as plain HTML. See the research, §1–§2.

- Keep one set of facts: the module spec and the user docs are the source. `readme.txt`, `module.json`, the GitHub README and the site show the same facts.
- Keep the full English docs. Many assistant searches run in English, also for Ukrainian questions.
- Give a fact table on each plugin page: version, Tested up to, PHP, WooCommerce, HPOS, block checkout, license, price (free).
- Put the key text into the server HTML of the site page, not only into JavaScript.
- `llms.txt` is optional. No measured effect on citations.

## 8. What not to do

| Do not | Reason |
|---|---|
| Keyword stuffing: repeat terms in the name, short description, tags or description | Spam under guideline 12 [S1]. Stuffing also lowers AI citation in tests (research §2). |
| More than 5 tags, competitor names in tags or text | Guideline 12 [S1], [S4]. |
| Fake reviews, sockpuppet accounts, review swaps, rewards for reviews | Guideline 9 [S1]: plugin removal and author ban. Fake reviews are illegal in the US and the EU [S148]. |
| Review gating: ask only satisfied users for a review, or ask "Do you like the plugin?" first and show the review link only after "yes" | Distorts the rating; the FTC Endorsement Guides name it as deceptive [S148]. Ask all users the same neutral question, or nobody. |
| Review requests as admin-wide notices | Guideline 11 [S1], BUSINESS-FIT.md §4. One neutral link inside DEXTORA screens is the maximum. |
| A third-party trademark as the first word of the name or slug | Guideline 17 [S1]. |
| "Guarantees compliance" or similar claims | Guideline 9 [S1]. |
| Fake "updated" dates, empty releases | No real change; Google and assistants check freshness (research §2, §5). |
| Hidden text, different content for bots, AI-only pages | Google spam policies (research §5). |
| Promotion posts from undisclosed accounts on Reddit, forums or groups | Platform rules; disclose the DEXTORA affiliation (research §5). |
| Affiliate or tracking links in the readme | Guideline 12 [S1], BUSINESS-FIT.md §4. |

## 9. Sources

S1, S4, S5, S85, S145–S148 in [../SOURCES.md](../SOURCES.md).
