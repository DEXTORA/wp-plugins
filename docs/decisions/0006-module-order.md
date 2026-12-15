# 0006. Module order

- Status: Superseded by [ADR 0015](0015-module-order-by-demand-and-competition.md) (slugs and names amended by [ADR 0010](0010-geo-markets-in-slugs-and-catalog.md))
- Date: 2026-12-14
- Decided by: owner

## Decision

Build and submit in this order:

1. Core + B2B for Ukraine.
2. WayForPay.
3. Installments (PrivatBank, monobank, A-Bank).
4. Delivery (Nova Poshta, Rozetka Delivery, Meest).
5. DEXTORA Assistant connector.

## Context and consequences

- The core must be live first (dependency rule [S3]).
- wordpress.org allows one plugin submission in review at a time per account [S5]; the order also gives the submission queue.
- No dates or effort estimates are part of this decision (ROADMAP.md).

## Sources

S3, S5 in [../SOURCES.md](../SOURCES.md).
