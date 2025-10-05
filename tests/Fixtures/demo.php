<?php

use Hfig\OAuthHttpClient\GrantType\ClientCredentialsGrantType;
use Hfig\OAuthHttpClient\OAuthHttpClient;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Test\TestHttpServer;

require __DIR__.'/../../vendor/autoload.php';

TestHttpServer::start(8057, __DIR__.'/web');
try {

    $baseClient = HttpClient::create();

    $testCase = 'demo';
    $grant = new ClientCredentialsGrantType(
        $baseClient,
        'http://localhost:8057/token?token_id='.$testCase,
        'null',
        'null'
    );

    $httpClient = new OAuthHttpClient(
        $baseClient,
        $grant
    );

    $options = [];
    $response1 = $httpClient->request('GET', 'http://localhost:8057/api?i=1', $options + ['user_data' => '1']);
    $response2 = $httpClient->request('GET', 'http://localhost:8057/api?i=2', $options + ['user_data' => '2']);

    foreach ($httpClient->stream([$response2, $response1]) as $response => $chunk) {
        if ($chunk->isLast()) {
            echo 'Content: ' .$response->getContent()."\n";
        }
    }

}
finally {
    TestHttpServer::stop();
}
