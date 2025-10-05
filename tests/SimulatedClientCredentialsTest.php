<?php

declare(strict_types=1);

namespace Hfig\OAuthHttpClient;

use Hfig\OAuthHttpClient\GrantType\ClientCredentialsGrantType;
use Hfig\OAuthHttpClient\TokensCache\MemoryTokensCache;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\CurlHttpClient;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\NativeHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpClient\Tests\AsyncDecoratorTraitTest;
use Symfony\Contracts\HttpClient\Test\HttpClientTestCase;
use Symfony\Contracts\HttpClient\Test\TestHttpServer;


class SimulatedClientCredentialsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        putenv('PHP_CLI_SERVER_WORKERS=16');
        TestHttpServer::start(8057, __DIR__.'/Fixtures/web');
    }


    public static function tearDownAfterClass(): void
    {
        TestHttpServer::stop();
    }


    protected function getHttpClient(string $testCase): OAuthHttpClient
    {
        //$baseClient = new NativeHttpClient();
        //$baseClient = new CurlHttpClient();
        $baseClient = HttpClient::create();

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

        return $httpClient;
    }

    #[Test]
    public function it_operates_async(): void
    {

        $httpClient = $this->getHttpClient(__FUNCTION__);
        $options = [];

        $cache = new MemoryTokensCache;
        $httpClient->setCache($cache);

        $response1 = $httpClient->request('GET', 'http://localhost:8057/api?i=1', $options + ['user_data' => '1']);
        $response2 = $httpClient->request('GET', 'http://localhost:8057/api?i=2', $options + ['user_data' => '2']);

        $c2 = $response2->toArray();
        $i2 = $response2->getInfo('user_data');

        $c1 = $response1->toArray();
        $i1 = $response1->getInfo('user_data');

        self::assertEquals($i2, '2', sprintf('user_data for item 2 be 2, got %s', $i2));
        self::assertEquals($c2['url'], '/api?i=2', sprintf('req2 url was %s', $c2['url']));
        self::assertStringStartsWith('token_'.__FUNCTION__, $c2['token'], sprintf('req2 token was %s', $c2['token']));
        self::assertEquals($c2['i'], '2', sprintf('req2 i was %s', $c2['i']));

        self::assertEquals($i1, '1', sprintf('user_data for item 1 be 1, got %s', $i1));
        self::assertEquals($c1['url'], '/api?i=1', sprintf('req1 url was %s', $c1['url']));
        self::assertStringStartsWith('token_'.__FUNCTION__, $c1['token'], sprintf('req1 token was %s', $c1['token']));
        self::assertEquals($c2['i'], '2', sprintf('req1 i was %s', $c1['i']));

        // Simulated server is single threaded
        //self::assertNotEquals($c1['token'], $c2['token'], sprintf('Tokens reused in asynchronous mode'));
    }

    #[Test]
    public function it_operates_sync(): void
    {

        $httpClient = $this->getHttpClient(__FUNCTION__);
        $options = [];

        $cache = new MemoryTokensCache;
        $httpClient->setCache($cache);

        $response1 = $httpClient->request('GET', 'http://localhost:8057/api?i=1', $options + ['user_data' => '1']);
        $c1 = $response1->toArray();
        $i1 = $response1->getInfo('user_data');

        $response2 = $httpClient->request('GET', 'http://localhost:8057/api?i=2', $options + ['user_data' => '2']);
        $c2 = $response2->toArray();
        $i2 = $response2->getInfo('user_data');

        self::assertEquals($i1, '1', sprintf('user_data for item 1 be 1, got %s', $i1));
        self::assertEquals($c1['url'], '/api?i=1', sprintf('req1 url was %s', $c1['url']));
        self::assertStringStartsWith('token_'.__FUNCTION__, $c1['token'], sprintf('req1 token was %s', $c1['token']));
        self::assertEquals($c2['i'], '2', sprintf('req1 i was %s', $c1['i']));

        self::assertEquals($i2, '2', sprintf('user_data for item 2 be 2, got %s', $i2));
        self::assertEquals($c2['url'], '/api?i=2', sprintf('req2 url was %s', $c2['url']));
        self::assertStringStartsWith('token_'.__FUNCTION__, $c2['token'], sprintf('req2 token was %s', $c2['token']));
        self::assertEquals($c2['i'], '2', sprintf('req2 i was %s', $c2['i']));

        self::assertEquals($c1['token'], $c2['token'], sprintf('Token NOT reused in synchronous mode'));
    }

    #[Test]
    public function it_operates_streamed(): void
    {

        $httpClient = $this->getHttpClient(__FUNCTION__);
        $options = [];

        $cache = new MemoryTokensCache;
        $httpClient->setCache($cache);

        $response1 = $httpClient->request('GET', 'http://localhost:8057/api?i=1', $options + ['user_data' => '1']);
        $response2 = $httpClient->request('GET', 'http://localhost:8057/api?i=2', $options + ['user_data' => '2']);

        foreach ($httpClient->stream([$response2, $response1]) as $response => $chunk) {
            if ($chunk->isLast()) {
                //echo 'Content: ' .$chunk->getContent()."\n";
                $content = $response->toArray();
                $id = $response->getInfo('user_data');

                self::assertEquals($id, $content['i'], sprintf('echoed id for request %s should matech, got %s', $id, $content['i']));
                self::assertEquals($content['url'], '/api?i='.$id, sprintf('echoed url for request %s was %s', $id, $content['url']));
            }
        }

        // Simulated server is single threaded
        //self::assertNotEquals($response1->toArray()['token'], $response2->toArray()['token'], sprintf('Tokens reused in streamed mode'));

    }

}
