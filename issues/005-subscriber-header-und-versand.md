# Subscriber: Sales-Channel-Header, BeforeSendResponseEvent, kernel.terminate

**Status:** geschlossen

## Ziel
SalesChannelMarkerSubscriber schreibt den internen Header in Storefront-Antworten; AiBotTrackingSubscriber entfernt ihn immer, baut die Payload und sendet in kernel.terminate. Gilt für Cache-Treffer, Fehlschläge und Betrieb ohne Cache.

## Akzeptanzkriterien
- [x] Header erscheint nie in der Antwort an den Client
- [x] Keine DB-/Config-Zugriffe für Nicht-Bots
- [x] ESI-Subrequests und Antworten ohne Header werden nicht getrackt
- [x] Unit-Tests grün; Plugin im DDEV aktiv
