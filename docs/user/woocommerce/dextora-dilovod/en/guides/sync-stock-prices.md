---
title: "Sync stock and prices from Dilovod"
nav_title: "Sync stock and prices"
description: "How the scheduled and manual sync of stock and prices from Dilovod works, and what to do when the safety limit stops a sync."
order: 40
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

## Scheduled sync

The module reads stock and prices from Dilovod on the schedule in **Sync schedule**: every hour, every 6 hours or every day.

## Start a sync manually

1. Open the module screen in the **DEXTORA** menu.
2. Click **Sync now**.
3. Read the **Last sync report**.

## Safety limit

A large change of stock or prices can be an error. The module stops a sync when more than a set percentage of products would change in one run. The percentage: TODO(spec).

1. Open the **Last sync report**.
2. Check the list of changes.
3. Click **Confirm** to apply the changes.

## One request at a time

Dilovod does not allow parallel requests. The module sends all requests through one queue, one at a time. A large catalog can take more time to sync.
