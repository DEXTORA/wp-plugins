# 0007. Opt-in anonymous telemetry in the core

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner

## Context

DEXTORA needs to know which versions and modules are in use and which errors happen, to set platform minimums and fix problems. wordpress.org guideline 7 forbids contact with external servers without explicit consent [S1].

## Decision

- The core has telemetry, off by default, opt-in only through an explicit "Allow" button (wizard step "Help improve DEXTORA") or a settings checkbox.
- Data: random site id, WP/WC/PHP versions, DEXTORA modules and versions, HPOS on/off, block checkout used, error counts by code. Nothing else ([../handbook/TELEMETRY.md](../handbook/TELEMETRY.md)).
- Weekly send, non-blocking, `wp_safe_remote_post()`. No request at all when off.
- On DEXTORA's own sites and contracted client sites, DEXTORA turns it on at install, with the client's consent in the contract.

## Consequences

- A public privacy policy for the plugins and a receiving endpoint are needed before the first release with telemetry (owner).
- SECURITY.md gates get tests: no request before consent or after opt-out; payload schema with no extra fields.

## Sources

S1 in [../SOURCES.md](../SOURCES.md).
