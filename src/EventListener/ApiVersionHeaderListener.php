<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::RESPONSE, priority: 0)]
class ApiVersionHeaderListener
{
    private const V1_SUNSET = 'Sun, 01 Nov 2026 00:00:00 GMT';

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $version = $event->getRequest()->attributes->getString('_api_version');
        if ($version === '') {
            return;
        }

        $response = $event->getResponse();
        $response->headers->set('API-Version', $version);

        if ($version === 'v1') {
            $response->headers->set('Deprecation', 'true');
            $response->headers->set('Sunset', self::V1_SUNSET);
            $response->headers->set('Link', '</api/v2/monsters>; rel="successor-version"');
        }
    }
}
