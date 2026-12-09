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

use Symfony\Component\HttpFoundation\Request;

/**
 * Interner Header, der die Sales-Channel-ID einer Storefront-Antwort mit in den HTTP-Cache trägt.
 *
 * Bei einem Cache-Treffer läuft der Kernel nicht, der Request kennt seinen Sales Channel dann
 * nicht. Der Header wird mitgecacht und vor der Auslieferung immer wieder entfernt.
 */
final class SalesChannelMarker
{
    public const HEADER = 'X-Wsc-Matomo-Sc';

    private const SALES_CHANNEL_ID_ATTRIBUTE = 'sw-sales-channel-id';

    private const ROUTE_SCOPE_ATTRIBUTE = '_routeScope';

    private const STOREFRONT_SCOPE = 'storefront';

    /**
     * Sales-Channel-ID eines Storefront-Requests im Kernel (nach dem RequestTransformer) oder null
     * (Admin, API, Store-API, kein Sales Channel).
     */
    public static function fromKernelRequest(Request $request): ?string
    {
        $scopes = $request->attributes->get(self::ROUTE_SCOPE_ATTRIBUTE, []);

        if (!\is_array($scopes) || !\in_array(self::STOREFRONT_SCOPE, $scopes, true)) {
            return null;
        }

        return self::normalize($request->attributes->get(self::SALES_CHANNEL_ID_ATTRIBUTE));
    }

    /**
     * Gültige Shopware-ID (32 Hex-Zeichen) in Kleinschreibung oder null.
     */
    public static function normalize(mixed $value): ?string
    {
        if (!\is_string($value) || 1 !== preg_match('/^[0-9a-f]{32}$/i', $value)) {
            return null;
        }

        return strtolower($value);
    }
}
