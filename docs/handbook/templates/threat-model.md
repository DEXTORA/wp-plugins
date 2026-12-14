# Threat model: <module name> (`<slug>`)

<!--
Gate G0 (handbook/SECURITY.md). Write this file before any code of the module.
Update it when a data flow, an endpoint or an external service changes. The reviewer approves it in a pull request.
-->

| Item | Value |
|---|---|
| Module | `<slug>` |
| Version of this model | <n> |
| Author / reviewer | <names> |
| Status | Draft / Approved |

## 1. Assets

<What must be protected: secrets, order data, personal data, money state of orders, documents, admin settings.>

## 2. Actors

<Shopper, logged-out visitor, customer, shop manager, administrator, provider server, attacker on the network, attacker with a low-privilege account, attacker with a database copy.>

## 3. Data-flow diagram

```mermaid
flowchart LR
    subgraph Browser["Trust zone: browser"]
        B[Shopper browser]
    end
    subgraph Site["Trust zone: WordPress site"]
        F[Checkout / front]
        A[WP admin]
        R[REST / AJAX / wc-api callback]
        D[(Database)]
    end
    subgraph Ext["Trust zone: external service"]
        P[Provider API]
    end
    B -- "1. form data" --> F
    F -- "2. order + meta" --> D
    F -- "3. signed request (HTTPS)" --> P
    P -- "4. callback (signed)" --> R
    R -- "5. status update" --> D
    A -- "6. settings, secrets" --> D
```

Number every flow. The STRIDE table refers to these numbers.

## 4. Trust boundaries

| Boundary | Crossed by flows | Controls |
|---|---|---|
| Browser → site | 1 | nonce, sanitising, validation, rate limit |
| WP admin → site | 6 | capability + nonce, escaping |
| Site → provider | 3 | HTTPS, `wp_safe_remote_*`, signature, timeout, redacted log |
| Provider → callback | 4 | signature check with `hash_equals`, amount/currency check, idempotency, rate limit |

## 5. STRIDE per flow

| Flow | S Spoofing | T Tampering | R Repudiation | I Information disclosure | D Denial of service | E Elevation of privilege |
|---|---|---|---|---|---|---|
| 1 | | | | | | |
| 2 | | | | | | |
| 3 | | | | | | |
| 4 | | | | | | |
| 5 | | | | | | |
| 6 | | | | | | |

For each cell: threat, control, test id (or "n/a" with a reason).

## 6. Abuse cases

| Id | Abuse case | Expected result | Test id |
|---|---|---|---|
| AC-1 | Forged callback marks an unpaid order as paid | Rejected, logged, order unchanged | |
| AC-2 | Replayed valid callback | Idempotent, no double state change | |
| AC-3 | Callback with lower amount or other currency | Rejected, order on hold, admin note | |
| AC-4 | Low-privilege user calls an admin AJAX action | 403 | |
| AC-5 | Secret visible in log, page source, REST response or support report | Never | |

## 7. Residual risks

<Risks that remain, with the owner's acceptance.>

## 8. Review record

<Date of approval, reviewer, link to the pull request.>
