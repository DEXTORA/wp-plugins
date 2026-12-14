# New module checklist

Use this checklist for every new DEXTORA plugin. Do the steps in order. Do not skip a step.

Definition of Done for a module includes its user docs in `uk` and `en` ([../user/README.md](../user/README.md), [ADR 0011](../decisions/0011-user-docs-on-main-site.md)). A module without complete user docs is not done.

Definition of Done also includes the discovery texts ([DISCOVERY.md](DISCOVERY.md)): `readme.txt` by DISCOVERY.md §2, the Ukrainian readme text in `docs/i18n/readme-uk/<slug>.md` (§4), and the GitHub README row and release notes (§5). A module without them is not done.

## Step 1 — Fit and scope

- [ ] Read [BUSINESS-FIT.md](BUSINESS-FIT.md). Write which DEXTORA service the module supports and where it links.
- [ ] Check prior art on wordpress.org (free and paid features). Write how the module differs.
- [ ] Choose the market code and the slug by [ADR 0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md): market-agnostic `dextora-<product>`, provider-named `dextora-<provider>`, country-specific `dextora-<cc>-<function>` (ISO 3166-1 alpha-2, lower case; `eu` for EU-wide). Set the display name by the same ADR. Set `markets` and the default UI languages in the manifest (MODULE-API.md §4).
- [ ] For a new market: a market study exists ([../MODULES-REGISTRY.md §5](../MODULES-REGISTRY.md#5-other-markets--research-pending)).
- [ ] Check the slug with the plugin info API (`https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=<slug>`) and the naming rule ([ARCHITECTURE.md §2.1](ARCHITECTURE.md#21-naming-rule-trademarks)).
- [ ] For each external service: find the public API docs. If there are none, list what to request from the provider. Do not plan features on unverified APIs.

## Step 2 — Spec and threat model (gate G0)

- [ ] Copy [templates/module-spec.md](templates/module-spec.md) to `docs/modules/<id>.md`. Fill every section.
- [ ] Copy [templates/threat-model.md](templates/threat-model.md) to `docs/threat-models/<id>.md`. Fill it.
- [ ] Add the module's open questions to [../OPEN-QUESTIONS.md](../OPEN-QUESTIONS.md).
- [ ] Add sources to [../SOURCES.md](../SOURCES.md).
- [ ] Owner approves the spec and the threat model (pull request review). G0 passes.

## Step 3 — Design

- [ ] Module screens and order boxes added to the Figma page "WP Plugins · Admin" with the existing components ([UI.md](UI.md)).
- [ ] Owner approves the screens.

## Step 4 — Scaffold

- [ ] Create `plugins/<slug>/` from the scaffold in `packages/build` (header with `Requires Plugins`, bootstrap, manifest, `uninstall.php`, `readme.txt`, `CHANGELOG.md`, `zip-allowlist.txt`, tests folders, `.wordpress-org/`).
- [ ] Register CI path filters and the deploy job for the slug.
- [ ] Add the module to the core catalog JSON (next core release).
- [ ] Create the user docs folder `docs/user/<platform>/<slug>/` from [templates/user-docs/](templates/user-docs/): `module.json` and all required pages in `uk` and `en`, `draft: true` ([../user/README.md](../user/README.md)).
- [ ] Declare HPOS and blocks compatibility when the module touches orders or checkout.

## Step 5 — Build

- [ ] Follow [MODULE-API.md](MODULE-API.md), [SECURITY.md §9](SECURITY.md#9-secure-coding-rules), [I18N.md](I18N.md).
- [ ] Write the tests of the spec test plan with the code, including negative security tests (G1).
- [ ] Every pull request passes G1.
- [ ] Every pull request with a user-visible change (setting, screen, label, behavior, error message, hook) updates the user docs in the same pull request. "Docs check" passes.

## Step 6 — Release

- [ ] G2 passes on the protected tag.
- [ ] G4 passes before 1.0 (payment, installments, delivery, connectors).
- [ ] Release checklist ([QUALITY.md §5](QUALITY.md#5-release-checklist-per-plugin)) and wordpress.org submission checklist ([QUALITY.md §6](QUALITY.md#6-wordpressorg-submission-checklist)).
- [ ] `readme.txt` follows [DISCOVERY.md §2](DISCOVERY.md#2-readmetxt-rules): name with the task term, short description as a direct answer (≤ 150 characters), max. 5 tags, FAQ from the user docs, current changelog. Plugin Check "Plugin Repo": 0 errors.
- [ ] Ukrainian readme text ready in `docs/i18n/readme-uk/<slug>.md` ([DISCOVERY.md §4](DISCOVERY.md#4-ukrainian-readme-translation)).
- [ ] Root `README.md` module table updated; GitHub Release with notes ([DISCOVERY.md §5](DISCOVERY.md#5-github)).
- [ ] User docs complete for the release: no `TODO(`, `draft: true` removed from the pages to publish, `module.json` `status`, `version` and `distribution` set, `changelog.md` matches `CHANGELOG.md`.
- [ ] G3: owner approves the deploy.

## Step 7 — After release

- [ ] G5 controls active for the plugin (Dependabot, scans, advisories).
- [ ] Ukrainian readme strings entered on translate.wordpress.org ([DISCOVERY.md §4](DISCOVERY.md#4-ukrainian-readme-translation)).
- [ ] Support forum watched by the SLA of [DISCOVERY.md §6](DISCOVERY.md#6-support-forum); `Tested up to` and the release cadence kept ([DISCOVERY.md §3](DISCOVERY.md#3-release-cadence-and-freshness)).
- [ ] ADRs written for the decisions made during the build.
