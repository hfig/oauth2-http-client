<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\ResponseChecker;

use Symfony\Component\HttpClient\Response\AsyncContext;
use Symfony\Contracts\HttpClient\ChunkInterface;

/**
 * @psalm-api
 */
class StatusCode401ResponseChecker implements ResponseCheckerInterface
{
    #[\Override]
    public function hasAuthenticationFailed(ChunkInterface $chunk, AsyncContext $context): bool
    {
        return $context->getStatusCode() === 401;
    }
}
