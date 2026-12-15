# AI visibility for the DEXTORA WooCommerce plugin family — research report

## Decisions

| Date | Decided by | Decision | Effect on this report |
|---|---|---|---|
| 2026-12-14 | owner | All AI bots are allowed on dextora.agency: search bots, user fetchers and training bots (`GPTBot`, `ClaudeBot`, `Google-Extended`, `CCBot` included). | §4.1 P1 "Decide on training bots" is closed: allow all. The P0 HTTP 429 fix stays open until each bot gets HTTP 200. |

Repo rules made from §3 and §5 of this report: [../handbook/DISCOVERY.md](../handbook/DISCOVERY.md). The text below the decisions is the original report, unchanged.

Date: 2026-12-14. Scope: ChatGPT (incl. ChatGPT search), Perplexity, Claude, Gemini, Google AI Overviews / AI Mode, Microsoft Copilot; wordpress.org plugin directory.

Evidence labels used in this report:

- **[DOC]** — the platform documents it (primary source).
- **[CODE]** — the platform source code shows it (primary source).
- **[STUDY n=…]** — a third-party measurement. Correlation only, unless the study says otherwise.
- **[OPINION]** — expert or vendor opinion, or my recommendation. Not proven.

---

## 1. How each system finds and selects sources

### 1.1 Summary table

| System | Crawler / fetcher (robots.txt token) | Index source | Live fetch? | Control |
|---|---|---|---|---|
| ChatGPT search | `OAI-SearchBot` (search index), `ChatGPT-User` (user-initiated fetch), `GPTBot` (training only) | Own index (OAI-SearchBot) + third-party search providers; studies show strong Bing overlap | Yes, `ChatGPT-User` | robots.txt for OAI-SearchBot; `noindex` meta |
| Perplexity | `PerplexityBot` (index), `Perplexity-User` (user fetch) | Own index | Yes, `Perplexity-User` (generally ignores robots.txt) | robots.txt for PerplexityBot |
| Claude | `Claude-SearchBot` (search), `Claude-User` (user fetch), `ClaudeBot` (training) | Web search provider is Brave Search (subprocessor list, March 2025) | Yes, `Claude-User` | robots.txt per bot; Crawl-delay supported |
| Google AI Overviews / AI Mode | `Googlebot` (normal Search crawl) | Google Search index; core ranking systems + "query fan-out" | No separate AI bot | Search Console "Search generative AI" control; `nosnippet`, `max-snippet`, `noindex` |
| Gemini app / Vertex AI grounding | `Googlebot` crawl; `Google-Extended` token controls training and non-Search grounding | Google Search index | — | `Google-Extended` in robots.txt |
| Microsoft Copilot / Bing AI answers | `bingbot` | Bing index | — | robots.txt; IndexNow for fast updates |

### 1.2 Details and sources

**OpenAI / ChatGPT**

- [DOC] `OAI-SearchBot` surfaces sites in ChatGPT search. "Sites that are opted out of OAI-SearchBot will not be shown in ChatGPT search answers" (they may still show as navigational links). Changes take about 24 h. IP list: `openai.com/searchbot.json`. Source: https://developers.openai.com/api/docs/bots
- [DOC] `ChatGPT-User` fetches pages for user requests and GPT Actions; "robots.txt rules may not apply". It does not control search eligibility. `GPTBot` = training only; blocking it does not remove a site from ChatGPT search. Same source.
- [DOC] Publishers FAQ: any public site can appear; do not block OAI-SearchBot; ChatGPT adds `utm_source=chatgpt.com` to referral links. ChatGPT can also get URLs "from a third-party search provider". Source: https://help.openai.com/en/articles/12627856-publishers-and-developers-faq
- [STUDY n=100 queries, Feb 2025] Seer Interactive: 87% of SearchGPT citations matched Bing top results; Google match 56%. Small sample, early product. https://www.seerinteractive.com/insights/87-percent-of-searchgpt-citations-match-bings-top-results
- [STUDY 10M+ prompts, 20M fan-out queries, Feb 2026] Peec AI: for non-English prompts, 43% of ChatGPT fan-out searches ran in English; 78% of non-English sessions had at least one English search. Peec notes later model versions changed fan-out behaviour. https://peec.ai/blog/chatgpt-searches-in-english-even-when-you-don-t
  - Meaning for DEXTORA: a Ukrainian prompt can still retrieve English pages. Keep full EN docs, not only UK.

**Perplexity**

- [DOC] `PerplexityBot` "is designed to surface and link websites in search results"; not used for model training. `Perplexity-User` fetches for user questions and "generally ignores robots.txt rules". IP lists: `perplexity.ai/perplexitybot.json`, `perplexity.ai/perplexity-user.json`. Changes take up to 24 h. https://docs.perplexity.ai/guides/bots

**Anthropic / Claude**

- [DOC] Three bots: `ClaudeBot` (training), `Claude-User` (fetch for a user query; blocking it "prevents our system from retrieving your content in response to a user query"), `Claude-SearchBot` (indexing for search). All honour robots.txt; Crawl-delay is supported; IP blocking is not a reliable opt-out. https://support.claude.com/en/articles/8896518
- [DOC, indirect] Anthropic added "Brave Search" (purpose: web search) to its subprocessor list on 2025-03-19; independent tests matched Claude citations to Brave results. https://techcrunch.com/2025/03/21/anthropic-appears-to-be-using-brave-to-power-web-searches-for-its-claude-chatbot/ , https://simonwillison.net/2025/Mar/21/anthropic-use-brave/
  - Meaning: the site must also be indexed by Brave. Brave has no webmaster console; it finds pages through its own crawl and browser signals [OPINION].

**Google AI Overviews / AI Mode / Gemini**

- [DOC] AI features use retrieval from the Search index ("grounding") with core ranking systems and "query fan-out". Requirement: page indexed and eligible for a snippet. "No special files or markup" are needed; llms.txt is ignored by Google Search; structured data is not required for AI features. Google lists "chasing inauthentic mentions" and "chunking/rewriting for AI" as unnecessary. https://developers.google.com/search/docs/appearance/ai-features
- [DOC] Google, 2025-05-21: technical basics (Googlebot not blocked, HTTP 200, indexable content), unique people-first content, structured data must match visible text, images/video help; `nosnippet`, `data-nosnippet`, `max-snippet`, `noindex` limit AI use. https://developers.google.com/search/blog/2025/05/succeeding-in-ai-search
- [DOC] `Google-Extended` controls training and grounding in products other than Search (e.g. Gemini apps, Vertex AI). It "doesn't impact a site's inclusion in Google Search". AI Overviews / AI Mode use the separate Search Console control. https://developers.google.com/crawling/docs/google-extended
  - Meaning: do NOT block `Google-Extended` if DEXTORA wants Gemini app answers to use its pages.
- [DOC] Search Console "Generative AI" performance report (announced 2026-06-03; all sites since 2026-08-31): impressions for AI Overviews + AI Mode. https://developers.google.com/search/blog/2026/06/gen-ai-performance-reports , https://support.google.com/webmasters/answer/16984139

**Microsoft Bing / Copilot**

- [DOC] Bing Webmaster Tools "AI Performance" (public preview 2026-02-10): total citations, cited pages, grounding queries, page-level citations, trends for Copilot, Bing AI summaries and "select partner integrations". Bing advice: keep content current, use IndexNow, clear headings/tables/FAQ sections, support claims with data. https://blogs.bing.com/webmaster/February-2026/Introducing-AI-Performance-in-Bing-Webmaster-Tools-Public-Preview
- [DOC] June 2026 update added intents, topics, citation share, compare. https://blogs.bing.com/search/June-2026/New-AI-Visibility-Insights-in-Bing-Webmaster-Tools-Intents-Topics-Citation-Share-Compare

**Effect of HTTP 429 (the current DEXTORA hosting issue)**

- [DOC] Google treats 429 like a server error: crawl rate drops, and long-lasting errors can remove URLs from the index. https://developers.google.com/search/docs/crawling-indexing/http-network-errors
- [OPINION, high confidence] For AI search bots a 429 is the same as a block: the page cannot be indexed or fetched, so it cannot be cited. The `ChatGPT-User` / `Claude-User` / `Perplexity-User` live fetches also fail, so the assistant answers from other sites (wordpress.org, GitHub, competitors).

---

## 2. What correlates with citation / recommendation

All items below are correlation studies unless noted. None proves cause.

| Finding | Label / sample / date | Link |
|---|---|---|
| Off-site brand web mentions had the strongest correlation with AI Overview brand visibility (Spearman 0.664); brand anchors 0.527; brand search volume 0.392; backlinks only 0.218; DR 0.326. Top quartile by mentions: avg 169 AIO mentions; bottom half: 0–3. 26% of brands had zero. | [STUDY 75k brands, May 2025] Ahrefs | https://ahrefs.com/blog/ai-overview-brand-correlation/ |
| Google page-one rank correlated with brand mentions in GPT-4o answers (~0.65); Bing rank ~0.5–0.6; backlinks weak. | [STUDY 10k questions, finance+SaaS, Jan 2025] Seer | https://www.seerinteractive.com/insights/what-drives-brand-mentions-in-ai-answers |
| AI Overview citations from organic top 10: 76% (Jul 2025, 1.9M citations). Re-measured with better parsing: 38% top 10, ~37% outside top 100 (863k SERPs, ~4M URLs). Shift linked to query fan-out. | [STUDY] Ahrefs | https://ahrefs.com/blog/search-rankings-ai-citations/ , https://ahrefs.com/blog/ai-overview-citations-top-10/ |
| ChatGPT citations: referring domains = strongest predictor (≤2.5k RD → 1.6–1.8 citations; >350k RD → 8.4); traffic matters only above ~190k visits/month; domains with many Reddit/Quora mentions ~4x more likely cited; review-site profiles (Trustpilot, G2, Capterra) ~3x; llms.txt negligible. | [STUDY 129k domains, 216k pages, 20 niches, 2025] SE Ranking | https://seranking.com/blog/chatgpt-citation-factors/ |
| "Best X" blog lists = 43.8% of page types in ChatGPT sources (snapshot ~2025). Self-promotional lists (publisher ranks own product first) cited less, esp. by ChatGPT. Listicle share in ChatGPT falling (Seer: 17.8% Nov 2025 → 15.5% Jan 2026). | [STUDY 26,283 URLs] Ahrefs; Seer (2M+ citations); Peec AI | https://ahrefs.com/blog/best-lists-research/ |
| AI assistants cite pages ~25.7% "fresher" than organic SERP pages (1064 vs 1432 days); last-update gap 13.1%. ChatGPT strongest preference; AI Overviews slightly older than organic. | [STUDY 17M citations, 7 platforms, Jul 2025] Ahrefs | https://ahrefs.com/blog/do-ai-assistants-prefer-to-cite-fresh-content/ |
| YouTube = most cited domain in AI Overviews: 5.6% of all cited URLs (Ahrefs); in 29.5% of AIOs (BrightEdge); 37% of AIO / 27% of AI Mode answers with sources (Profound). Different bases. | [STUDY 2025–2026] | https://www.tryprofound.com/blog/youtube-is-the-most-cited-domain-in-google-ai-overviews-and-ai-mode |
| Reddit = top cited source in Perplexity and AI Overviews; ChatGPT leaned to Wikipedia (Aug 2024–Jun 2025). ChatGPT Reddit share fell from ~60% of answers to ~10% in Sep 2025 — high volatility. | [STUDY] Profound | https://www.tryprofound.com/blog/ai-platform-citation-patterns |
| Citations churn: ~37,500 citations tracked daily for 20 days across 5 tools; brand mentions more stable than URL citations; "best X" questions least stable; Gemini 64% / Copilot 53% of answers had no citation. | [STUDY] Ahrefs | https://ahrefs.com/blog/how-stable-are-ai-citations/ |
| GEO lab study: adding quotations (+40.9% position-adjusted word count), statistics (+30.6%), fluency (+28.0%), citing sources (+27.5%); keyword stuffing −8.3%. "Cite sources" lifted rank-5 sources +115.1% and lowered rank-1 −30.3%. On live Perplexity: quotations +20.7%, statistics +8.7%. | [STUDY GEO-bench 10k queries; KDD 2024] Aggarwal et al. | https://arxiv.org/abs/2311.09735 |
| WordPress-plugin answers: wordpress.org supplied only 6.4% of attribution; a vendor blog was the most cited domain. | [STUDY n=60 answers, method unclear — low confidence] softrecs.com | https://softrecs.com/index/attribution-01/ |

### Unproven or disproven

- **llms.txt** (proposal: https://llmstxt.org, 2024).
  - [DOC] Google Search ignores it (ai-features page above).
  - [STUDY ~300k domains, 2025] SE Ranking: no correlation with AI citations; removing the feature improved the model. https://seranking.com/blog/llms-txt/
  - [STUDY 137k domains, May 2026] Ahrefs: 97% of llms.txt files got zero requests; AI retrieval bots ~1% of the requests. https://ahrefs.com/blog/llmstxt-study/
  - Conclusion: optional, very low cost, low value. Main real reader = coding agents (useful for a developer-docs site).
- **Schema markup as an AI ranking factor**: [DOC] Google says not required for AI features. No good study shows a causal effect [OPINION].
- **"AI-only" pages, chunking, Markdown copies**: [DOC] Google lists them as unnecessary.
- **GEO lab results on live engines**: effects on real ChatGPT/Google are not proven; the live Perplexity test showed smaller gains.

---

## 3. wordpress.org plugin directory

### 3.1 Ranking factors — from the source code [CODE]

Source: `class-plugin-search.php`, WordPress/wordpress.org repository: https://github.com/WordPress/wordpress.org/blob/trunk/wordpress.org/public_html/wp-content/plugins/plugin-directory/class-plugin-search.php (read 2026-12-14).

Search runs on Elasticsearch (Jetpack Search). Text relevance is multiplied by these function-score factors (`score_mode` default = multiply; `max_boost` removed):

1. **Text match, field boosts**:
   - title n-gram match ×2;
   - title + slug "most_fields" match ×5 (strongest single text signal);
   - excerpt (short description) + description + tags ×2;
   - author ×3;
   - base match on all content ×0.1.
2. **Last update** (`plugin_modified`): exp decay, origin today, offset 180 days, scale 360 days, decay 0.5. Updated within 6 months = no loss; ~18 months old = half weight.
3. **Tested up to** (`tested`): exp decay from current WP major, offset 0.1, scale 0.4, decay 0.6. Being one major version behind already costs score.
4. **Active installs**: `log2p` × 0.375, plus an extra decay for plugins under 1M installs. Big incumbents get a strong lead.
5. **Support threads resolved (%)**: `log2p` × 0.25.
6. **Rating**: `sqrt` × 0.25. Review count is not used.
7. **Locale**: on non-English locales (e.g. uk.wordpress.org, Ukrainian dashboard), localized title/excerpt/description get full weight. The English description field gets ×0.00001 and the English title ×0.5. The code comment says this corrects BM25 scale, because most plugins have no translation. Effect: a Ukrainian-translated readme (via translate.wordpress.org) has a large search advantage on Ukrainian-locale searches.

Secondary analysis of the same code (Jean Galea, 2026-07-16) and meta-trac ticket #8298 (proposal to cap the install boost): https://jeangalea.com/wordpress-plugin-search-gaming/

### 3.2 readme.txt — documented rules [DOC]

Source: https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/ (updated 2026-03-11) and Detailed Plugin Guidelines https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ (updated 2026-03-11).

- Short description: max 150 characters, no markup; it is the line under the name and is cut after 150.
- Tags: 1–5. Guideline 12: "use of over 5 tags total", tags of competitors, keyword stuffing, unnecessary affiliate links = spam. A WooCommerce extension may use the tag `woocommerce`. Tags unique to one plugin are not shown.
- Tested up to: major version only, numbers only.
- Stable tag: a version number; `trunk` is prohibited for new plugins. All listing text comes from the readme in the stable tag folder.
- File size: over 10 KB may cause errors. Description "should not be a sales pitch". FAQ "should actually address issues". Keep only the current changelog in the readme; move the rest to `changelog.txt`. Link in-depth docs to your own site.
- Videos: a YouTube URL on its own line embeds.
- Guideline 17: a slug must not start with another brand (WayForPay, monobank). Use "… for WayForPay" format.
- Guideline 9: a plugin must not imply it can "create, provide, automate, or guarantee legal compliance". Relevant for B2B / invoices / fiscal wording.

### 3.3 readme best practices for DEXTORA [OPINION, based on 3.1–3.2]

1. Put the main query phrase in the plugin name (title + slug get ×5): e.g. "DEXTORA Payments for WayForPay" already holds "WayForPay" and "Payments". Add "WooCommerce" to the name where the name length permits.
2. Write the 150-char short description as a direct answer: what it does + for whom + key term ("WayForPay card payments, Apple Pay and Google Pay for WooCommerce stores in Ukraine").
3. Use 5 tags: `woocommerce` + 4 functional terms (e.g. `wayforpay`, `payment gateway`, `ukraine`, `apple pay`). No competitor names.
4. Release on a schedule: at least one real release every 6 months; bump "Tested up to" within days of each WP major release.
5. Answer every support thread and mark it resolved.
6. Translate readme + strings to Ukrainian on translate.wordpress.org; request PTE (Project Translation Editor) rights for the DEXTORA plugins.
7. FAQ section: real questions in user words ("Does it support WooCommerce HPOS?", "Does it support Checkout block?", "Does it work with Nova Poshta?").
8. Ask real users for reviews in a neutral way (no rewards).

### 3.4 How LLMs use wordpress.org pages

- [OPINION, medium confidence] wordpress.org plugin pages rank well in Google and Bing for "<feature> plugin" queries, so they enter the AI retrieval set through normal search. Assistants read the readme text (description, FAQ, installs, rating, last updated, tested-up-to) from the page as plain HTML.
- [STUDY n=60, low confidence] In one small test, wordpress.org was only 6.4% of attributions for plugin questions; vendor blogs and listicles were cited more. So the listing alone is not enough; third-party pages count.
- [OPINION] Stale signals on the page ("not tested with the latest 3 major releases" banner, low installs) are visible to the model and can reduce recommendation.

---

## 4. Prioritized action plan for DEXTORA plugins

Priority: P0 = blocks everything, P1 = high value, P2 = medium, P3 = optional.

### 4.1 Technical

| P | Action | Why / evidence |
|---|---|---|
| P0 | Fix the HTTP 429 in the hosting panel (adm.tools). Allow at least: `Googlebot`, `bingbot`, `OAI-SearchBot`, `ChatGPT-User`, `PerplexityBot`, `Perplexity-User`, `Claude-SearchBot`, `Claude-User`, `Applebot`, `DuckDuckBot`, `facebookexternalhit`. Verify by the official IP lists (OpenAI, Perplexity JSON files; Google/Bing reverse DNS), not only the user-agent string. Use a rate limit, not a block. | [DOC] OAI-SearchBot opt-out = no ChatGPT search answers; Google treats 429 as server error. |
| P0 | Test after the fix: `curl -A "<UA>"` for each bot to `/en/plugins/…` and `/robots.txt` → expect 200. Check server logs for real bot hits after 1–2 weeks. | [OPINION] |
| P1 | robots.txt: allow all search bots above. Decide on training bots (`GPTBot`, `ClaudeBot`, `Google-Extended`, `CCBot`) as an owner decision. For a free-plugin family, allowing them helps future model knowledge of the brand [OPINION]. Keep `Google-Extended` allowed for Gemini app grounding [DOC]. | [DOC] bot docs above |
| P1 | Sitemaps: include all `/uk|en/plugins/<platform>/<slug>/` URLs with `lastmod` = real change date. Submit in GSC and Bing Webmaster Tools. | [DOC] Google, Bing |
| P1 | IndexNow on each plugin page change and each release (site already uses IndexNow). | [DOC] Bing AI Performance post: freshness + IndexNow |
| P1 | Server-side HTML: the plugin pages must show all key text (name, description, version, tested-up-to, requirements, FAQ, changelog) in the initial HTML, not only after JS. AI fetchers often do not run JS [OPINION, high confidence]. | — |
| P2 | Structured data on each plugin page: `SoftwareApplication` (`name`, `applicationCategory: BusinessApplication`, `operatingSystem: "WordPress 6.x, WooCommerce 9.x"`, `softwareVersion`, `offers.price: 0`, `downloadUrl` → wordpress.org, `sameAs` → wordpress.org + GitHub, `author/publisher` → Organization DEXTORA). Google rich result needs `aggregateRating` or `review`: use only real ratings, and only when they show on the page. `FAQPage` markup: OK for matching visible FAQ, but no rich result expected (FAQ/HowTo rich results reduced in 2023 and later dropped). `HowTo`: no Search benefit. | [DOC] https://developers.google.com/search/docs/appearance/structured-data/software-app ; https://developers.google.com/search/blog/2023/08/howto-faq-changes |
| P2 | Page structure: one H1 = plugin name; first paragraph = 1–2 sentence answer; table of facts (version, tested up to, PHP, HPOS, Checkout block, license GPL, price free, last update); headings in question form; FAQ; changelog with dates. | [DOC] Bing advice (headings, tables, FAQ); [STUDY] GEO (statistics, sources) |
| P2 | hreflang uk/en + x-default; canonical per language. Keep EN complete (ChatGPT fan-outs often run in English). | [STUDY] Peec AI |
| P3 | `llms.txt` at site root listing plugin docs (Markdown links). Low cost; value mainly for coding agents. Do not expect citation gains. | [STUDY] SE Ranking, Ahrefs |

### 4.2 Content (on dextora.agency)

| P | Action | Notes |
|---|---|---|
| P1 | One docs page per plugin per language with real facts: requirements, setup steps with screenshots, settings table, compatibility (HPOS, Checkout block, PHP versions), known limits, changelog with dates. | Facts only; owner-confirmed. |
| P1 | Task-answer pages (UA + EN), one task each: "How to accept WayForPay payments in WooCommerce", "How to set up installments (оплата частинами) in WooCommerce", "How to issue invoices for legal entities (B2B) in WooCommerce for Ukraine", "How to add Nova Poshta / Ukrposhta delivery in WooCommerce". Each: short direct answer first, steps, table, links to plugin + docs. | Mirrors fan-out queries [OPINION]; GEO: add numbers/sources [STUDY]. |
| P1 | Honest comparison pages: "WayForPay plugins for WooCommerce compared" including competitor plugins (CatCode, Zlatnyk, ELEMENTARNO, official modules if any), with a disclosed method, feature table, last-checked date. Do not always rank DEXTORA first; show where others fit better. | [STUDY] self-promotional lists cited less; comparison/"best X" pages cited often. |
| P2 | Public changelog / release notes page and a "what's new" post per meaningful release. Update `dateModified` only on real change. | [STUDY] freshness; Google warns against fake date changes. |
| P2 | Short YouTube setup videos per plugin (UA + EN), linked from readme (auto-embed) and docs. | [STUDY] YouTube top cited domain in AIO. |
| P2 | Add original data where it exists (e.g. checkout steps count, test results) and cite primary sources (WayForPay docs, NBU rules). | [STUDY] GEO stats/quotes/sources. |

### 4.3 Off-site

| P | Action | Notes |
|---|---|---|
| P1 | wordpress.org listing quality (section 3.3): name, 150-char answer, 5 tags, FAQ, screenshots, video, UK translation, "Tested up to" current, quick support with resolved threads. | [CODE] ranking factors |
| P1 | GitHub `DEXTORA/wp-plugins`: README per plugin with the same one-line answer, install link to wordpress.org, docs link; repo description + topics (`woocommerce`, `wordpress-plugin`, `wayforpay`, `ukraine`, `payment-gateway`); GitHub Releases with notes; link back to dextora.agency. | GitHub pages rank and get cited for developer queries [OPINION]. |
| P1 | Partner pages: ask WayForPay (and banks/installment providers, delivery services) to list the plugin on their "CMS modules / integrations" page. A link from the provider is the strongest trust mention for "WayForPay WooCommerce" queries [OPINION]. Respect their trademark rules. | Search found no official WayForPay WooCommerce module page in results. |
| P2 | Community presence by real people, disclosed affiliation: DOU.ua (article "how we built…", forum answers), Ukrainian WordPress/WooCommerce Telegram and Facebook groups, r/woocommerce and r/Wordpress answers where the plugin solves the asked problem, WordPress.org forums. | [STUDY] Reddit/Quora mentions ~4x (SE Ranking); brand mentions = strongest AIO correlate (Ahrefs). |
| P2 | Third-party listicles/reviews: pitch UA e-commerce blogs and WP review sites ("best payment plugins for WooCommerce in Ukraine"). Provide facts and a demo; no paid placement without a "sponsored" label. | [STUDY] "best X" lists heavily cited. |
| P3 | Profiles on software directories that allow free tools (e.g. Product Hunt launch, AlternativeTo, Clutch for the agency). | [STUDY] review-site profiles ~3x (SE Ranking), correlation only. |

### 4.4 Measurement

| P | Action | Source |
|---|---|---|
| P1 | GA4: use the native "AI Assistant" channel (added May 2026) plus a custom channel group with a source regex, placed above Referral: `chatgpt\.com|chat\.openai\.com|perplexity\.ai|claude\.ai|gemini\.google\.com|copilot\.microsoft\.com|bing\.com/chat|deepseek|grok|meta\.ai`. Mark plugin-page and download clicks as events. | https://www.searchenginejournal.com/google-analytics-adds-ai-assistant-as-default-channel-group/574974/ |
| P1 | Google Search Console → Performance → Generative AI report (AI Overviews + AI Mode impressions). | https://support.google.com/webmasters/answer/16984139 |
| P1 | Bing Webmaster Tools → AI Performance (citations, grounding queries, cited pages). | Bing blog above |
| P1 | Server logs: count hits by bot UA (OAI-SearchBot, ChatGPT-User, PerplexityBot, Perplexity-User, Claude-SearchBot, Claude-User) and status codes. First check after the 429 fix. | — |
| P2 | Prompt tracking: a fixed list of ~30 prompts in UK, RU and EN ("плагін WayForPay для WooCommerce", "how to add installments to WooCommerce Ukraine", …), run monthly in ChatGPT, Perplexity, Claude, Gemini, Google AI Mode, Copilot; record mention (yes/no), position, cited URLs. Run each prompt several times: answers churn. Paid tools (Ahrefs Brand Radar, Semrush, Peec AI, Profound) are optional. | [STUDY] Ahrefs citation stability |
| P2 | wordpress.org stats: active installs, downloads, rating, support resolved %, search position for 10 key phrases on wordpress.org and uk.wordpress.org. | — |

---

## 5. What NOT to do

| Do not | Policy / reason |
|---|---|
| Fake reviews, review swaps, sockpuppet accounts, rewards for reviews | wordpress.org Guideline 9 (sockpuppeting, "compensating … for reviews") → plugin removal, author ban. FTC rule on fake reviews (US, in force Oct 2024); EU Directive 2019/2161 bans fake reviews. |
| Over 5 tags, competitor names in tags, repeated keywords in readme | wordpress.org Guideline 12 (spam). GEO study: keyword stuffing −8.3%. |
| Slug starting with "wayforpay-", "monobank-" etc. | wordpress.org Guideline 17 (trademarks). |
| Claims that a plugin "guarantees" legal / tax / fiscal compliance | wordpress.org Guideline 9. Also owner rule: only confirmed facts. |
| Hidden text, cloaking (different content for bots), AI-only pages | Google spam policies (cloaking, hidden text): https://developers.google.com/search/docs/essentials/spam-policies ; Google AI-features page: no AI-specific pages needed. |
| Mass AI-written pages for every city/keyword | Google "scaled content abuse" policy (same link). Owner rule: no geo pages. |
| Fake "updated" dates without real change | Google (Mueller) warns; Ahrefs freshness study notes it. |
| Planting promotional posts on Reddit/forums from fake or undisclosed accounts | Reddit content policy (spam, ban evasion); Google AI-features page lists "inauthentic mentions" as not useful. Disclose affiliation. |
| Self-ranked "best" lists as the only comparison content | [STUDY] self-promotional lists are cited less by ChatGPT. |
| Blocking `OAI-SearchBot`, `PerplexityBot`, `Claude-SearchBot`, `Googlebot`, `bingbot` (incl. the current 429) | [DOC] blocks AI search inclusion. |
| Paying for "GEO guarantees" or llms.txt as a main tactic | [STUDY] no measured effect. |

---

## Key sources

1. OpenAI crawlers — https://developers.openai.com/api/docs/bots ; Publishers FAQ — https://help.openai.com/en/articles/12627856-publishers-and-developers-faq
2. Google AI features and your website — https://developers.google.com/search/docs/appearance/ai-features ; Google-Extended — https://developers.google.com/crawling/docs/google-extended
3. wordpress.org search code — https://github.com/WordPress/wordpress.org/blob/trunk/wordpress.org/public_html/wp-content/plugins/plugin-directory/class-plugin-search.php ; Guidelines — https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
4. Ahrefs, 75k brands (mentions vs AIO) — https://ahrefs.com/blog/ai-overview-brand-correlation/
5. Bing AI Performance — https://blogs.bing.com/webmaster/February-2026/Introducing-AI-Performance-in-Bing-Webmaster-Tools-Public-Preview
6. Perplexity bots — https://docs.perplexity.ai/guides/bots ; Anthropic bots — https://support.claude.com/en/articles/8896518
7. GEO paper — https://arxiv.org/abs/2311.09735
8. SE Ranking ChatGPT factors — https://seranking.com/blog/chatgpt-citation-factors/ ; llms.txt — https://seranking.com/blog/llms-txt/ ; Ahrefs llms.txt — https://ahrefs.com/blog/llmstxt-study/

Limits of this report: most citation studies come from SEO tool vendors (Ahrefs, SE Ranking, Profound, Seer, Peec AI) that sell AI-visibility tools. They are correlational, mostly English/US data, and AI engines change often (several studies note big shifts after model updates). No study covers Ukrainian-language WooCommerce queries.
