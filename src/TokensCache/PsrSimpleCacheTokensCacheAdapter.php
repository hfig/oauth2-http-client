<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\TokensCache;

use Hfig\OAuthHttpClient\GrantType\GrantTypeInterface;
use Hfig\OAuthHttpClient\GrantType\Tokens;
use Psr\SimpleCache\CacheInterface;

/**
 * @psalm-api
 */
class SimpleCacheTokensCacheAdapter implements TokensCacheInterface
{
    public function __construct(
        private CacheInterface $cache,
        private string $cacheKey,
        private int|\DateInterval|null $ttl = null,
    ) {
        $this->cache = $cache;
        $this->cacheKey = $cacheKey;
    }

    #[\Override]
    public function get(GrantTypeInterface $grant): Tokens
    {
        if (($token = $this->cache->get($this->cacheKey, null)) !== null) {
            if ($token instanceof Tokens) {
                return $token;
            }
        }

        $token = $grant->getTokens();
        $this->cache->set($this->cacheKey, $token, $this->ttl);

        return $token;
    }

    #[\Override]
    public function clear(): void
    {
        $this->cache->delete($this->cacheKey);
    }
}
