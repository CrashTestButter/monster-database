<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 10)]
class ApiWriteProtectionListener
{
    public function __construct(
        #[Autowire('%env(API_WRITE_TOKEN)%')] private readonly string $writeToken,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        if ($request->isMethod('GET')) {
            return;
        }

        // Sprite pool and tools are public - anyone can contribute and split
        $routeName = $request->attributes->getString('_route');
        if (str_contains($routeName, 'sprite_pool') || str_contains($routeName, 'tools_')) {
            return;
        }

        if ($this->writeToken === '') {
            return;
        }

        $header = $request->headers->get('Authorization', '');
        if ($header === 'Bearer ' . $this->writeToken) {
            return;
        }

        $event->setResponse(new JsonResponse(
            ['error' => 'Write access requires a valid API token'],
            Response::HTTP_FORBIDDEN,
        ));
    }
}
