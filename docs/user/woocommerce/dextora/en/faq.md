---
title: "DEXTORA core: FAQ"
description: "Answers to common questions about the DEXTORA core plugin: price, WooCommerce, modules, updates, data and uninstall."
order: 80
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
faq:
  - q: "Is the DEXTORA core free?"
    a: "Yes. The core and all DEXTORA modules are free and licensed under GPL-2.0-or-later. There is no Pro version and no locked function. One exception: the DEXTORA Assistant module is a free connector to the DEXTORA Assistant service, and that service is paid."
  - q: "Do I need WooCommerce for the core?"
    a: "No. The core works without WooCommerce. Store modules, for example B2B invoices or payment methods, require WooCommerce 9.9 or later."
  - q: "Why do I need the core for a module?"
    a: "Each module is a separate plugin that requires the core. The core gives the shared menu, settings, encrypted secrets, the event log and diagnostics. WordPress 6.6 or later does not activate a module while the core is not active."
  - q: "Does the core send data from my site to DEXTORA?"
    a: "Only after an administrator clicks Allow for anonymous usage data. Before that, the core makes no request to a DEXTORA server. The data has no domain, no e-mails, no customer or order data and no keys. You can turn it off at any time in DEXTORA > Settings."
  - q: "Where do updates come from?"
    a: "Only from wordpress.org. Update the core and the modules on the Plugins screen, like any other plugin."
  - q: "What happens to my data when I delete the core?"
    a: "The core removes its options, secrets, temporary data and scheduled tasks. It keeps order meta and order notes, because they are accounting records of the store. It removes the log table only when the setting Delete data on uninstall is on. This setting is off by default."
  - q: "How does the core keep API keys safe?"
    a: "The core encrypts the secrets of the modules. The screen shows only set or not set and the last 4 characters. You can also set a secret as a constant in wp-config.php. Then the field is locked."
  - q: "Can I use the core on a multisite network?"
    a: "Yes. We tested version 0.1.0 on a subdirectory network, with the core active per site and network-active. Each site has its own DEXTORA settings, event log and screens. On a network, only a super admin can install and activate modules."
  - q: "Does the core work with multilingual and cache plugins?"
    a: "We tested version 0.1.0 with Polylang 3.9.3, TranslatePress 3.4.2 and LiteSpeed Cache 7.9.5 active, on WordPress 7.2 with WooCommerce 11.3.2. The DEXTORA screens load, settings save, and the module catalog, event log and support report work. The core stores no texts that shoppers see, so it needs no multilingual setup."
  - q: "Where do I get help?"
    a: "Use the plugin forum on wordpress.org or the contact form on dextora.agency. Before you ask, copy the support report in DEXTORA > Log and diagnostics and add it to your request."
---

Short answers about the DEXTORA core plugin.
