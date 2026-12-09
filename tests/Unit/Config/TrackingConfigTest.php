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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WSC\WSCPluginSWMatomo\Config\TrackingConfig;

final class TrackingConfigTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function valid(): array
    {
        return ['enabled' => true, 'matomoUrl' => 'https://matomo.example.com', 'siteId' => 3];
    }

    public function testBuildsFromValidValues(): void
    {
        $config = TrackingConfig::fromValues(self::valid());

        self::assertNotNull($config);
        self::assertSame('https://matomo.example.com', $config->matomoUrl);
        self::assertSame(3, $config->siteId);
        self::assertSame(TrackingConfig::DEFAULT_TIMEOUT, $config->timeout);
        self::assertSame('https://matomo.example.com/matomo.php', $config->getEndpoint());
        self::assertSame([], $config->additionalUserAgents);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalid(): iterable
    {
        yield 'disabled' => [['enabled' => false] + self::valid()];
        yield 'enabled missing' => [['matomoUrl' => 'https://m.example.com', 'siteId' => 1]];
        yield 'url missing' => [['enabled' => true, 'siteId' => 1]];
        yield 'url empty' => [['matomoUrl' => ' '] + self::valid()];
        yield 'url without scheme' => [['matomoUrl' => 'matomo.example.com'] + self::valid()];
        yield 'url ftp' => [['matomoUrl' => 'ftp://matomo.example.com'] + self::valid()];
        yield 'url javascript' => [['matomoUrl' => 'javascript:alert(1)'] + self::valid()];
        yield 'url with credentials' => [['matomoUrl' => 'https://user:pw@matomo.example.com'] + self::valid()];
        yield 'url not a string' => [['matomoUrl' => ['x']] + self::valid()];
        yield 'site id missing' => [['enabled' => true, 'matomoUrl' => 'https://m.example.com']];
        yield 'site id zero' => [['siteId' => 0] + self::valid()];
        yield 'site id text' => [['siteId' => 'abc'] + self::valid()];
        yield 'site id null' => [['siteId' => null] + self::valid()];
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('invalid')]
    public function testReturnsNullWhenInactiveOrInvalid(array $values): void
    {
        self::assertNull(TrackingConfig::fromValues($values));
    }

    public function testAcceptsStringValuesFromTheDatabase(): void
    {
        $config = TrackingConfig::fromValues(['enabled' => '1', 'matomoUrl' => 'https://m.example.com', 'siteId' => '7', 'timeout' => '1.5']);

        self::assertNotNull($config);
        self::assertSame(7, $config->siteId);
        self::assertSame(1.5, $config->timeout);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function urls(): iterable
    {
        yield 'trailing slash' => ['https://m.example.com/', 'https://m.example.com'];
        yield 'with matomo.php' => ['https://m.example.com/matomo.php', 'https://m.example.com'];
        yield 'subdirectory' => ['https://example.com/matomo/', 'https://example.com/matomo'];
        yield 'subdirectory with matomo.php' => ['https://example.com/matomo/matomo.php', 'https://example.com/matomo'];
        yield 'port' => ['http://localhost:8099', 'http://localhost:8099'];
        yield 'query dropped' => ['https://m.example.com/?x=1#a', 'https://m.example.com'];
        yield 'upper case scheme' => ['HTTPS://m.example.com', 'https://m.example.com'];
        yield 'surrounding blanks' => ['  https://m.example.com  ', 'https://m.example.com'];
    }

    #[DataProvider('urls')]
    public function testNormalizesTheMatomoUrl(string $input, string $expected): void
    {
        $config = TrackingConfig::fromValues(['matomoUrl' => $input] + self::valid());

        self::assertNotNull($config);
        self::assertSame($expected, $config->matomoUrl);
    }

    /**
     * @return iterable<string, array{mixed, float}>
     */
    public static function timeouts(): iterable
    {
        yield 'null' => [null, 2.0];
        yield 'zero' => [0, 2.0];
        yield 'negative' => [-1, 2.0];
        yield 'text' => ['abc', 2.0];
        yield 'normal' => [0.5, 0.5];
        yield 'too large' => [60, 10.0];
    }

    #[DataProvider('timeouts')]
    public function testNormalizesTheTimeout(mixed $input, float $expected): void
    {
        $config = TrackingConfig::fromValues(['timeout' => $input] + self::valid());

        self::assertNotNull($config);
        self::assertSame($expected, $config->timeout);
    }

    public function testParsesListsFromTextareas(): void
    {
        $config = TrackingConfig::fromValues([
            'additionalUserAgents' => "My-Bot\r\n\r\n  Other-Bot  \nMy-Bot",
            'ignoredUserAgents' => 'Claude-User',
            'excludedPaths' => "/checkout/\naccount\n/\n\n/de/impressum\n/checkout",
        ] + self::valid());

        self::assertNotNull($config);
        self::assertSame(['My-Bot', 'Other-Bot'], $config->additionalUserAgents);
        self::assertSame(['Claude-User'], $config->ignoredUserAgents);
        self::assertSame(['/checkout', '/account', '/de/impressum'], $config->excludedPaths);
    }
}
