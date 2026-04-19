<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
class ApiRateLimitListener
{
    public function __construct(
        #[Autowire(service: 'limiter.api_read')] private readonly RateLimiterFactory $apiReadLimiter,
        #[Autowire(service: 'limiter.api_write')] private readonly RateLimiterFactory $apiWriteLimiter,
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

        $ip = $request->getClientIp() ?? 'unknown';
        $limiter = $request->isMethod('GET')
            ? $this->apiReadLimiter->create($ip)
            : $this->apiWriteLimiter->create($ip);

        $limit = $limiter->consume();

        if (!$limit->isAccepted()) {
            $event->setResponse(new JsonResponse(
                ['error' => 'Rate limit exceeded. Try again later.'],
                Response::HTTP_TOO_MANY_REQUESTS,
                [
                    'X-RateLimit-Limit' => $limit->getLimit(),
                    'X-RateLimit-Remaining' => $limit->getRemainingTokens(),
                    'Retry-After' => $limit->getRetryAfter()?->getTimestamp() - time(),
                ],
            ));
        }
    }
}
