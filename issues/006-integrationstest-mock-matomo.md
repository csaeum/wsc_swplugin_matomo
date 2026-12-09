# Integrationstest mit Mock-Matomo inkl. Cache-Treffer und Negativtests

**Status:** geschlossen

## Ziel
tests/integration/run.sh: Mock-Endpoint, curl-Szenarien gemäß Projekt.md (Cache-Miss, Cache-Hit, Negativfälle).

## Akzeptanzkriterien
- [x] ChatGPT-User: genau 1 Request mit erwarteten Parametern, zweiter Aufruf (Cache-Hit, belegt per age-Header) genau 1 weiterer
- [x] Browser-UA, Googlebot, /admin, /api, /store-api, POST, deaktivierter Sales Channel: 0 Requests
- [x] Lauf mit deaktiviertem HTTP-Cache grün (Port 8090 und Dev-Shop)
- [x] Matomo nicht erreichbar: Antwort bleibt 200 und schnell
