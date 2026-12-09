# Entwicklung und Tests

Quellcode wird hier editiert und per `rsync` nach DDEV gespiegelt, nie im DDEV bearbeitet:

```bash
rsync -a --delete --exclude='.git' --exclude='issues' ./ ~/Entwicklungsumgebung/ddev/sw6-matomo/custom/plugins/wsc_swplugin_matomo/
cd ~/Entwicklungsumgebung/ddev/sw6-matomo
ddev exec bin/console plugin:refresh
ddev exec bin/console plugin:install --activate WSCPluginSWMatomo
ddev exec bin/console cache:clear
```

## Test-Umgebung

- `sw6-matomo` (https://sw6-matomo.ddev.site): Shopware mit Demo-Produkten (`shopware/dev-tools`)
- `matomo-sw` (https://matomo-sw.ddev.site): Matomo, Site-ID 1

## Unit-Tests, PHPStan, PHP-CS-Fixer

Werkzeuge isoliert im Container unter `/tmp/*-tools` (nichts im Projekt installiert):

```bash
ddev exec 'composer require --working-dir=/tmp/phpunit-tools phpunit/phpunit:^11.5'
ddev exec 'cd custom/plugins/wsc_swplugin_matomo && WSC_AUTOLOAD=/var/www/html/vendor/autoload.php /tmp/phpunit-tools/vendor/bin/phpunit'
```

## Integrationstest

```bash
DDEV_DIR=~/Entwicklungsumgebung/ddev/sw6-matomo SHOP_HOST=sw6-matomo.ddev.site \
PAGE=/<seo-pfad-einer-seite> tests/integration/run.sh
```

Startet im Container einen Mock-Matomo (:8099) sowie zwei Prod-Shopware-Server (:8088 mit, :8090 ohne HTTP-Cache).
Im Dev-Env sind Antworten wegen des Profilers `private` und nie cachebar, deshalb der Prod-Server für Cache-Treffer.
