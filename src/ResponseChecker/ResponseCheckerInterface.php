<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\ResponseChecker;

use Symfony\Component\HttpClient\Response\AsyncContext;
use Symfony\Contracts\HttpClient\ChunkInterface;

interface ResponseCheckerInterface
{
    public function hasAuthenticationFailed(ChunkInterface $chunk, AsyncContext $context): bool;
}
