# TrackingConfig, TrackingSettings, Sales-Channel-Auflösung

**Status:** offen

## Ziel
Konfiguration pro Sales Channel aus der Plugin-Konfiguration lesen (Vererbung auf global), Wertobjekt validiert URL, Site-ID, Timeout; Marker-Klasse validiert Sales-Channel-IDs.

## Akzeptanzkriterien
- [ ] inaktiv oder unvollständig (URL/Site-ID fehlt, ungültig) → null
- [ ] Matomo-URL wird normalisiert (ohne /matomo.php, ohne Slash am Ende, nur http/https)
- [ ] Listen aus Textareas (eine pro Zeile) werden bereinigt
- [ ] Ungültige Sales-Channel-ID wird abgewiesen
- [ ] Unit-Tests grün
