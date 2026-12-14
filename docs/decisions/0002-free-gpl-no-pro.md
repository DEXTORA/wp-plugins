# 0002. All plugins are free, GPL, with no Pro version

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner

## Context

wordpress.org does not allow functionality that is "restricted or locked, only to be made available by payment or upgrade" (guideline 5) [S1]. DEXTORA earns from services, not from plugin licenses (BUSINESS-FIT.md).

## Decision

- All plugins are free, GPL-2.0-or-later, with no Pro version, no trial, no locked features.
- Allowed: one calm "Need setup or custom work?" link to DEXTORA services, documented hooks, user docs on dextora.agency.

## Consequences

- Every feature in a spec is fully usable for free.
- Bundled libraries must be GPL-compatible (SECURITY.md G1 license check). GPL-2.0-or-later keeps Apache-2.0 and LGPL-3.0 libraries possible.

## Sources

S1, S84 in [../SOURCES.md](../SOURCES.md).
