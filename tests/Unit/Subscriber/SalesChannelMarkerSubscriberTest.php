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

namespace WSC\WSCPluginSWMatomo\Tests\Unit\Subscriber;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use WSC\WSCPluginSWMatomo\Subscriber\SalesChannelMarkerSubscriber;
use WSC\WSCPluginSWMatomo\Tracking\SalesChannelMarker;

final class SalesChannelMarkerSubscriberTest extends TestCase
{
    private const ID = '0189f3e2a3b04d5ab1c2d3e4f5a6b7c8';

    private function dispatch(string $scope, int $type = HttpKernelInterface::MAIN_REQUEST): Response
    {
        $request = new Request();
        $request->attributes->set('_routeScope', [$scope]);
        $request->attributes->set('sw-sales-channel-id', self::ID);
        $response = new Response();

        (new SalesChannelMarkerSubscriber())->onKernelResponse(
            new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, $type, $response)
        );

        return $response;
    }

    public function testMarksStorefrontResponses(): void
    {
        self::assertSame(self::ID, $this->dispatch('storefront')->headers->get(SalesChannelMarker::HEADER));
    }

    public function testDoesNotMarkApiResponses(): void
    {
        self::assertFalse($this->dispatch('store-api')->headers->has(SalesChannelMarker::HEADER));
        self::assertFalse($this->dispatch('api')->headers->has(SalesChannelMarker::HEADER));
    }

    public function testDoesNotMarkSubRequests(): void
    {
        self::assertFalse($this->dispatch('storefront', HttpKernelInterface::SUB_REQUEST)->headers->has(SalesChannelMarker::HEADER));
    }
}
