# 0004. Strict security gates G0–G5

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner

## Context

The plugins handle payments, bank installments, personal data and carrier keys. A vulnerability harms shops and the DEXTORA brand.

## Decision

- Every plugin passes the gates in [../handbook/SECURITY.md](../handbook/SECURITY.md): G0 design (threat model), G1 pull request, G2 pre-release, G3 release, G4 payment readiness before 1.0, G5 after release.
- Nobody can override a gate. The owner only can accept a documented false positive, recorded in `.security/suppressions.yml` with a reason and an expiry date.
- Every roadmap phase exit requires all gates for every plugin in the phase.

## Consequences

- CI is built before the first plugin code (ROADMAP phase 0).
- Payment, installments, delivery and Assistant modules need an independent external security review before 1.0.

## Sources

See [../handbook/SECURITY.md](../handbook/SECURITY.md).
