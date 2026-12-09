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
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WSC\WSCPluginSWMatomo\Config\TrackingConfig;
use WSC\WSCPluginSWMatomo\Tracking\AiBotTracker;

final class AiBotTrackerTest extends TestCase
{
    private const BOT = 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot';

    private static function config(string $excludedPaths = "/admin\n/api\n/store-api\n/checkout\n/account"): TrackingConfig
    {
        $config = TrackingConfig::fromValues([
            'enabled' => true,
            'matomoUrl' => 'https://matomo.example.com',
            'siteId' => 4,
            'excludedPaths' => $excludedPaths,
        ]);
        self::assertNotNull($config);

        return $config;
    }

    private static function request(string $uri = 'https://shop.example.com/Shirts/?a=1', string $ua = self::BOT, string $method = 'GET'): Request
    {
        $request = Request::create($uri, $method, server: ['HTTP_USER_AGENT' => $ua]);
        $request->server->set('REQUEST_TIME_FLOAT', microtime(true) - 0.25);

        return $request;
    }

    public function testTracksAiChatbotOnStorefrontPage(): void
    {
        self::assertTrue((new AiBotTracker())->shouldTrack(self::request(), self::config()));
    }

    /**
     * @return iterable<string, array{Request}>
     */
    public static function notTracked(): iterable
    {
        yield 'browser' => [self::request(ua: 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0 Safari/537.36')];
        yield 'googlebot' => [self::request(ua: 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')];
        yield 'gptbot crawler' => [self::request(ua: 'Mozilla/5.0 (compatible; GPTBot/1.2; +https://openai.com/gptbot)')];
        yield 'no user agent' => [self::request(ua: '')];
        yield 'post' => [self::request(method: 'POST')];
        yield 'head' => [self::request(method: 'HEAD')];
        yield 'admin' => [self::request('https://shop.example.com/admin')];
        yield 'admin sub path' => [self::request('https://shop.example.com/admin/index.html')];
        yield 'api' => [self::request('https://shop.example.com/api/product')];
        yield 'store api' => [self::request('https://shop.example.com/store-api/context')];
        yield 'checkout' => [self::request('https://shop.example.com/checkout/cart')];
        yield 'checkout with language prefix' => [self::request('https://shop.example.com/de/checkout/cart')];
        yield 'account' => [self::request('https://shop.example.com/account')];
    }

    #[DataProvider('notTracked')]
    public function testDoesNotTrack(Request $request): void
    {
        self::assertFalse((new AiBotTracker())->shouldTrack($request, self::config()));
    }

    public function testDoesNotTrackXhr(): void
    {
        $request = self::request();
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        self::assertFalse((new AiBotTracker())->shouldTrack($request, self::config()));
    }

    public function testDoesNotTrackEsiSubRequests(): void
    {
        $request = self::request();
        $request->attributes->set('_sw_esi', true);

        self::assertFalse((new AiBotTracker())->shouldTrack($request, self::config()));
    }

    public function testExclusionRespectsSegmentBoundaries(): void
    {
        self::assertTrue((new AiBotTracker())->shouldTrack(self::request('https://shop.example.com/checkout-guide'), self::config()));
        self::assertTrue((new AiBotTracker())->shouldTrack(self::request('https://shop.example.com/accounting'), self::config()));
    }

    public function testExclusionsAreConfigurable(): void
    {
        $tracker = new AiBotTracker();

        self::assertTrue($tracker->shouldTrack(self::request('https://shop.example.com/checkout/cart'), self::config('/internal')));
        self::assertFalse($tracker->shouldTrack(self::request('https://shop.example.com/internal/page'), self::config('/internal')));
    }

    public function testConfiguredUserAgentListsApply(): void
    {
        $config = TrackingConfig::fromValues([
            'enabled' => true, 'matomoUrl' => 'https://m.example.com', 'siteId' => 1,
            'additionalUserAgents' => 'Custom-Fetcher',
            'ignoredUserAgents' => 'ChatGPT-User',
        ]);
        self::assertNotNull($config);
        $tracker = new AiBotTracker();

        self::assertTrue($tracker->shouldTrack(self::request(ua: 'Custom-Fetcher/1.0'), $config));
        self::assertFalse($tracker->shouldTrack(self::request(), $config));
    }

    public function testCreatesPayloadWithAllMatomoFields(): void
    {
        $response = new Response('<html>0123456789</html>', 200);

        $payload = (new AiBotTracker())->createPayload(self::request(), $response, self::config());

        self::assertSame(4, $payload['idsite']);
        self::assertSame(1, $payload['rec']);
        self::assertSame(1, $payload['recMode']);
        self::assertSame('https://shop.example.com/Shirts/?a=1', $payload['url']);
        self::assertSame(self::BOT, $payload['ua']);
        self::assertSame(200, $payload['http_status']);
        self::assertSame(23, $payload['bw_bytes']);
        self::assertGreaterThanOrEqual(200, $payload['pf_srv']);
        self::assertSame('Shopware', $payload['source']);
        self::assertSame(0, $payload['send_image']);
        self::assertArrayNotHasKey('cip', $payload);
        self::assertArrayNotHasKey('token_auth', $payload);
    }

    public function testPayloadPrefersContentLengthAndKeepsStatus(): void
    {
        $response = new Response('x', 404, ['Content-Length' => '999']);

        $payload = (new AiBotTracker())->createPayload(self::request(), $response, self::config());

        self::assertSame(404, $payload['http_status']);
        self::assertSame(999, $payload['bw_bytes']);
    }

    public function testSendsFormEncodedPostToMatomo(): void
    {
        $captured = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$captured): MockResponse {
            $captured = ['method' => $method, 'url' => $url, 'body' => $options['body'], 'timeout' => $options['timeout']];

            return new MockResponse('', ['http_code' => 204]);
        });
        $tracker = new AiBotTracker($client);
        $payload = $tracker->createPayload(self::request(), new Response('abc'), self::config());

        self::assertNull($tracker->send(self::config(), $payload));
        self::assertSame('POST', $captured['method']);
        self::assertSame('https://matomo.example.com/matomo.php', $captured['url']);
        self::assertSame(2.0, $captured['timeout']);
        parse_str((string) $captured['body'], $body);
        self::assertSame('4', $body['idsite']);
        self::assertSame('1', $body['recMode']);
        self::assertSame(self::BOT, $body['ua']);
    }

    public function testReturnsErrorMessageOnHttpError(): void
    {
        $client = new MockHttpClient(new MockResponse('nope', ['http_code' => 503]));
        $tracker = new AiBotTracker($client);

        $error = $tracker->send(self::config(), ['url' => 'https://shop.example.com/', 'ua' => 'ChatGPT-User/1.0']);

        self::assertNotNull($error);
        self::assertStringContainsString('503', $error);
    }

    public function testNeverThrowsWhenMatomoIsUnreachable(): void
    {
        $client = new MockHttpClient(static function (): never {
            throw new TransportException('Connection refused');
        });

        $error = (new AiBotTracker($client))->send(self::config(), ['url' => 'https://shop.example.com/', 'ua' => 'ChatGPT-User/1.0']);

        self::assertNotNull($error);
        self::assertStringContainsString('Connection refused', $error);
    }
}
