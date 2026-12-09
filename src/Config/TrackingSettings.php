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

namespace WSC\WSCPluginSWMatomo\Config;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use WSC\WSCPluginSWMatomo\WSCPluginSWMatomo;

/**
 * Liest die Plugin-Konfiguration pro Sales Channel (Vererbung auf die globale Konfiguration).
 */
class TrackingSettings
{
    private const KEYS = ['enabled', 'matomoUrl', 'siteId', 'timeout', 'additionalUserAgents', 'ignoredUserAgents', 'excludedPaths'];

    public function __construct(private readonly SystemConfigService $systemConfig)
    {
    }

    public function forSalesChannel(string $salesChannelId): ?TrackingConfig
    {
        $values = [];

        foreach (self::KEYS as $key) {
            // get() falls back to the global value when the sales channel has no own value
            $values[$key] = $this->systemConfig->get(WSCPluginSWMatomo::CONFIG_PREFIX . $key, $salesChannelId);
        }

        return TrackingConfig::fromValues($values);
    }
}
