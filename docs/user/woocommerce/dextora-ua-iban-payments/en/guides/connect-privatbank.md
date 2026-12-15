---
title: "Connect PrivatBank"
nav_title: "Connect PrivatBank"
description: "Get the Autoclient token in Privat24 for Business and connect the shop's PrivatBank account, so that the module reads the statement."
order: 40
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do this task when the shop receives transfers to a PrivatBank business account. PrivatBank has no webhook, so the module checks the statement on a schedule.

## Before you start

- You have access to Privat24 for Business.
- A legal entity needs the tariff "Бізнес Комфорт" or "Бізнес ПРО". An individual entrepreneur (ФОП) can use any tariff.

> [!WARNING]
> Do not give the token to other people. The token gives read access to the history of your account.

## Get the token

1. In Privat24 for Business, open the app "Інтеграція (Автоклієнт)".
2. Click "Підключити API".
3. Optional: set an IP allowlist and limits for the token. If you set an IP allowlist, add the IP address of your site server.
4. Copy the token.

## Connect the account

1. Open the module settings.
2. Turn on **PrivatBank**.
3. Paste the token into **PrivatBank token**.
4. Enter the account IBAN into **PrivatBank account**.
5. Save the settings.

## Result

The module screen shows the PrivatBank connection status and the time of the last check. The module checks the statement at the interval from [Setup](../setup.md). When the bank service is not ready, the module waits and tries again later.

The core keeps the token encrypted. You can also set it in `wp-config.php`. See [Developers](../developers.md).

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
