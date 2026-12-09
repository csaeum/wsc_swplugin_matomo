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

namespace WSC\WSCPluginSWMatomo\Tracking;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use WSC\WSCPluginSWMatomo\Config\TrackingConfig;
use WSC\WSCPluginSWMatomo\Detector\AiBotDetector;

/**
 * Entscheidet, ob ein Request getrackt wird, baut die Matomo-Payload und sendet sie.
 *
 * Gesendet werden die Felder der Matomo-Doku für recMode=1: idsite, rec, recMode, ua, url
 * (Pflicht) sowie http_status, bw_bytes, pf_srv, source (optional). cip und token_auth werden
 * bewusst nicht gesendet: keine IP-Weitergabe, keine Geheimnisse in der Konfiguration.
 */
class AiBotTracker
{
    /**
     * Marks ESI sub requests of the Shopware HTTP cache (they are not page views).
     */
    private const ESI_ATTRIBUTE = '_sw_esi';

    /**
     * @var array<string, AiBotDetector>
     */
    private array $detectors = [];

    public function __construct(private ?HttpClientInterface $httpClient = null)
    {
    }

    public function shouldTrack(Request $request, TrackingConfig $config): bool
    {
        if (!$request->isMethod(Request::METHOD_GET) || $request->isXmlHttpRequest() || $request->attributes->has(self::ESI_ATTRIBUTE)) {
            return false;
        }

        if (self::isExcluded($request->getPathInfo(), $config->excludedPaths)) {
            return false;
        }

        return $this->getDetector($config)->isAiBot((string) $request->headers->get('User-Agent', ''));
    }

    /**
     * @return array<string, int|string>
     */
    public function createPayload(Request $request, Response $response, TrackingConfig $config): array
    {
        return [
            'idsite' => $config->siteId,
            'rec' => 1,
            'recMode' => 1,
            'url' => $request->getUri(),
            'ua' => (string) $request->headers->get('User-Agent', ''),
            'http_status' => $response->getStatusCode(),
            'bw_bytes' => self::getResponseSize($response),
            'pf_srv' => self::getServerTimeMs($request),
            'source' => TrackingConfig::SOURCE,
            // 204 instead of the tracking pixel: makes errors visible in the HTTP status
            'send_image' => 0,
        ];
    }

    /**
     * Sendet die Payload per POST an Matomo. Wirft nie.
     *
     * @param array<string, int|string> $payload
     *
     * @return string|null Fehlermeldung oder null bei Erfolg
     */
    public function send(TrackingConfig $config, array $payload): ?string
    {
        $this->httpClient ??= HttpClient::create();

        try {
            $response = $this->httpClient->request('POST', $config->getEndpoint(), [
                'body' => $payload,
                'timeout' => $config->timeout,
                'max_duration' => $config->timeout,
            ]);

            $status = $response->getStatusCode();

            if ($status >= 400) {
                return \sprintf('Matomo answered HTTP %d for %s (%s)', $status, $payload['url'] ?? '?', $payload['ua'] ?? '?');
            }
        } catch (\Throwable $exception) {
            return \sprintf('Matomo not reachable for %s (%s): %s', $payload['url'] ?? '?', $payload['ua'] ?? '?', $exception->getMessage());
        }

        return null;
    }

    /**
     * Präfix-Vergleich auf Segmentgrenzen, auch mit vorangestelltem Sprach-/Domain-Segment (/de/checkout).
     *
     * @param list<string> $excludedPaths
     */
    private static function isExcluded(string $path, array $excludedPaths): bool
    {
        $path = strtolower($path);
        $withoutFirstSegment = (string) preg_replace('#^/[^/]+#', '', $path);

        foreach ($excludedPaths as $excluded) {
            $excluded = strtolower($excluded);

            foreach ([$path, $withoutFirstSegment] as $candidate) {
                if ($candidate === $excluded || str_starts_with($candidate, $excluded . '/')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function getDetector(TrackingConfig $config): AiBotDetector
    {
        $key = md5(serialize([$config->additionalUserAgents, $config->ignoredUserAgents]));

        return $this->detectors[$key] ??= new AiBotDetector($config->additionalUserAgents, $config->ignoredUserAgents);
    }

    private static function getResponseSize(Response $response): int
    {
        if ($response->headers->has('Content-Length')) {
            return (int) $response->headers->get('Content-Length');
        }

        if ($response instanceof BinaryFileResponse) {
            return (int) $response->getFile()->getSize();
        }

        if ($response instanceof StreamedResponse) {
            return 0;
        }

        return \strlen((string) $response->getContent());
    }

    private static function getServerTimeMs(Request $request): int
    {
        $start = (float) $request->server->get('REQUEST_TIME_FLOAT', microtime(true));

        return max(0, (int) round((microtime(true) - $start) * 1000));
    }
}
