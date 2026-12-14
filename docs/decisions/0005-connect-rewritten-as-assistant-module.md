# 0005. The existing connector is rewritten as the "DEXTORA Assistant" module

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner

## Context

A private WordPress connector for the DEXTORA Assistant SaaS exists. It has a different architecture and does not use the core.

## Decision

- The public module `dextora-assistant` is a full rewrite on the core and Module API.
- No code is copied from the private connector. It was read only to list the functions (docs/modules/assistant.md).
- No client is named in the docs or code.

## Consequences

- A versioned contract between the plugin and the service is needed before phase 5.
- wordpress.org serviceware and consent rules apply (guidelines 6, 7, 8) [S1].

## Sources

S1 in [../SOURCES.md](../SOURCES.md).
