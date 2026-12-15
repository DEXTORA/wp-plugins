---
title: "Connect monobank"
nav_title: "Connect monobank"
description: "Connect the shop's monobank account with the personal API token, select the account and turn on the webhook for new payments."
order: 30
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do this task when the shop receives transfers to a monobank account. The account can be personal or an individual entrepreneur (ФОП) account.

## Before you start

- Get the personal API token in the monobank personal cabinet.

> [!WARNING]
> Do not give the token to other people. The token gives read access to the history of your account.

## Steps

1. Open the module settings.
2. Turn on **monobank**.
3. Paste the token into **monobank token**.
4. Save the settings.
5. In **monobank account**, select the account that receives the payments. The module loads the list from the bank.
6. Keep **monobank webhook** on.
7. Save the settings.

monobank accepts one request in 60 seconds. If the account list is empty, wait 60 seconds and open the settings again.

## Result

The module screen shows the monobank connection status, the time of the last check and the time of the last webhook. New incoming payments come by webhook. The scheduled check finds the payments that the webhook missed.

## How the module uses the token

- The token stays on your server. The core keeps it encrypted.
- You can also set the token in `wp-config.php`. This is recommended. See [Developers](../developers.md).
- The module never puts the token into the logs or the support report.
- A webhook only starts a check. The module confirms each payment with a statement request before it changes an order.

monobank has no test environment. To test the connection, make a small real transfer with a test order.

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
