# Projekt: WSC Shopware Matomo AI-Chatbot-Tracking

**Repository:** `SW-Plugins/wsc_swplugin_matomo` (Forgejo)
**Autor:** Christian Säum – Christian.Saeum@Web-SEO-Consulting.eu
**Lizenz:** AGPL-3.0-or-later (base.md)
**Shopware:** 6.7.16.1 (aus `composer.lock` des DDEV-Shops `sw6-plugin`), PHP 8.4
**Matomo:** Berichte „AI Chatbots“ ab 5.8 (Vorgabe). Die Matomo-Doku nennt für das Erfassen von Bots bereits 5.7.0 und für die Content-Berichte 5.12.0. Gilt der Doku-Stand, ist 5.8 nur die Untergrenze des Referenzbundles; vor Release gegen die echte Instanz prüfen.

## Ziel

Abrufe von KI-Chatbots (ChatGPT-User, Claude-User, Perplexity-User …) in der Storefront serverseitig erkennen und per Matomo HTTP Tracking API melden. Diese Bots führen kein JavaScript aus und fehlen deshalb im normalen Matomo-Tracking.

Vorlage ist das Contao-Bundle `pdir/contao-matomo-ai-tracking` (MIT, GitHub-Klon im Scratchpad gelesen; der Pfad im Auftrag war ein unausgefüllter Platzhalter). Übernommen wird die Logik, nicht der Code 1:1.

## Scope

**Drin:** Erkennung, Payload, Versand, Konfiguration pro Sales Channel, Erfassung bei HTTP-Cache-Treffern, Doku für Varnish.
**Nicht drin:** Tracking von Menschen oder normalen Crawlern (GPTBot, Googlebot …; Matomo verwirft sie bei `recMode=1` ohnehin), IP-Weitergabe (`cip`), `token_auth`, Admin-UI außer Plugin-Konfiguration, Matomo-seitige Einrichtung.

## Matomo-Schnittstelle (geprüft am 2026-12-09 gegen developer.matomo.org und matomo.org/faq)

POST `<matomo-url>/matomo.php`, Formular-Body (Doku-Beispiele nutzen GET, „GET or POST“ ist erlaubt).

| Parameter | Status | Wert |
|---|---|---|
| `idsite`, `rec=1`, `recMode=1` | Pflicht | Site-ID, 1, 1 |
| `ua` | Pflicht | voller Original-User-Agent |
| `url` (oder `download`) | Pflicht | vollständige Request-URL |
| `http_status`, `bw_bytes`, `pf_srv`, `source` | optional | Status, Bytes, Serverzeit in ms, Label (`Shopware`) |
| `send_image=0` | optional, von uns gesetzt | Matomo antwortet 204 statt GIF, Fehler sind erkennbar |

Antwort: 2xx = angenommen, 400/401/403/5xx = Fehler (nur loggen). Erkennt Matomo den UA nicht als KI-Chatbot, verwirft es den Request still. Nur die Bots der Standardliste (`ai_user_agents.php`) werden gesendet, damit keine wirkungslosen Requests entstehen. Offen: Ob das Matomo-Plugin „BotTracking“ separat aktiviert sein muss, steht in keiner Doku-Seite (siehe Offene Punkte).

## Architektur

Namespace `WSC\WSCPluginSWMatomo`, Plugin-Klasse `WSCPluginSWMatomo`, Composer `wsc/wsc-plugin-sw-matomo`, Config-Domain `WSCPluginSWMatomo.config.`.

| Klasse | Aufgabe |
|---|---|
| `Detector\AiBotDetector` | UA-Matching mit Wortgrenzen, zusätzliche/ignorierte UAs |
| `Config\TrackingConfig` | unveränderliches Wertobjekt (aktiv, URL, Site-ID, Timeout, UA-Listen, Ausschlüsse) |
| `Config\TrackingSettings` | liest `SystemConfigService` pro Sales Channel, liefert `TrackingConfig` oder null |
| `Tracking\SalesChannelMarker` | Header-Name und Validierung der Sales-Channel-ID |
| `Tracking\AiBotTracker` | `shouldTrack()`, `createPayload()`, `send()` |
| `Subscriber\SalesChannelMarkerSubscriber` | `kernel.response`: schreibt die Sales-Channel-ID als internen Header in Storefront-Antworten |
| `Subscriber\AiBotTrackingSubscriber` | `BeforeSendResponseEvent`: liest und entfernt den Header, baut Payload; `kernel.terminate`: sendet |

### HTTP-Cache (Untersuchung für 6.7.16.1)

Aufbau laut `vendor/shopware/core`: `KernelFactory` → `Kernel` → `HttpCacheKernel` (Decorator `http_kernel.cache`, **immer** aktiv, auch bei `SHOPWARE_HTTP_CACHE_ENABLED=0`) → `HttpKernel` → Controller. `HttpCacheKernel` erweitert Symfonys `HttpCache`, der Store ist `CacheStore` (Pool `cache.http`). Bei einem Treffer läuft der innere Kernel nicht, also auch weder `kernel.request` noch `kernel.response` und kein `RequestTransformer` (keine Sales-Channel-Attribute am Request). Der Container ist aber gebootet, Plugin-Services sind verfügbar.

`HttpCacheKernel::handle()` dispatcht für jede Antwort `BeforeSendResponseEvent`. Dessen Doku sagt ausdrücklich: „This event is also called on cached responses.“ Das gilt für Treffer, Fehlschläge und den Modus mit externem Reverse Proxy.

**Gewählte Variante (robusteste für den Standardfall):** Subscriber auf `BeforeSendResponseEvent` im Plugin, kombiniert mit einem mitgecachten internen Header.

- Begründung: Es ist ein dokumentierter Erweiterungspunkt von Shopware, kein Eingriff in den Kernel oder `index.php`. Ein Codepfad deckt Cache-Treffer, Fehlschläge und Betrieb ohne Cache ab. Antworten ohne Marker (Admin, API, Store-API) und Nicht-GET-Requests kosten nichts. Für Storefront-GETs mit User-Agent liest das Plugin die Konfiguration des Sales Channels (Shopware-Config-Cache, kein DB-Zugriff im Normalfall), erst danach wird der UA geprüft, weil zusätzliche UAs pro Sales Channel konfigurierbar sind.
- Der Sales Channel steht bei Treffern nicht am Request. Deshalb schreibt `kernel.response` die Sales-Channel-ID als Header `X-Wsc-Matomo-Sc` in jede Storefront-Antwort. Der Header wird mitgecacht und im `BeforeSendResponseEvent` immer entfernt (verlässt den Server nie). Er enthält nur die ID, keine Konfiguration; geänderte Plugin-Konfiguration wirkt daher sofort, ohne Cache-Leerung. Antworten ohne Header (Admin, Store-API, Fehlerseiten außerhalb der Storefront) werden nie getrackt.
- Verworfen: eigener Cache-Layer-Code vor dem Kernel (Shopware bietet keinen Hook, `index.php` ist Projektdatei), und Domain-Lookup per DB im Treffer-Pfad (DB-Last bei jedem Treffer, Domain-Matching dupliziert Shopware-Logik).

**Varnish / externer Reverse Proxy:** Bei `reverse_proxy.enabled` liefert Varnish Treffer aus, ohne dass PHP läuft. Kein Plugin-Code kann das sehen. Lösung ist ein VCL-Snippet, das Requests mit KI-Chatbot-UA mit `return (pass)` am Cache vorbeileitet. Diese Requests laufen dann durch PHP (`BeforeSendResponseEvent` feuert auch in diesem Modus), das Plugin trackt sie. Kosten: KI-Chatbot-Abrufe sind nutzergetriggert und selten, der Mehraufwand ist klein. Das Snippet liegt in `docs/varnish.md` und wird gegen einen echten Varnish nur getestet, wenn einer verfügbar ist (offen). Alternative Proxy-Log-Auswertung (`varnishncsa`) ist außerhalb des Plugins und nicht Teil des Scopes.

### Versand

Payload wird beim `BeforeSendResponseEvent` gebaut (Status, Größe, Serverzeit liegen vor) und in `kernel.terminate` gesendet, also nach der Auslieferung. Fehler (Timeout, 4xx/5xx, Exceptions) nur loggen, nie werfen. Bei Cache-Treffern feuert `kernel.terminate` **nicht** (Symfonys `HttpCache` überspringt die Listener, im Integrationstest bestätigt: Treffer blieben ohne Fallback ungesendet). Deshalb wird zusätzlich einmalig pro Prozess `register_shutdown_function` registriert; `flush()` ist idempotent. Unter PHP-FPM läuft sie nach `fastcgi_finish_request()`, der Bot wartet nicht.

### Request-Filter

Nur Haupt-Request, GET, kein XHR, Sales-Channel-Header vorhanden (= Storefront), keine ESI-Subrequests (`_sw_esi`), Pfad nicht in den Ausschlüssen (Standard: `/admin`, `/api`, `/store-api`, `/_wdt`, `/_profiler`, `/widgets`, `/account`, `/checkout`; als Pfad-Präfixe, ein Eintrag pro Zeile, auch mit Sprach-/Domainpräfix wie `/de` geprüft).

### Konfiguration (`config.xml`, pro Sales Channel überschreibbar)

`enabled` (bool, Standard aus), `matomoUrl`, `siteId`, `additionalUserAgents`, `ignoredUserAgents`, `excludedPaths` (textarea, eine pro Zeile), `timeout` (Sekunden, Standard 2). Technische Namen werden nie umbenannt.

## Entscheidungen

1. `BeforeSendResponseEvent` statt Cache-Layer-Hack (siehe oben).
2. Standardliste der UAs wie Matomo/Referenzbundle: `chatgpt-user`, `claude-user`, `gemini-deep-research`, `google-gemininotebook`, `google-notebooklm`, `mistralai-user`, `perplexity-user`. Crawler bewusst nicht.
3. Pfad-Ausschlüsse als Präfixe statt Regex (weniger Fehlerquellen, ReDoS-frei).
4. Kein `cip`/`token_auth`: keine IP-Weitergabe, keine Geheimnisse in der Konfiguration.
5. `send_image=0` ergänzt gegenüber dem Referenzbundle (klarere Fehlerstatus laut Matomo-Doku).
6. Unit-Tests nach Muster von `wsc_swplugin_walkeros`: PHPUnit isoliert im DDEV-Container unter `/tmp/phpunit-tools`, nichts im Projekt installiert.

## Ergebnisse der Tests (Stand 2026-12-09)

- Unit: 113 Tests grün, PHPStan Level 8 und PHP-CS-Fixer sauber.
- Integration (`tests/integration/run.sh`, Mock-Matomo): 36 von 36 grün auf `sw6-matomo` (Shopware 6.7.17), davon echte Cache-Treffer (php -S mit `APP_ENV=prod`), Betrieb ohne Cache, Dev-Shop mit nginx/php-fpm, Matomo nicht erreichbar und langsam.
- Echt-Matomo: Lokale Matomo-6.0.0-Instanz `matomo-sw`; ChatGPT-User, Claude-User und Perplexity-User wurden als `ai_chatbot` gespeichert, Googlebot und Browser nicht.
- Grenze: Der Cache-Treffer-Pfad wurde mit `php -S` geprüft. Unter php-fpm war ein Treffer im Dev-Env nicht erzeugbar (Profiler startet die Session, Antworten sind `private`); das Timing unter php-fpm ist nur für den Kernel-Pfad belegt.

## Offene Punkte

- BotTracking: in Matomo 6.0.0 standardmäßig aktiv. Für ältere Versionen offen.
- Mindestversion Matomo (5.7 laut Doku vs. 5.8 laut Vorgabe).
- Varnish-Test nur mit echter Instanz; bis dahin VCL als ungetestet gekennzeichnet.
- URL und Site-ID der echten Matomo-Instanz (Abschlusstest, bis dahin nur Mock).
- Forgejo: Die Organisation/das Repo `SW-Plugins/wsc_swplugin_matomo` existiert laut MCP nicht, Issues liegen deshalb unter `issues/`. CI (`.forgejo`, `.github`) und Mirror sind laut git.md erst nach Rückfrage einzurichten.

## Teststrategie

- **Unit (PHPUnit 11, ohne DB):** Detector, Payload, Konfiguration, Sales-Channel-Auflösung, Filter.
- **Integration (DDEV `sw6-plugin`):** `tests/integration/run.sh` startet einen Mock-Matomo (`php -S`, schreibt Requests in eine Datei), setzt Plugin-Konfiguration per `system:config:set` und prüft per `curl -A`:
  - `ChatGPT-User/1.0` → genau 1 Request mit erwarteten Parametern (Cache-Miss)
  - zweiter Aufruf (Cache-Treffer, `age`-Header prüfen) → genau 1 weiterer Request
  - Negativ: Browser-UA, Googlebot, `/admin`, `/api`, `/store-api`, POST, Sales Channel mit deaktiviertem Tracking → 0 Requests
  - der interne Header erscheint nie in der Antwort
- **Echt-Matomo:** erst nach Angabe von URL und Site-ID.

## Akzeptanzkriterien

1. KI-Chatbot-Abruf einer Storefront-Seite erzeugt genau einen Matomo-Request mit `idsite`, `rec=1`, `recMode=1`, `ua`, `url` (plus optionale Felder).
2. Das gilt auch für Cache-Treffer und mit abgeschaltetem HTTP-Cache.
3. Browser, Googlebot, Admin/Store-API, POST und deaktivierte Sales Channel erzeugen keinen Request.
4. Ein nicht erreichbares oder langsames Matomo verzögert die Antwort nicht und erzeugt nur einen Logeintrag.
5. Alle Unit- und Integrationstests grün, PHPStan Level 8 und PHP-CS-Fixer sauber.
6. Varnish-Verhalten ist dokumentiert.

## Deployment ins DDEV

```
rsync -av --exclude='.git' --exclude='issues' /home/csaeum/Entwicklungsumgebung/Forgejou/SW-Plugins/wsc_swplugin_matomo/ /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin/custom/plugins/wsc_swplugin_matomo/
cd /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin && ddev exec bin/console plugin:refresh && ddev exec bin/console plugin:install --activate WSCPluginSWMatomo && ddev exec bin/console cache:clear
```
