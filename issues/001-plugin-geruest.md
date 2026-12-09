# Plugin-Gerüst, Config-Schema und Test-Infrastruktur

**Status:** offen

## Ziel
Installierbares Shopware-Plugin `WSCPluginSWMatomo` mit composer.json, Plugin-Klasse, config.xml (de/en/fr), services.xml, PHPUnit-Bootstrap, php-cs-fixer- und PHPStan-Konfiguration.

## Akzeptanzkriterien
- [ ] `plugin:install --activate` im DDEV läuft fehlerfrei
- [ ] config.xml mit allen Feldern, Snippets de/en/fr
- [ ] PHPUnit läuft (leere Suite grün), php-cs-fixer und PHPStan Level 8 sauber
- [ ] AGPL-Header in allen Dateien
