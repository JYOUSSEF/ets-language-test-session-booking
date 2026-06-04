<?php

namespace App\Security;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

/**
 * Applies rate limiting to the /api/auth/login endpoint.
 * Blocks the request before Symfony's security firewall runs.
 */
class LoginRateLimiter implements EventSubscriberInterface
{
    public function __construct(private RateLimiterFactory $loginAttemptLimiter) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 20]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ($request->getPathInfo() !== '/api/auth/login'
            || !$event->isMainRequest()
        ) {
            return;
        }

        $limiter = $this->loginAttemptLimiter->create($request->getClientIp());
        $limit   = $limiter->consume(1);

        if (!$limit->isAccepted()) {
            $retryAfter = $limit->getRetryAfter()->getTimestamp() - time();
            $event->setResponse(new JsonResponse(
                [
                    'error' => sprintf(
                        'Trop de tentatives de connexion. ' .
                        'Réessayez dans %d secondes.',
                        $retryAfter
                    ),
                ],
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => $retryAfter]
            ));
        }
    }
}
