# Architektur

## Ablauf

1. `SalesChannelMarkerSubscriber` (`kernel.response`) schreibt die Sales-Channel-ID als internen Header
   `X-Wsc-Matomo-Sc` in jede Storefront-Antwort. Nur wenn der Kernel läuft (Cache-Fehlschlag, kein Cache).
   Die Antwort wird mit dem Header gecacht.
2. `AiBotTrackingSubscriber` (`BeforeSendResponseEvent`) läuft für **jede** Antwort des `HttpCacheKernel`,
   auch bei Cache-Treffern. Er entfernt den Header immer, lädt die Sales-Channel-Konfiguration,
   prüft den Request und merkt die Payload vor.
3. Gesendet wird nach der Auslieferung: in `kernel.terminate` und, weil Symfonys `HttpCache` bei Treffern
   keine terminate-Listener aufruft, zusätzlich per `register_shutdown_function`. Doppeltes Senden ist ausgeschlossen.

## Warum so

- `BeforeSendResponseEvent` ist ein dokumentierter Shopware-Erweiterungspunkt ("also called on cached responses").
  Der `HttpCacheKernel` umhüllt den Kernel immer, auch bei `SHOPWARE_HTTP_CACHE_ENABLED=0`. Ein Codepfad deckt
  Treffer, Fehlschläge und den Betrieb ohne Cache ab.
- Bei Treffern kennt der Request seinen Sales Channel nicht (kein `RequestTransformer`). Der mitgecachte
  Marker ersetzt einen DB-Lookup. Er enthält nur die ID, keine Konfiguration.
- Antworten ohne Marker (Admin, API, Store-API) werden nie getrackt.

## Filter

Nur GET, kein XHR, kein ESI-Subrequest, Pfad nicht ausgeschlossen, User-Agent ein KI-Chatbot.

## Matomo-Request

POST `<matomo-url>/matomo.php` mit `idsite`, `rec=1`, `recMode=1`, `ua`, `url`, `http_status`, `bw_bytes`,
`pf_srv`, `source=Shopware`, `send_image=0`. Kein `cip`, kein `token_auth`.
