---
title: "DEXTORA IBAN Payments for WooCommerce: FAQ"
nav_title: "FAQ"
description: "Answers to common questions about the planned IBAN payments module: banks, tokens, data, matching, the QR code and refunds."
order: 80
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
faq:
  - q: "Which banks can confirm payments automatically?"
    a: "monobank (personal or individual entrepreneur account, personal API token) and PrivatBank (business account, Autoclient token). With other banks, the manager confirms the payment by hand."
  - q: "Is the module free?"
    a: "Yes. The module is free and licensed under GPL-2.0-or-later, like all DEXTORA modules. Automatic confirmation is part of the free module."
  - q: "Does my bank token or statement go to DEXTORA?"
    a: "No. The token stays on your server, encrypted by the core. The module requests the statement directly from your bank. No token and no statement data go to DEXTORA."
  - q: "Does the module send buyer data to the bank?"
    a: "No. The module only requests your own account statement with your own token."
  - q: "Do I need the B2B invoices module?"
    a: "No. The NBU QR code comes from the DEXTORA core. When DEXTORA B2B Invoices for WooCommerce is active, the buyer also gets the PDF invoice."
  - q: "What happens when the buyer removes the reference from the purpose?"
    a: "The module does not mark the order as paid. The payment goes to the review queue. A manager assigns it to the order."
  - q: "What happens when the buyer pays less or more?"
    a: "Less: the order stays On hold, and the payment goes to the review queue. More: the module marks the order as paid and shows an overpayment warning."
  - q: "Can the buyer pay from another person's account?"
    a: "Yes. The module matches the payment by the reference. The payer name differs, and the module adds it to the order note."
  - q: "How does the module refund money?"
    a: "The module does not send refunds. The manager refunds in the bank app. Then the module records a manual refund on the order."
  - q: "How long does the module keep bank transactions?"
    a: "The module keeps only incoming payments, 90 days by default. It never stores outgoing payments or the account balance."
---

Short answers about the planned IBAN payments module.
