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

namespace WSC\WSCPluginSWMatomo\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use WSC\WSCPluginSWMatomo\Tracking\SalesChannelMarker;

/**
 * Schreibt die Sales-Channel-ID als internen Header in jede Storefront-Antwort.
 *
 * Läuft nur, wenn der Kernel läuft (Cache-Fehlschlag oder kein Cache). Die Antwort wird mit dem
 * Header gecacht; bei späteren Cache-Treffern liest der AiBotTrackingSubscriber ihn daraus.
 * Der Header enthält nur die ID, keine Konfiguration, geänderte Einstellungen wirken sofort.
 */
final class SalesChannelMarkerSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onKernelResponse'];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $salesChannelId = SalesChannelMarker::fromKernelRequest($event->getRequest());

        if (null !== $salesChannelId) {
            $event->getResponse()->headers->set(SalesChannelMarker::HEADER, $salesChannelId);
        }
    }
}
