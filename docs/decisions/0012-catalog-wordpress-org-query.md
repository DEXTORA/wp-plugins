# 0012. Catalog: static file plus a wordpress.org author query

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner
- Changes: ARCHITECTURE.md §7 (the catalog is no longer only the static file)

## Context

The core catalog was a static JSON file inside the core release (ARCHITECTURE.md §7). A new module on wordpress.org then needs a new core release before the catalog shows it. The owner wants new modules to appear without a core release. The catalog already reads version data from the wordpress.org API when the admin opens it [S2].

## Decision

1. The core keeps the bundled static catalog `catalog/modules.json`. It holds the curated data: description, markets, category, platform, service link.
2. When the admin opens the catalog screen, the core queries the wordpress.org Plugins API for all plugins of the author `dextora`:
   - Endpoint: `https://api.wordpress.org/plugins/info/1.2/?action=query_plugins&request[author]=dextora&...` [S2]. The host and the path are constants.
   - Request: `wp_safe_remote_get()`, timeout 10 s, no redirects, response size limit 1 MiB, `sslverify` on, fixed user agent `DEXTORA-Catalog/1.0`.
   - The request carries no site data: no site URL, no store country, no list of installed plugins.
   - Cache: transient `dextora_catalog_wporg`, 12 hours. A failure is not cached.
   - No request on other screens, in cron or on the front end.
3. Merge rules:
   - A static entry with a wordpress.org listing gets the wordpress.org version.
   - A static entry without a wordpress.org listing shows as "planned", without an install action.
   - A wordpress.org plugin that the static file does not list appears in the catalog automatically. Its market comes from a tag (convention below); without a market tag it shows under "All markets" only.
   - The core plugin `dextora` itself is not a catalog entry.
4. Market tag convention: a module readme can carry the tag `dextora-market-<cc>` (ISO 3166-1 alpha-2, lower case, or `eu`) or `dextora-market-all`. `dextora-market-all` gives `markets = ["*"]` and overrides the country tags.
5. Data from the API is untrusted:
   - Only slugs `dextora` or `dextora-<2–32 of a-z0-9->` are accepted. Other slugs are dropped.
   - The answer must be a JSON object with a `plugins` list (schema check). The core reads max. 100 entries.
   - Name: tags stripped, plain text, max. 120 characters. Short description: `wp_kses()` with `<strong>` and `<em>` only, max. 300 characters. Homepage: https only. Versions: digits and dots only, else the entry is dropped.
   - The core checks the cached copy again on each read.
   - Install still downloads only from the `downloads.wordpress.org` allowlist (flow 5-S).
6. Failure (network error, HTTP status other than 200, too large, bad JSON, schema error): the catalog shows the static list without "planned" marks. The core writes the log line `core.catalog.remote_failed` with the reason code.

## Consequences

- A new module shows in the catalog the same day that wordpress.org approves it. Its description and markets come from wordpress.org until the next core release adds it to the static file.
- "Planned" modules of the static file are visible, so the admin sees the roadmap of the store market.
- The core makes one more outbound request type. Threat model: flow 5 rows 5-T2, 5-I, 5-D and requirement SR-CORE-47 (test T-CORE-56).
- The plugin readme lists the request in the "External services" section (wordpress.org guideline 7 [S1]).

## Sources

S1, S2 in [../SOURCES.md](../SOURCES.md).
