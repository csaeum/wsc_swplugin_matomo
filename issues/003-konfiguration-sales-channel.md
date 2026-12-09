# TrackingConfig, TrackingSettings, Sales-Channel-Auflösung

**Status:** geschlossen

## Ziel
Konfiguration pro Sales Channel aus der Plugin-Konfiguration lesen (Vererbung auf global), Wertobjekt validiert URL, Site-ID, Timeout; Marker-Klasse validiert Sales-Channel-IDs.

## Akzeptanzkriterien
- [x] inaktiv oder unvollständig (URL/Site-ID fehlt, ungültig) → null
- [x] Matomo-URL wird normalisiert (ohne /matomo.php, ohne Slash am Ende, nur http/https)
- [x] Listen aus Textareas (eine pro Zeile) werden bereinigt
- [x] Ungültige Sales-Channel-ID wird abgewiesen
- [x] Unit-Tests grün
