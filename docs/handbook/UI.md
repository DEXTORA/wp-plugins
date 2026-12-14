# Admin UI principles and components

This file applies to every DEXTORA plugin. It specifies screens, states and components. It does not specify visuals.
Visuals come from the Figma page **"WP Plugins · Admin"** in the site design system file `02ysdFUOayuisr6JsE8xQO` (https://www.figma.com/design/02ysdFUOayuisr6JsE8xQO). Do not invent colours, type or spacing in code; use the tokens from Figma.

## 1. Technology

Decision: a React admin app built with `@wordpress/scripts`, using `@wordpress/components`, `@wordpress/data`, `@wordpress/api-fetch`, themed with DEXTORA design tokens (CSS custom properties from the Figma variables).

| Criterion | React + @wordpress/components | PHP templates |
|---|---|---|
| Schema-driven forms | One renderer for all modules | PHP renderer plus custom JS for conditions and live checks |
| Accessibility | Components with keyboard and ARIA patterns | All patterns by hand |
| Match with Figma | Component set maps to Figma components | Every screen by hand |
| WooCommerce fit | Same stack as WooCommerce blocks (needed anyway for block checkout) | Classic only |
| Build step | Required | None |
| Bundle | WordPress packages are script dependencies; our bundle stays small | None |

Reason for React: one renderer for all module settings, tested accessible components, the same stack as the block checkout integrations. The cost is the build step; CI owns it. Ship the source with the zip or link the public repo (guideline 4 [S1]).

Exception: WooCommerce gateway and shipping method settings (enable, title, description) stay in the standard WooCommerce screens. They link to the DEXTORA module screen for credentials and advanced options.

## 2. Principles

1. One top-level menu "DEXTORA". Modules add screens under it, never their own top-level menu.
2. White, calm UI. One primary action per screen.
3. Schema first: modules describe settings; the core renders them (MODULE-API.md §6).
4. Every screen has the states: loading (skeleton), empty, error (with fix and request id), no permission, success.
5. No remote assets, no iframes (guideline 8 [S1]).
6. Notices only on DEXTORA screens and the Plugins screen (guideline 11 [S1]).
7. Plain language, short labels, help text under fields. All strings translatable (I18N.md).

## 3. Screens

| Screen | Main components |
|---|---|
| Dashboard | Module status cards, "needs attention" list, diagnostics summary, "Need custom work? DEXTORA" link (BUSINESS-FIT.md) |
| Modules (catalog) | Filter tabs (all, installed, active), category filters, **market filter** (§3.1), module card (icon, name, text, market badge, status badge, main action, docs link), action progress, error state |
| Module screen | Tabs per settings section, typed fields (MODULE-API.md §6), secret field, copyable read-only field (callback URLs), save bar with dirty state, inline errors, "Need setup or custom work?" block, module panels (MODULE-API.md §9) |
| Logs | Table (time, level, module, code, message, order link), filters (module, level, date, order id, request id), detail drawer with JSON context, export CSV (redacted), clear by module |
| Diagnostics | Check list (pass/warn/fail, text, fix link), "Run remote checks", "Copy support report" |
| Settings (core) | Log retention, debug, data on uninstall, encryption key status, telemetry checkbox (TELEMETRY.md) |
| Onboarding wizard | Steps: welcome → shop profile (country from `woocommerce_default_country`, currency, checkout type found; the admin can change the country) → choose modules: the wizard proposes the module set for the store country (§3.1), with checkboxes; install/activate → set up each module (embedded module form) → "Help improve DEXTORA" (telemetry consent, TELEMETRY.md) → finish checklist. Skippable. Shown once after first activation, then from the Dashboard. |

### 3.1 Market filter

- The core reads the store country (ARCHITECTURE.md §7). The catalog shows the modules of that market first, then market-agnostic modules (`*`).
- A filter control "Market" has the values: the store market (default, e.g. "Ukraine"), "All markets", and each market code that has modules (with a count). EU members also see `eu` modules.
- Each module card shows a market badge ("UA", "EU", "All").
- The wizard step "Choose modules" proposes the modules of the store market that fit the shop profile (for example B2B, delivery, PRRO for `ua`). Nothing is pre-installed without a click.
- Figma: screen 01 (catalog) has category filters only. **Add the market filter and the market badge in the Figma page "WP Plugins · Admin"** before build (design task).

Order screen boxes (WooCommerce order edit, HPOS and legacy): one box per module, same component set (key-value list, status badge, action buttons, last events).

## 4. Component list (for Figma)

Button (primary, secondary, tertiary, destructive; sizes; loading), icon button, status badge (success, warning, error, info, neutral), card, module card (with market badge), market filter (segmented control or select with counts), tabs, text field, textarea, number field, money field, select, combobox with search, multiselect, toggle, checkbox, radio group, secret field (set/not set, replace, remove, locked by wp-config), copyable field, notice (info, success, warning, error; dismissible), table with filters and pagination, drawer, modal confirm (with typed confirmation for destructive actions), stepper (wizard), progress bar, skeleton, empty state, key-value list, timeline (status history), tooltip (never the only source of information).

## 5. Accessibility (WCAG 2.2 AA)

Target: WCAG 2.2 level AA for all admin screens and all front parts (checkout fields, point selectors, product widgets, chat widget) [S18].

- Keyboard: all actions reachable; visible focus (2.4.7); focus not obscured by sticky bars (2.4.11).
- Target size at least 24×24 CSS px (2.5.8).
- Contrast: text 4.5:1, UI parts 3:1 (1.4.3, 1.4.11).
- Errors in text, linked with `aria-describedby`, announced with a live region (3.3.1, 4.1.3).
- No drag-only action (2.5.7). No timeout that loses data.
- Redundant entry: do not ask again for data the user gave in the same flow (3.3.7).
- Checks: axe-core in Playwright (QUALITY.md §3), manual keyboard and screen reader pass before each major release.
