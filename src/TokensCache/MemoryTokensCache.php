<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\TokensCache;

use Hfig\OAuthHttpClient\GrantType\GrantTypeInterface;
use Hfig\OAuthHttpClient\GrantType\Tokens;

/**
 * @psalm-api
 */
class MemoryTokensCache implements TokensCacheInterface
{
    private ?Tokens $tokens = null;

    #[\Override]
    public function get(GrantTypeInterface $grant): Tokens
    {
        if ($this->tokens === null) {
            $this->tokens = $grant->getTokens();
        }

        return $this->tokens;
    }

    #[\Override]
    public function clear(): void
    {
        $this->tokens = null;
    }
}
