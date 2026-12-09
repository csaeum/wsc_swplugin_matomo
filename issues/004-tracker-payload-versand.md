# AiBotTracker: Entscheidung, Payload, Versand

**Status:** offen

## Ziel
shouldTrack (GET, kein XHR, Pfad-Ausschlüsse, UA), Payload nach Matomo-Doku, Versand per HttpClient (POST, kurzer Timeout, Fehler als Rückgabewert).

## Akzeptanzkriterien
- [ ] Payload enthält idsite, rec=1, recMode=1, url, ua, http_status, bw_bytes, pf_srv, source, send_image=0
- [ ] POST, Timeout aus Konfiguration, kein Werfen bei Fehlern
- [ ] Pfad-Ausschlüsse greifen auch mit Sprachpräfix
- [ ] Unit-Tests (MockHttpClient) grün
