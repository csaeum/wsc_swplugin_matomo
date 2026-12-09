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

namespace WSC\WSCPluginSWMatomo;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

class WSCPluginSWMatomo extends Plugin
{
    public const CONFIG_PREFIX = 'WSCPluginSWMatomo.config.';

    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        // "Delete all data": only the plugin configuration, the plugin creates no tables
        $connection = $this->container?->get(Connection::class);

        if (!$connection instanceof Connection) {
            throw new \RuntimeException('Database connection not available');
        }

        $connection->executeStatement(
            'DELETE FROM system_config WHERE configuration_key LIKE :prefix',
            ['prefix' => self::CONFIG_PREFIX . '%']
        );
    }
}
