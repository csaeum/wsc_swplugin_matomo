# Plugin-Gerüst, Config-Schema und Test-Infrastruktur

**Status:** geschlossen

## Ziel
Installierbares Shopware-Plugin `WSCPluginSWMatomo` mit composer.json, Plugin-Klasse, config.xml (de/en/fr), services.xml, PHPUnit-Bootstrap, php-cs-fixer- und PHPStan-Konfiguration.

## Akzeptanzkriterien
- [x] `plugin:install --activate` im DDEV läuft fehlerfrei
- [x] config.xml mit allen Feldern, Snippets de/en/fr
- [x] PHPUnit läuft (leere Suite grün), php-cs-fixer und PHPStan Level 8 sauber
- [x] AGPL-Header in allen Dateien
