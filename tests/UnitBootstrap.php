<?php

declare(strict_types=1);

/*
 * This file is part of WSC Shopware Matomo AI Tracking Plugin.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

// Unit tests only need the autoloader of a Shopware project (no kernel, no database).
// Order: explicit env var, the project's own vendor dir (CI), the DDEV shop (local runs).
$autoload = getenv('WSC_AUTOLOAD') ?: '';
if ($autoload === '') {
    $autoload = is_file(dirname(__DIR__) . '/vendor/autoload.php')
        ? dirname(__DIR__) . '/vendor/autoload.php'
        : '/var/www/html/vendor/autoload.php';
}
$loader = require $autoload;

$loader->addPsr4('WSC\\WSCPluginSWMatomo\\', dirname(__DIR__) . '/src/');
$loader->addPsr4('WSC\\WSCPluginSWMatomo\\Tests\\', __DIR__);
