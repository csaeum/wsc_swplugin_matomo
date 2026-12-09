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

namespace WSC\WSCPluginSWMatomo\Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use WSC\WSCPluginSWMatomo\Config\TrackingSettings;

final class TrackingSettingsTest extends TestCase
{
    private const SALES_CHANNEL = '0189f3e2a3b04d5ab1c2d3e4f5a6b7c8';

    public function testReadsTheValuesForTheSalesChannel(): void
    {
        $systemConfig = $this->createMock(SystemConfigService::class);
        $systemConfig->method('get')->willReturnCallback(static fn (string $key, ?string $salesChannelId): mixed => self::SALES_CHANNEL === $salesChannelId ? [
            'WSCPluginSWMatomo.config.enabled' => true,
            'WSCPluginSWMatomo.config.matomoUrl' => 'https://matomo.example.com',
            'WSCPluginSWMatomo.config.siteId' => 5,
        ][$key] ?? null : null);

        $config = (new TrackingSettings($systemConfig))->forSalesChannel(self::SALES_CHANNEL);

        self::assertNotNull($config);
        self::assertSame(5, $config->siteId);
    }

    public function testReturnsNullForSalesChannelWithDisabledTracking(): void
    {
        $systemConfig = $this->createMock(SystemConfigService::class);
        $systemConfig->method('get')->willReturnCallback(static fn (string $key): mixed => [
            'WSCPluginSWMatomo.config.enabled' => false,
            'WSCPluginSWMatomo.config.matomoUrl' => 'https://matomo.example.com',
            'WSCPluginSWMatomo.config.siteId' => 5,
        ][$key] ?? null);

        self::assertNull((new TrackingSettings($systemConfig))->forSalesChannel(self::SALES_CHANNEL));
    }

    public function testReturnsNullWithoutAnyConfiguration(): void
    {
        $systemConfig = $this->createMock(SystemConfigService::class);
        $systemConfig->method('get')->willReturn(null);

        self::assertNull((new TrackingSettings($systemConfig))->forSalesChannel(self::SALES_CHANNEL));
    }
}
