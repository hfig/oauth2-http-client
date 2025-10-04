<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\TokensCache;

use Hfig\OAuthHttpClient\Exception\OAuthException;
use Hfig\OAuthHttpClient\GrantType\GrantTypeInterface;
use Hfig\OAuthHttpClient\GrantType\Tokens;

interface TokensCacheInterface
{
    /**
     * @throws OAuthException
     */
    public function get(GrantTypeInterface $grant): Tokens;

    public function clear(): void;
}
