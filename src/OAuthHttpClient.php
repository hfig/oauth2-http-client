<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient;

use Hfig\OAuthHttpClient\GrantType\GrantTypeInterface;
use Hfig\OAuthHttpClient\GrantType\RefreshableGrantTypeInterface;
use Hfig\OAuthHttpClient\RequestSigner\BearerHeaderRequestSigner;
use Hfig\OAuthHttpClient\RequestSigner\RequestSignerInterface;
use Hfig\OAuthHttpClient\ResponseChecker\ResponseCheckerInterface;
use Hfig\OAuthHttpClient\ResponseChecker\StatusCode401ResponseChecker;
use Hfig\OAuthHttpClient\TokensCache\MemoryTokensCache;
use Hfig\OAuthHttpClient\TokensCache\TokensCacheInterface;
use Symfony\Component\HttpClient\AsyncDecoratorTrait;
use Symfony\Component\HttpClient\Response\AsyncContext;
use Symfony\Component\HttpClient\Response\AsyncResponse;
use Symfony\Contracts\HttpClient\ChunkInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class OAuthHttpClient implements HttpClientInterface
{
    use AsyncDecoratorTrait;

    private HttpClientInterface $client;

    private GrantTypeInterface $grant;

    private RequestSignerInterface $signer;

    private ResponseCheckerInterface $checker;

    private TokensCacheInterface $cache;

    public function __construct(
        HttpClientInterface $client,
        GrantTypeInterface $grant,
    ) {
        $this->client = $client;
        $this->grant = $grant;
        $this->signer = new BearerHeaderRequestSigner();
        $this->checker = new StatusCode401ResponseChecker();
        $this->cache = new MemoryTokensCache();
    }

    /**
     * @psalm-api
     */
    public function setSigner(RequestSignerInterface $signer): self
    {
        $this->signer = $signer;

        return $this;
    }

    /**
     * @psalm-api
     */
    public function setChecker(ResponseCheckerInterface $checker): self
    {
        $this->checker = $checker;

        return $this;
    }

    /**
     * @psalm-api
     */
    public function setCache(TokensCacheInterface $cache): self
    {
        $this->cache = $cache;

        return $this;
    }

    #[\Override]
    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        // Note: this uses Symfony cache semantics: the cache will be populated
        // (by invoking the Grant's related HTTP request) upon calling get()
        $tokens = $this->cache->get($this->grant);
        $this->signer->modify($options, $tokens->getAccessToken());

        // check for 401 failure asynchronously
        $depth = 0;
        $passthru = function (ChunkInterface $chunk, AsyncContext $context) use ($method, $url, $options, &$tokens, &$depth): \Generator {
            if ($chunk->isFirst()) {
                
                if ($this->checker->hasAuthenticationFailed($chunk, $context)) {

                    // only try once to get a new token
                    if ($depth === 0) {
                        $depth = 1;
                        $this->cache->clear();

                        if ($this->grant instanceof RefreshableGrantTypeInterface && ($refreshToken = $tokens->getRefreshToken()) !== null) {
                            $this->grant = $this->grant->getRefreshTokenGrant($refreshToken);
                        }

                        // retry
                        $tokens = $this->cache->get($this->grant);
                        $this->signer->modify($options, $tokens->getAccessToken());

                        // this is adapted from RetryableHttpClient
                        $context->getResponse()->cancel();
                        $context->replaceRequest($method, $url, $options);

                        // TBD - if we need to passthru() on this context
                        //$context->passthru();

                        // nothing to yield
                        return;
                    }
                }
            }

            yield $chunk;
        };

        return new AsyncResponse($this->client, $method, $url, $options, $passthru);
    }
}
