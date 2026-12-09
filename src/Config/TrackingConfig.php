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

/**
 * Unveränderliche Tracking-Konfiguration eines Sales Channels.
 *
 * Existiert nur für vollständig und gültig konfigurierte, aktive Sales Channels.
 */
final class TrackingConfig
{
    public const DEFAULT_TIMEOUT = 2.0;

    public const MAX_TIMEOUT = 10.0;

    public const SOURCE = 'Shopware';

    /**
     * @param list<string> $additionalUserAgents
     * @param list<string> $ignoredUserAgents
     * @param list<string> $excludedPaths
     */
    public function __construct(
        public readonly string $matomoUrl,
        public readonly int $siteId,
        public readonly float $timeout,
        public readonly array $additionalUserAgents,
        public readonly array $ignoredUserAgents,
        public readonly array $excludedPaths,
    ) {
    }

    /**
     * Baut die Konfiguration aus den rohen Plugin-Konfigurationswerten.
     *
     * @param array<string, mixed> $values Schlüssel ohne Domain-Präfix (enabled, matomoUrl, siteId, ...)
     *
     * @return TrackingConfig|null null, wenn inaktiv oder unvollständig bzw. ungültig
     */
    public static function fromValues(array $values): ?self
    {
        if (true !== filter_var($values['enabled'] ?? false, \FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $url = self::normalizeUrl($values['matomoUrl'] ?? null);
        $siteId = filter_var($values['siteId'] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (null === $url || false === $siteId) {
            return null;
        }

        return new self(
            $url,
            $siteId,
            self::normalizeTimeout($values['timeout'] ?? null),
            self::lines($values['additionalUserAgents'] ?? null),
            self::lines($values['ignoredUserAgents'] ?? null),
            self::normalizePaths($values['excludedPaths'] ?? null),
        );
    }

    /**
     * Matomo-Endpunkt für das Tracking.
     */
    public function getEndpoint(): string
    {
        return $this->matomoUrl . '/matomo.php';
    }

    /**
     * Nur http(s)-URL, ohne Query/Fragment, ohne abschließenden Slash und ohne /matomo.php.
     */
    private static function normalizeUrl(mixed $value): ?string
    {
        if (!\is_string($value) || '' === trim($value)) {
            return null;
        }

        $parts = parse_url(trim($value));

        if (false === $parts || !isset($parts['scheme'], $parts['host']) || !\in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            // Credentials in the URL would end up in logs
            return null;
        }

        $path = rtrim($parts['path'] ?? '', '/');
        $path = (string) preg_replace('#/matomo\.php$#i', '', $path);

        return strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') . $path;
    }

    private static function normalizeTimeout(mixed $value): float
    {
        $timeout = filter_var($value, \FILTER_VALIDATE_FLOAT);

        if (false === $timeout || $timeout <= 0) {
            return self::DEFAULT_TIMEOUT;
        }

        return min($timeout, self::MAX_TIMEOUT);
    }

    /**
     * @return list<string>
     */
    private static function lines(mixed $value): array
    {
        if (!\is_string($value)) {
            return [];
        }

        $lines = array_map('trim', preg_split('/\R/', $value) ?: []);

        return array_values(array_unique(array_filter($lines, static fn (string $line): bool => '' !== $line)));
    }

    /**
     * Pfad-Präfixe: führender Slash, kein abschließender Slash.
     *
     * @return list<string>
     */
    private static function normalizePaths(mixed $value): array
    {
        $paths = [];

        foreach (self::lines($value) as $line) {
            $path = '/' . trim($line, '/');

            if ('/' !== $path) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }
}
