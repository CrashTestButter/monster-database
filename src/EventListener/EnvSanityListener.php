<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Fails fast in prod if APP_SECRET is the placeholder shipped in .env.dist.
 * Prevents a careless `cp .env.dist .env` from silently running with a
 * predictable secret in production.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 200)]
final class EnvSanityListener
{
    private const DEFAULT_SECRET = 'change-me-to-a-random-string';

    public function __construct(
        #[Autowire('%kernel.environment%')] private readonly string $environment,
        #[Autowire('%env(APP_SECRET)%')] private readonly string $appSecret,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if ($this->environment !== 'prod') {
            return;
        }

        if ($this->appSecret === '' || $this->appSecret === self::DEFAULT_SECRET) {
            throw new \RuntimeException(
                'APP_SECRET is not set or uses the default placeholder value. '
                . 'Generate a secure secret: php -r "echo bin2hex(random_bytes(32));" '
                . 'and set it in your production .env.'
            );
        }
    }
}
