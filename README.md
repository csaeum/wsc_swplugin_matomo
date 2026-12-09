# WSC | Matomo AI Tracking (Shopware 6.7)

Meldet Abrufe von KI-Chatbots (ChatGPT-User, Claude-User, Perplexity-User, MistralAI-User,
Gemini-Deep-Research, Google-NotebookLM) serverseitig an Matomo (HTTP Tracking API,
`recMode=1`). Diese Bots führen kein JavaScript aus und fehlen deshalb im normalen Tracking.

- Erfasst auch Seiten, die der Shopware-HTTP-Cache ausliefert.
- Konfiguration pro Sales Channel, standardmäßig aus.
- Der Bot wartet nie auf Matomo, Fehler werden nur geloggt.
- Keine Cookies, keine IP-Adressen, getrackt werden nur KI-Chatbots, keine Besucher.
- Crawler (GPTBot, ClaudeBot, Googlebot …) werden bewusst nicht gesendet, Matomo verwirft sie.

## Voraussetzungen

Shopware 6.7, PHP 8.3+, Matomo mit AI-Chatbot-Tracking (Berichte ab 5.8, getestet mit 6.0.0).

## Installation

```bash
bin/console plugin:refresh
bin/console plugin:install --activate WSCPluginSWMatomo
bin/console cache:clear
bin/console cache:pool:clear cache.http   # wichtig, siehe unten
```

**HTTP-Cache leeren:** Gecachte Seiten aus der Zeit vor der Installation tragen den internen
Sales-Channel-Marker noch nicht und werden bis zum Ablauf nicht erfasst.

## Konfiguration

Administration → Erweiterungen → Meine Erweiterungen → WSC | Matomo AI-Tracking, pro Sales Channel überschreibbar:

| Feld | Bedeutung |
|---|---|
| Aktivieren | Standard aus |
| Matomo-URL | z. B. `https://matomo.example.com` (ohne `/matomo.php`) |
| Site-ID | numerische ID in Matomo |
| Timeout | Sekunden, Standard 2, maximal 10 |
| Zusätzliche / ignorierte User-Agents | eine Kennung pro Zeile |
| Ausgeschlossene Pfade | Pfad-Präfixe, eine pro Zeile (Standard: Admin, API, Widgets, Account, Checkout) |

Konfigurationsänderungen wirken sofort, ohne Cache-Leerung.

## Weiterführend

- [docs/architecture.md](docs/architecture.md) – Aufbau und Cache-Verhalten
- [docs/varnish.md](docs/varnish.md) – Varnish und andere Reverse Proxys
- [docs/setup.md](docs/setup.md) – DDEV, Tests

Lizenz: AGPL-3.0-or-later.
