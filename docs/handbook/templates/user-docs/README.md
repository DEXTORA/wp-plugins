# User docs templates

Templates for the user docs of a DEXTORA module. The contract is in [../../../user/README.md](../../../user/README.md). The writing rules are in [../../DOCS-STYLE.md](../../DOCS-STYLE.md).

## How to use

1. Copy `module.json` to `docs/user/<platform>/<slug>/module.json`.
2. Copy all files of `uk/` to `docs/user/<platform>/<slug>/uk/`.
3. Copy all files of `en/` to `docs/user/<platform>/<slug>/en/`.
4. In each language folder, move `guide.md` to `guides/<guide>.md`. Make one guide file for each task.
5. Replace every placeholder `<…>`. Keep the fixed `order` values.
6. Remove the writer notes (text in `<…>`) and the empty sections.
7. Run `node bin/check-user-docs.mjs`.

## Files

| File | Page | `order` |
|---|---|---|
| `module.json` | Module data for the catalog and the module page | — |
| `index.md` | Overview | 1 |
| `install.md` | Install and activate | 10 |
| `setup.md` | First setup | 20 |
| `guide.md` → `guides/<guide>.md` | One task | 30–79 |
| `faq.md` | Questions and answers (`faq` frontmatter) | 80 |
| `troubleshooting.md` | Symptom, cause, fix | 85 |
| `developers.md` | Hooks, filters, REST routes, data keys | 90 |
| `changelog.md` | Changes per version | 99 |

## Placeholders

- `<…>`: text that the writer replaces. Inside quotes in the frontmatter, outside quotes in the body.
- `TODO(owner)`: a value that the owner gives. `TODO(spec)`: a fact that the module spec does not give yet.
- Placeholders are allowed only in pages with `draft: true` and in modules with status `planned` (contract §8).
