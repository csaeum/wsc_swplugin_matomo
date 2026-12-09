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
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Event\BeforeSendResponseEvent;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use WSC\WSCPluginSWMatomo\Config\TrackingSettings;
use WSC\WSCPluginSWMatomo\Subscriber\AiBotTrackingSubscriber;
use WSC\WSCPluginSWMatomo\Tracking\AiBotTracker;
use WSC\WSCPluginSWMatomo\Tracking\SalesChannelMarker;

final class AiBotTrackingSubscriberTest extends TestCase
{
    private const ID = '0189f3e2a3b04d5ab1c2d3e4f5a6b7c8';

    private const OTHER_ID = '0189f3e2a3b04d5ab1c2d3e4f5a6b7c9';

    private const BOT = 'Mozilla/5.0 (compatible; ChatGPT-User/1.0; +https://openai.com/bot)';

    /**
     * @var list<array{string, string, mixed}>
     */
    private array $sent = [];

    private int $configReads = 0;

    /**
     * @var list<\Closure>
     */
    private array $deferred = [];

    private function subscriber(?LoggerInterface $logger = null, bool $unreachable = false): AiBotTrackingSubscriber
    {
        $systemConfig = $this->createMock(SystemConfigService::class);
        $systemConfig->method('get')->willReturnCallback(function (string $key, ?string $salesChannelId): mixed {
            ++$this->configReads;
            // Sales channel 1 is configured, sales channel 2 has tracking disabled
            $values = [
                self::ID => ['enabled' => true, 'matomoUrl' => 'https://matomo.example.com', 'siteId' => 9, 'excludedPaths' => '/checkout'],
                self::OTHER_ID => ['enabled' => false, 'matomoUrl' => 'https://matomo.example.com', 'siteId' => 10],
            ];

            return $values[$salesChannelId][substr($key, \strlen('WSCPluginSWMatomo.config.'))] ?? null;
        });

        $client = new MockHttpClient(function (string $method, string $url, array $options) use ($unreachable): MockResponse {
            if ($unreachable) {
                throw new TransportException('down');
            }
            $this->sent[] = [$method, $url, $options['body']];

            return new MockResponse('', ['http_code' => 204]);
        });

        return new AiBotTrackingSubscriber(
            new TrackingSettings($systemConfig),
            new AiBotTracker($client),
            $logger,
            function (\Closure $task): void {
                $this->deferred[] = $task;
            },
        );
    }

    private function response(?string $salesChannelId = self::ID): Response
    {
        $response = new Response('<html></html>');
        if (null !== $salesChannelId) {
            $response->headers->set(SalesChannelMarker::HEADER, $salesChannelId);
        }

        return $response;
    }

    private function handle(AiBotTrackingSubscriber $subscriber, Request $request, Response $response): void
    {
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent($request, $response));
        $subscriber->onKernelTerminate(new TerminateEvent($this->createMock(HttpKernelInterface::class), $request, $response));
    }

    private static function request(string $ua = self::BOT, string $uri = 'https://shop.example.com/page', string $method = 'GET'): Request
    {
        return Request::create($uri, $method, server: ['HTTP_USER_AGENT' => $ua]);
    }

    public function testTracksAiChatbotExactlyOnce(): void
    {
        $this->handle($this->subscriber(), self::request(), $this->response());

        self::assertCount(1, $this->sent);
        [$method, $url, $body] = $this->sent[0];
        self::assertSame('POST', $method);
        self::assertSame('https://matomo.example.com/matomo.php', $url);
        parse_str((string) $body, $params);
        self::assertSame('9', $params['idsite']);
        self::assertSame('https://shop.example.com/page', $params['url']);
        self::assertSame(self::BOT, $params['ua']);
    }

    public function testRemovesTheInternalHeaderAlways(): void
    {
        $subscriber = $this->subscriber();

        foreach ([self::BOT, 'Mozilla/5.0 Chrome/130'] as $ua) {
            $response = $this->response();
            $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request($ua), $response));
            self::assertFalse($response->headers->has(SalesChannelMarker::HEADER));
        }

        $invalid = $this->response("bad\r\nvalue");
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(), $invalid));
        self::assertFalse($invalid->headers->has(SalesChannelMarker::HEADER));
    }

    public function testDoesNotSendTwiceForRepeatedFlush(): void
    {
        $subscriber = $this->subscriber();
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(), $this->response()));

        $subscriber->flush();
        $subscriber->flush();

        self::assertCount(1, $this->sent);
    }

    public function testBrowserAndCrawlersAreNotTracked(): void
    {
        foreach (['Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0 Safari/537.36', 'Mozilla/5.0 (compatible; Googlebot/2.1)', ''] as $ua) {
            $this->handle($this->subscriber(), self::request($ua), $this->response());
        }

        self::assertSame([], $this->sent);
    }

    public function testResponsesWithoutMarkerAreNotTracked(): void
    {
        // Admin, API, Store-API and everything else outside the storefront carry no marker
        $this->handle($this->subscriber(), self::request(uri: 'https://shop.example.com/api/x'), $this->response(null));

        self::assertSame([], $this->sent);
        self::assertSame(0, $this->configReads);
    }

    public function testPostRequestsAreNotTracked(): void
    {
        $this->handle($this->subscriber(), self::request(method: 'POST'), $this->response());

        self::assertSame([], $this->sent);
    }

    public function testExcludedPathsAreNotTracked(): void
    {
        $this->handle($this->subscriber(), self::request(uri: 'https://shop.example.com/de/checkout/cart'), $this->response());

        self::assertSame([], $this->sent);
    }

    public function testSalesChannelWithDisabledTrackingIsNotTracked(): void
    {
        $this->handle($this->subscriber(), self::request(), $this->response(self::OTHER_ID));

        self::assertSame([], $this->sent);
    }

    public function testNormalVisitorsCostNoConfigurationLookupWithoutMarker(): void
    {
        $this->handle($this->subscriber(), self::request('Mozilla/5.0 Chrome/130'), $this->response(null));

        self::assertSame(0, $this->configReads);
    }

    public function testUnreachableMatomoOnlyLogs(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(self::stringContains('down'));

        $this->handle($this->subscriber($logger, true), self::request(), $this->response());

        self::assertSame([], $this->sent);
    }

    public function testNothingIsSentBeforeTerminate(): void
    {
        $subscriber = $this->subscriber();
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(), $this->response()));

        self::assertSame([], $this->sent, 'sending must wait until the response has been delivered');
    }

    public function testCacheHitsAreSentByTheDeferredFallbackWithoutTerminate(): void
    {
        // Symfony's HttpCache does not dispatch kernel.terminate for cache hits
        $subscriber = $this->subscriber();
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(), $this->response()));

        self::assertSame([], $this->sent);
        self::assertCount(1, $this->deferred);

        ($this->deferred[0])();

        self::assertCount(1, $this->sent);
    }

    public function testTerminateAndFallbackTogetherSendOnlyOnce(): void
    {
        $subscriber = $this->subscriber();
        $this->handle($subscriber, self::request(), $this->response());
        ($this->deferred[0])();

        self::assertCount(1, $this->sent);
    }

    public function testFallbackIsRegisteredOnlyOncePerProcess(): void
    {
        $subscriber = $this->subscriber();
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(), $this->response()));
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(uri: 'https://shop.example.com/b'), $this->response()));

        self::assertCount(1, $this->deferred);
        ($this->deferred[0])();
        self::assertCount(2, $this->sent);
    }

    public function testNoFallbackIsRegisteredForNonBots(): void
    {
        $this->handle($this->subscriber(), self::request('Mozilla/5.0 Chrome/130'), $this->response());

        self::assertSame([], $this->deferred);
    }

    public function testResetDropsPendingPayloads(): void
    {
        $subscriber = $this->subscriber();
        $subscriber->onBeforeSendResponse(new BeforeSendResponseEvent(self::request(), $this->response()));
        $subscriber->reset();
        $subscriber->flush();

        self::assertSame([], $this->sent);
    }
}
