---
title: "<Module name>: for developers"
description: "<Hooks, filters, REST routes and data keys of the module, 50-160 characters>"
order: 90
updated: "YYYY-MM-DD"
applies_to: "unreleased"
draft: true
---

<One sentence: what a developer can extend. Use only public names from the module spec.>

## Hooks

| Hook | Parameters | When |
|---|---|---|
| `<hook_name>` | `<type $name>` | <Event.> |

## Filters

| Filter | Parameters | Returns |
|---|---|---|
| `<filter_name>` | `<type $name>` | <Value.> |

## REST routes

| Route | Method | Capability | What it does |
|---|---|---|---|
| `<namespace/v1/route>` | <GET or POST> | `<capability>` | <Action.> |

## Data keys

| Where | Key | Content |
|---|---|---|
| <Order meta, option, file> | `<key>` | <Content.> |

## Example

```php
<?php
// <Short example with a public hook.>
```
