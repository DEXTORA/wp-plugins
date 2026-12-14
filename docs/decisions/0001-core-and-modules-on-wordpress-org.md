# 0001. One core plugin and separate module plugins on wordpress.org

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner

## Context

DEXTORA plans several free WooCommerce plugins (B2B, payments, installments, delivery, Assistant connector). They share an admin UI, settings, logging and helper code. WordPress 6.5+ supports plugin dependencies with the `Requires Plugins` header [S3].

## Decision

- One core plugin `dextora` (fallback slug `dextora-core`) gives the admin menu, module catalog, settings framework, log, diagnostics, onboarding and the shared PHP library.
- Each module is a separate wordpress.org plugin with `Requires Plugins: dextora` (plus `woocommerce` where needed).
- All plugins live in one GitHub monorepo (future `DEXTORA/wp-plugins`). CI builds one zip per plugin and deploys each to its own SVN repository.

## Consequences

- The core must be live on wordpress.org before the first module (dependencies must be on wordpress.org [S3]).
- Review risk: the wordpress.org FAQ says the team does not accept framework or library plugins "at least until core supports plugin dependencies" [S5]. The core must give its own function, and the owner asks the review team before submission (ARCHITECTURE.md §2.3).
- Modules must handle a missing or old core without fatal errors (MODULE-API.md §5).

## Sources

S3, S5 in [../SOURCES.md](../SOURCES.md).
