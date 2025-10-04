<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient\GrantType;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Implementation of the OAuth client credentials grant type.
 *
 * @psalm-api
 */
class ClientCredentialsGrantType implements GrantTypeInterface
{
    use TokensExtractor;

    /**
     * @param HttpClientInterface $client A HTTP client to be used to communicate with the OAuth server.
     * @param string $tokenUrl The full URL of the token endpoint of the OAuth server.
     * @param string $clientId The OAuth client ID.
     * @param string $clientSecret The OAuth client secret.
     * @param string $scope The OAuth scope for the access request.
     */
    public function __construct(
        private HttpClientInterface $client,
        private string $tokenUrl,
        private string $clientId,
        private string $clientSecret,
        private string $scope = '',
    ) {
  
    }

    /**
     * @inheritDoc
     *
     * @throws TransportExceptionInterface
     */
    #[\Override]
    public function getTokens(): Tokens
    {
        $body = [
            'grant_type' => 'client_credentials'
        ];

        if ($this->scope !== '') {
            $body['scope'] = $this->scope;
        }

        $response = $this->client->request('POST', $this->tokenUrl, [
            'headers' => ['Authorization' => sprintf('Basic %s', base64_encode("{$this->clientId}:{$this->clientSecret}"))],
            'body' => http_build_query($body),
        ]);

        return $this->extractTokens($response);
    }
}
