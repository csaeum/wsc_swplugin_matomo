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

namespace WSC\WSCPluginSWMatomo\Tests\Unit\Tracking;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use WSC\WSCPluginSWMatomo\Tracking\SalesChannelMarker;

final class SalesChannelMarkerTest extends TestCase
{
    private const ID = '0189f3e2a3b04d5ab1c2d3e4f5a6b7c8';

    /**
     * @param array<string, mixed> $attributes
     */
    #[DataProvider('requests')]
    public function testResolvesTheSalesChannelOfKernelRequests(array $attributes, ?string $expected): void
    {
        $request = new Request();
        $request->attributes->add($attributes);

        self::assertSame($expected, SalesChannelMarker::fromKernelRequest($request));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string|null}>
     */
    public static function requests(): iterable
    {
        yield 'storefront' => [['_routeScope' => ['storefront'], 'sw-sales-channel-id' => self::ID], self::ID];
        yield 'upper case id' => [['_routeScope' => ['storefront'], 'sw-sales-channel-id' => strtoupper(self::ID)], self::ID];
        yield 'store api' => [['_routeScope' => ['store-api'], 'sw-sales-channel-id' => self::ID], null];
        yield 'admin api' => [['_routeScope' => ['api'], 'sw-sales-channel-id' => self::ID], null];
        yield 'no scope' => [['sw-sales-channel-id' => self::ID], null];
        yield 'scope not an array' => [['_routeScope' => 'storefront', 'sw-sales-channel-id' => self::ID], null];
        yield 'no sales channel' => [['_routeScope' => ['storefront']], null];
        yield 'invalid id' => [['_routeScope' => ['storefront'], 'sw-sales-channel-id' => 'not-an-id'], null];
    }

    /**
     * @return iterable<string, array{mixed, string|null}>
     */
    public static function ids(): iterable
    {
        yield 'valid' => [self::ID, self::ID];
        yield 'with dashes' => ['0189f3e2-a3b0-4d5a-b1c2-d3e4f5a6b7c8', null];
        yield 'too short' => ['abc', null];
        yield 'injection' => [self::ID . "\r\nX-Evil: 1", null];
        yield 'null' => [null, null];
        yield 'int' => [123, null];
    }

    #[DataProvider('ids')]
    public function testNormalizesIds(mixed $value, ?string $expected): void
    {
        self::assertSame($expected, SalesChannelMarker::normalize($value));
    }
}
