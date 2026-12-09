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

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Event\BeforeSendResponseEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;
use WSC\WSCPluginSWMatomo\Config\TrackingConfig;
use WSC\WSCPluginSWMatomo\Config\TrackingSettings;
use WSC\WSCPluginSWMatomo\Tracking\AiBotTracker;
use WSC\WSCPluginSWMatomo\Tracking\SalesChannelMarker;

/**
 * Erfasst KI-Chatbot-Abrufe, auch wenn die Antwort aus dem HTTP-Cache kommt.
 *
 * BeforeSendResponseEvent wird laut Shopware für jede Antwort des HttpCacheKernel ausgelöst:
 * bei Cache-Treffern, Fehlschlägen und mit externem Reverse Proxy (dann nur für Requests, die
 * PHP erreichen). Hier liegt die Payload-Erstellung, gesendet wird erst in kernel.terminate,
 * also nach der Auslieferung. Der Bot wartet nie auf Matomo, Fehler werden nur geloggt.
 */
final class AiBotTrackingSubscriber implements EventSubscriberInterface, ResetInterface
{
    /**
     * @var list<array{TrackingConfig, array<string, int|string>}>
     */
    private array $pending = [];

    public function __construct(
        private readonly TrackingSettings $settings,
        private readonly AiBotTracker $tracker,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            BeforeSendResponseEvent::class => 'onBeforeSendResponse',
            KernelEvents::TERMINATE => 'onKernelTerminate',
        ];
    }

    public function onBeforeSendResponse(BeforeSendResponseEvent $event): void
    {
        $response = $event->getResponse();

        // The internal header must never reach the client, not even for non-bots
        $salesChannelId = SalesChannelMarker::normalize($response->headers->get(SalesChannelMarker::HEADER));
        $response->headers->remove(SalesChannelMarker::HEADER);

        $request = $event->getRequest();

        // Cheap checks first: normal visitors must not cost a configuration lookup
        if (null === $salesChannelId || !self::isCandidate($request)) {
            return;
        }

        try {
            $config = $this->settings->forSalesChannel($salesChannelId);

            if (null === $config || !$this->tracker->shouldTrack($request, $config)) {
                return;
            }

            $this->pending[] = [$config, $this->tracker->createPayload($request, $response, $config)];
        } catch (\Throwable $exception) {
            // Tracking must never disturb the response
            $this->logger?->warning('Matomo AI tracking skipped: ' . $exception->getMessage());
        }
    }

    public function onKernelTerminate(TerminateEvent $event): void
    {
        $this->flush();
    }

    /**
     * Sendet alle vorgemerkten Payloads. Wirft nie.
     */
    public function flush(): void
    {
        $pending = $this->pending;
        $this->pending = [];

        foreach ($pending as [$config, $payload]) {
            try {
                if (null !== ($error = $this->tracker->send($config, $payload))) {
                    $this->logger?->warning('Matomo AI tracking failed: ' . $error);
                }
            } catch (\Throwable $exception) {
                $this->logger?->warning('Matomo AI tracking failed: ' . $exception->getMessage());
            }
        }
    }

    public function reset(): void
    {
        $this->pending = [];
    }

    private static function isCandidate(Request $request): bool
    {
        return $request->isMethod(Request::METHOD_GET) && '' !== trim((string) $request->headers->get('User-Agent', ''));
    }
}
