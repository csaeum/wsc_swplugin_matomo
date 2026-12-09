# STATUS

## Aktueller Stand — 2026-12-09

**Aktives Issue:** keines, #1–#7 abgeschlossen (Forgejo-Tracker)
**Erledigt diese Sitzung:** Plugin komplett umgesetzt, 113 Unit-Tests und 36 Integrationstests grün, lokaler Echt-Test gegen Matomo 6.0.0.
**Nächster Schritt:** Live-Test gegen die echte Matomo-Instanz (URL und Site-ID vom Nutzer): Plugin im Shop konfigurieren, `cache:pool:clear cache.http`, Bot-Abruf per `curl -A "ChatGPT-User/1.0"`, in Matomo unter AI-Chatbots prüfen.
**Blocker / Offene Fragen:** CI (`.forgejo`), GitHub-Mirror, Release-Workflow und Dependabot laut git.md noch nicht eingerichtet (nur nach Rückfrage); VCL-Snippet ungetestet. Stand Git: `main` und `feature/initial-plugin` sind auf Forgejo (per SSH gepusht, HTTP hat keine Zugangsdaten).
**Stolperfallen:** Bei Cache-Treffern feuert `kernel.terminate` nicht (Fallback per Shutdown-Funktion). Dev-Env liefert nie Cache-Treffer (Profiler). `system:config:set` wirkt pro Env-Cache-Pool. Nach Installation `cache.http` leeren.

## Streng beachten (prüft kein Test)

- Config-Keys (`WSCPluginSWMatomo.config.*`) nie umbenennen.
- Interner Header `X-Wsc-Matomo-Sc` darf den Server nie verlassen (Test deckt das nur für die Standardpfade ab).
