# STATUS

## Aktueller Stand — 2026-12-09

**Aktives Issue:** keines, #1–#7 abgeschlossen (siehe `issues/`)
**Erledigt diese Sitzung:** Plugin komplett umgesetzt, 113 Unit-Tests und 36 Integrationstests grün, lokaler Echt-Test gegen Matomo 6.0.0.
**Nächster Schritt:** Echt-Test gegen die Matomo-Instanz des Nutzers (URL und Site-ID nötig); Branch `feature/initial-plugin` prüfen, pushen und mergen nach Freigabe.
**Blocker / Offene Fragen:** Forgejo-Repo/Organisation `SW-Plugins` fehlt laut MCP (Issues liegen als Dateien); CI, GitHub-Mirror und Release-Workflow laut git.md noch nicht eingerichtet; VCL-Snippet ungetestet.
**Stolperfallen:** Bei Cache-Treffern feuert `kernel.terminate` nicht (Fallback per Shutdown-Funktion). Dev-Env liefert nie Cache-Treffer (Profiler). `system:config:set` wirkt pro Env-Cache-Pool. Nach Installation `cache.http` leeren.

## Streng beachten (prüft kein Test)

- Config-Keys (`WSCPluginSWMatomo.config.*`) nie umbenennen.
- Interner Header `X-Wsc-Matomo-Sc` darf den Server nie verlassen (Test deckt das nur für die Standardpfade ab).
