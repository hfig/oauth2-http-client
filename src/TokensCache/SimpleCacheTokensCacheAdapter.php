<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\TokensCache;

use Hfig\OAuthHttpClient\GrantType\GrantTypeInterface;
use Hfig\OAuthHttpClient\GrantType\Tokens;
use RuntimeException;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * @psalm-api
 */
class SymfonyTokensCacheAdapter implements TokensCacheInterface
{
    private CacheInterface $cache;

    private string $cacheKey;

    public function __construct(CacheInterface $cache, string $cacheKey)
    {
        $this->cache = $cache;
        $this->cacheKey = $cacheKey;
    }

    #[\Override]
    public function get(GrantTypeInterface $grant): Tokens
    {
        $tokens = $this->cache->get($this->cacheKey, function () use ($grant) {
            return $grant->getTokens();
        });

        if (!$tokens instanceof Tokens) {
            throw new RuntimeException();
        }

        return $tokens;
    }

    #[\Override]
    public function clear(): void
    {
        $this->cache->delete($this->cacheKey);
    }
}
