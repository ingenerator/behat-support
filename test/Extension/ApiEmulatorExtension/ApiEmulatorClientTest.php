<?php

namespace test\Ingenerator\BehatSupport\Extension\ApiEmulatorExtension;

use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorCapturedRequest;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorCapturedRequestCollection;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorClient;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;

use function get_defined_vars;

class ApiEmulatorClientTest extends TestCase
{
    private string $base_url = 'http://my-emulator:8000';

    private HttpClientInterface $http_client;

    public function testItIsInitialisable(): void
    {
        $this->assertInstanceOf(ApiEmulatorClient::class, $this->newSubject());
    }

    public function testItCanDeleteState(): void
    {
        $this->http_client = new SpyingMockHttpClient(new MockResponse('State purged', ['http_code' => 204]));
        $this->newSubject()->deleteState();
        $this->http_client->assertExactlyOneRequest(
            'DELETE',
            'http://my-emulator:8000/_emulator-meta/global-state',
            [],
        );
    }

    #[TestWith([404, 'HTTP 404'])]
    #[TestWith([202, 'HTTP 202'])]
    public function testDeleteStateThrowsOnUnexpectedResponse($http_code, $expect_msg): void
    {
        $this->http_client = new MockHttpClient(new MockResponse('Hmmm', ['http_code' => $http_code]));
        $subject = $this->newSubject();
        $this->expectException(ApiEmulatorException::class);
        $this->expectExceptionMessage($expect_msg);
        $subject->deleteState();
    }

    public static function provider_ensure_healthy(): array
    {
        return [
            'ok, 200' => [
                new MockResponse('OK', ['http_code' => 200]),
                false,
            ],
            'running with problems, 404' => [
                new MockResponse('OK', ['http_code' => 404]),
                'Emulator request failed: got HTTP 404 from GET http://my-emulator:8000/_emulator-meta/health (expected 200)',
            ],
            'unknown network etc' => [
                new TransportException('No route to host'),
                'Emulator request failed: [TransportException] No route to host',
            ],
        ];
    }

    #[DataProvider('provider_ensure_healthy')]
    public function testItCanEnsureHealthy(MockResponse|TransportException $response, bool|string $expect_thrown): void
    {
        $this->http_client = new SpyingMockHttpClient(
            fn (): MockResponse => $response instanceof Throwable ? throw $response : $response
        );

        $subject = $this->newSubject();

        try {
            $subject->ensureHealthy();
            $this->assertFalse($expect_thrown, 'Scenario did not throw an exception');
        } catch (ApiEmulatorException $e) {
            $this->assertSame($expect_thrown, $e->getMessage(), 'Expected exception to match');
        }

        $this->http_client->assertExactlyOneRequest(
            'GET',
            'http://my-emulator:8000/_emulator-meta/health',
            [],
        );
    }

    public static function provider_list_requests(): array
    {
        return [
            'no requests' => [
                '[]',
                new ApiEmulatorCapturedRequestCollection(),
            ],
            'one request' => [
                <<<JSON
                [
                  {
                    "id": "2023-08-24-09-01-21-658835", 
                    "handler_pattern": "/^ping-200/", 
                    "uri": "http://api-emulator-http:9000/ping-200?some=thing", 
                    "method": "DELETE", 
                    "headers": {"Content-Type": ["application/json"]}, 
                    "parsed_body": {"success": true}
                  }
                ]
                JSON,
                new ApiEmulatorCapturedRequestCollection(
                    new ApiEmulatorCapturedRequest(
                        id: '2023-08-24-09-01-21-658835',
                        handler_pattern: '/^ping-200/',
                        method: 'DELETE',
                        uri: 'http://api-emulator-http:9000/ping-200?some=thing',
                        headers: ['Content-Type' => ['application/json']],
                        parsed_body: ['success' => true]
                    ),
                ),
            ],
            'two requests' => [
                <<<JSON
                [
                  {
                    "id": "2023-08-24-09-01-21-658835", 
                    "handler_pattern": "**none**", 
                    "uri": "http://api-emulator-http:9000/foo/bar", 
                    "method": "POST", 
                    "headers": {"Content-Type": ["application/json"]}, 
                    "parsed_body": []
                  },
                  {
                    "id": "2023-08-24-09-01-22-658835", 
                    "handler_pattern": "**none**", 
                    "uri": "http://api-emulator-http:9000/p/k", 
                    "method": "GET", 
                    "headers": {"Content-Type": ["text/html"]}, 
                    "parsed_body": []
                  }    
                ]
                JSON,
                new ApiEmulatorCapturedRequestCollection(
                    new ApiEmulatorCapturedRequest(
                        id: '2023-08-24-09-01-21-658835',
                        handler_pattern: '**none**',
                        method: 'POST',
                        uri: 'http://api-emulator-http:9000/foo/bar',
                        headers: ['Content-Type' => ['application/json']],
                        parsed_body: []
                    ),
                    new ApiEmulatorCapturedRequest(
                        id: '2023-08-24-09-01-22-658835',
                        handler_pattern: '**none**',
                        method: 'GET',
                        uri: 'http://api-emulator-http:9000/p/k',
                        headers: ['Content-Type' => ['text/html']],
                        parsed_body: []
                    ),
                ),
            ],
        ];
    }

    #[DataProvider('provider_list_requests')]
    public function testItCanFetchListOfAllRequests(
        string $response_body,
        ApiEmulatorCapturedRequestCollection $expect,
    ): void {
        $this->http_client = new SpyingMockHttpClient(new MockResponse($response_body, ['http_code' => 200]));
        $requests = $this->newSubject()->listRequests();
        $this->http_client->assertExactlyOneRequest(
            'GET',
            'http://my-emulator:8000/_emulator-meta/requests',
            [],
        );
        $this->assertEquals($expect, $requests);
    }

    #[TestWith(['any/old/path'])]
    #[TestWith(['/any/old/path'])]
    public function testItCanPopulateHandlerDataRepository($path): void
    {
        $this->http_client = new SpyingMockHttpClient(new MockResponse('Stored handler data', ['http_code' => 200]));
        $this->newSubject()->populateRepository($path, ['some' => ['json' => true]]);

        $this->http_client->assertExactlyOneRequest(
            'POST',
            'http://my-emulator:8000/_emulator-meta/handler-data/any/old/path',
            [
                'json' => ['some' => ['json' => true]],
            ]
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->http_client = new MockHttpClient();
    }

    private function newSubject(): ApiEmulatorClient
    {
        return new ApiEmulatorClient(
            $this->http_client,
            $this->base_url
        );
    }
}

class SpyingMockHttpClient extends MockHttpClient
{
    /**
     * @var list<array{method: string, url: string, options: array<string, mixed>}>
     */
    public array $requests = [];

    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        $this->requests[] = get_defined_vars();

        return parent::request($method, $url, $options);
    }

    public function assertExactlyOneRequest(string $method, string $url, array $options): void
    {
        Assert::assertSame([get_defined_vars()], $this->requests);
    }
}
