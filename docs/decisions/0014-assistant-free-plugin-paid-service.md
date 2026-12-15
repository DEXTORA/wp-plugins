# 0014. DEXTORA Assistant: free plugin, paid service

- Status: Accepted
- Date: 2026-12-15
- Decided by: owner
- Changes: README "free" statements, core readme FAQ, catalog entry `dextora-assistant`, `docs/modules/assistant.md` §1

## Context

All DEXTORA modules are free and GPL-2.0-or-later, with no Pro version (ADR 0001). The module `dextora-assistant` is different: it connects the site to the DEXTORA Assistant service, which DEXTORA runs and which does the assistant's work. The core readme said "the core and all DEXTORA modules are free" without an exception.

## Decision

1. The plugin `dextora-assistant` is free, GPL-2.0-or-later, and is published on wordpress.org like the other modules.
2. The DEXTORA Assistant service (the work of the assistant) is a separate paid service of DEXTORA.
3. This is serviceware under guideline 6 of the Detailed Plugin Guidelines [S1]:
   - The plugin locks no function that runs on the site. Everything that the plugin code does is free.
   - Paid functions run only on the DEXTORA service.
   - The readme names the service, says that it is paid, and has an "External services" section with the data sent, when it is sent, and links to the service terms and privacy policy.
   - No trial lock, no time limit and no feature lock in the plugin code (guideline 5 [S1]).
4. All other modules stay fully free; they do not depend on a paid DEXTORA service.
5. Texts that say "free" must keep this exception: "All modules are free. The DEXTORA Assistant service, which the Assistant module connects to, is paid."

## Consequences

- The core readme FAQ and the catalog entry say that the Assistant service is paid.
- Prices and plans of the service are not in the plugin docs until the owner confirms them.
