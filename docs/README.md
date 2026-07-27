# PBL Polinema — SE Documentation

Knowledge map of the current implementation. Generated from the live codebase (Sprint 0–6 partial).

## Artifacts

| File | Content |
|---|---|
| [erd.md](erd.md) | Entity-Relationship Diagram — all tables by domain |
| [domain-model.md](domain-model.md) | Eloquent model class diagram — traits, relations, hub topology |
| [architecture.md](architecture.md) | Layered architecture — route → controller → service → model |
| [sequences.md](sequences.md) | Sequence diagrams — 4 key flows |
| [GAP-ANALYSIS.md](GAP-ANALYSIS.md) | Sprint coverage matrix + gap analysis |

## How to render Mermaid

All diagrams use [Mermaid](https://mermaid.js.org/) syntax.

- **GitHub / GitLab** — renders automatically in `.md` files.
- **VS Code** — install [Mermaid Preview](https://marketplace.visualstudio.com/items?itemName=bierner.markdown-mermaid) extension, then `Ctrl+Shift+V`.
- **Browser** — paste any block into [mermaid.live](https://mermaid.live).
- **CLI** — `npx -y @mermaid-js/mermaid-cli mmdc -i docs/erd.md -o docs/erd.svg`

## Codebase snapshot

| Layer | Count |
|---|---|
| Migrations / tables | ~38 |
| Eloquent models | 40 |
| Service classes | 15 |
| Controllers (feature) | 13 |
| Named routes | ~70 |
| Vue pages | 32 |
| Pest tests | 102 (Sprints 1–5 + Breeze auth) |
| JSONB columns | 9 |

> **Last updated:** Sprint 5 complete / Sprint 6 partial (DB + models + services ✅; HTTP layer ❌).  
> See [GAP-ANALYSIS.md](GAP-ANALYSIS.md) for the full picture.
