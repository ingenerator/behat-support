<?php

namespace test\Ingenerator\BehatSupport\Extension\ApiEmulatorExtension;

use Closure;
use Error;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorAssertionFailedException;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorCapturedRequest;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorCapturedRequestCollection;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApiEmulatorCapturedRequestCollectionTest extends TestCase
{
    public static function provider_assert_empty(): array
    {
        return [
            'is empty' => [
                new ApiEmulatorCapturedRequestCollection(),
                false,
            ],
            'with request' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'DELETE', uri: 'http://emulator:90/foobar'),
                ),
                <<<TEXT
                Expected no API emulator requests but got:
                 - DELETE http://emulator:90/foobar
                TEXT,
            ],
        ];
    }

    #[DataProvider('provider_assert_empty')]
    public function testItCanAssertThatItIsEmpty(
        ApiEmulatorCapturedRequestCollection $subject,
        false|string $expect_exception,
    ): void {
        $this->testAssertionMethod(fn () => $subject->assertEmpty(), $expect_exception);
    }

    public static function provider_assert_single_request(): iterable
    {
        return [
            'no requests' => [
                new ApiEmulatorCapturedRequestCollection(),
                '/foo/bar',
                'Expected exactly one request to GET /foo/bar but the emulator did not capture any requests.',
            ],
            'request to wrong URL' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/foo/baz'),
                ),
                '/foo/bar',
                <<<TEXT
                Expected exactly one request to GET /foo/bar but got:
                 - POST http://emulator:90/foo/baz
                TEXT,
            ],
            'request with wrong method' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/foo/bar'),
                ),
                '/foo/bar',
                <<<TEXT
                Expected exactly one request to GET /foo/bar but got:
                 - POST http://emulator:90/foo/bar
                TEXT,
            ],
            'multiple requests to expected route' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar'),
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar'),
                ),
                '/foo/bar',
                <<<TEXT
                Expected exactly one request to GET /foo/bar but got:
                 - GET http://emulator:90/foo/bar
                 - GET http://emulator:90/foo/bar
                TEXT,
            ],
            'passes with correct method & URL' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar'),
                ),
                '/foo/bar',
                false,
            ],
            'passes even if there are requests to other URLS' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar'),
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/something-else'),
                ),
                '/foo/bar',
                false,
            ],
            'passes even if there are requests with another method' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar'),
                    ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/foo/bar'),
                ),
                '/foo/bar',
                false,
            ],
            'fails with different querystring' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar?some=value'),
                ),
                '/foo/bar?other=value',
                <<<TEXT
                Expected exactly one request to GET /foo/bar?other=value but got:
                 - GET http://emulator:90/foo/bar?some=value
                TEXT,
            ],
            'passes with correct querystring' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/foo/bar?some=value'),
                ),
                '/foo/bar?some=value',
                false,
            ],
        ];
    }

    #[DataProvider('provider_assert_single_request')]
    public function testItCanAssertItHasASingleRequestToUrl(
        ApiEmulatorCapturedRequestCollection $subject,
        string $search_uri,
        false|string $expect_exception,
    ): void {
        $this->testAssertionMethod(
            fn (): ApiEmulatorCapturedRequest => $subject->assertSingleRequestTo('GET', $search_uri),
            $expect_exception,
        );
    }

    public function testAssertSingleReturnsTheMatchedRequest(): void
    {
        $request = ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/something?here');
        $subject = new ApiEmulatorCapturedRequestCollection(
            ApiEmulatorCapturedRequest::stubWith(uri: 'http://emulator:90/otherstuff'),
            $request,
            ApiEmulatorCapturedRequest::stubWith(uri: 'http://emulator:90/different'),
        );

        $this->assertSame(
            $request,
            $subject->assertSingleRequestTo('POST', '/something?here'),
        );
    }

    /**
     * @return array<string, array{ApiEmulatorCapturedRequestCollection, string, string|null, ApiEmulatorCapturedRequestCollection}
     */
    public static function provider_filter_by_url(): array
    {
        $match_rq_1 = ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/some?url=here');
        $match_rq_2 = ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/some?url=here');
        $match_rq_3 = ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/some?url=here');
        $match_rq_post = ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/some?url=here');

        return [
            'works with empty collection' => [
                new ApiEmulatorCapturedRequestCollection(),
                '/whatever',
                'GET',
                new ApiEmulatorCapturedRequestCollection(),
            ],
            'returns empty with no match on URI' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/anything'),
                ),
                '/whatever',
                'GET',
                new ApiEmulatorCapturedRequestCollection(),
            ],
            'returns empty with no match on URI and method' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/whatever'),
                ),
                '/whatever',
                'GET',
                new ApiEmulatorCapturedRequestCollection(),
            ],
            'returns filtered by URI and method' => [
                new ApiEmulatorCapturedRequestCollection(
                    $match_rq_1,
                    ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/other'),
                    $match_rq_2,
                    $match_rq_post,
                    $match_rq_3,
                ),
                '/some?url=here',
                'GET',
                new ApiEmulatorCapturedRequestCollection($match_rq_1, $match_rq_2, $match_rq_3),
            ],
            'returns filtered by URI with any method' => [
                new ApiEmulatorCapturedRequestCollection(
                    $match_rq_1,
                    ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/other'),
                    $match_rq_2,
                    $match_rq_post,
                    $match_rq_3,
                ),
                '/some?url=here',
                null,
                new ApiEmulatorCapturedRequestCollection($match_rq_1, $match_rq_2, $match_rq_post, $match_rq_3),
            ],
        ];
    }

    #[DataProvider('provider_filter_by_url')]
    public function testCanReturnCollectionFilteredByUrlAndOptionallyMethod(
        ApiEmulatorCapturedRequestCollection $subject,
        string $uri,
        ?string $method,
        ApiEmulatorCapturedRequestCollection $expect,
    ): void {
        $original = clone $subject;
        if ($method === null) {
            $filtered = $subject->filterByUri($uri);
        } else {
            $filtered = $subject->filterByUriAndMethod($uri, $method);
        }

        $this->assertEquals($expect, $filtered, 'Filtered collection matches expectation');
        $this->assertEquals($original, $subject, 'Filtering does not modify source collection');
    }

    /**
     * @return iterable<string, array{callable(ApiEmulatorCapturedRequestCollection):void}>
     */
    public static function provider_invalid_filter(): iterable
    {
        yield 'filterByUri with full URI' => [
            fn (ApiEmulatorCapturedRequestCollection $coll): ApiEmulatorCapturedRequestCollection => $coll->filterByUri('http://api-emulator:9000/some/path?foo=bar'),
        ];

        yield 'filterByUriAndMethod with full URI' => [
            fn (ApiEmulatorCapturedRequestCollection $coll): ApiEmulatorCapturedRequestCollection => $coll->filterByUriAndMethod('http://api-emulator:9000/some/path?foo=bar', 'GET'),
        ];
    }

    /**
     * @param callable(ApiEmulatorCapturedRequestCollection):void $method
     */
    #[DataProvider('provider_invalid_filter')]
    public function testThrowsWithInvalidRequestFilter(callable $method): void
    {
        $subject = new ApiEmulatorCapturedRequestCollection(
            ApiEmulatorCapturedRequest::stubWith(uri: 'http://emulator:9000/not-matching-request')
        );
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('URI must be root-relative');
        $method($subject);
    }

    public function testCanFilterByArbitraryCallback(): void
    {
        $rq1 = ApiEmulatorCapturedRequest::stubWith(headers: ['content-type' => ['application/json']]);
        $rq2 = ApiEmulatorCapturedRequest::stubWith(headers: ['content-type' => ['application/json']]);
        $subject = new ApiEmulatorCapturedRequestCollection(
            $rq1,
            ApiEmulatorCapturedRequest::stubWith(headers: []),
            $rq2,
        );
        $original = clone $subject;

        $filtered = $subject->filter(
            fn (ApiEmulatorCapturedRequest $rq): bool => ['application/json'] === ($rq->headers['content-type'] ?? null),
        );
        $this->assertEquals(
            new ApiEmulatorCapturedRequestCollection($rq1, $rq2),
            $filtered,
            'Filtered collection matches expectation',
        );
        $this->assertEquals($original, $subject, 'Filtering does not modify source collection');
    }

    public static function provider_count(): array
    {
        return [
            'empty' => [
                new ApiEmulatorCapturedRequestCollection(),
                0,
            ],
            'one' => [
                new ApiEmulatorCapturedRequestCollection(ApiEmulatorCapturedRequest::stubWith()),
                1,
            ],
            'more' => [
                new ApiEmulatorCapturedRequestCollection(
                    ApiEmulatorCapturedRequest::stubWith(),
                    ApiEmulatorCapturedRequest::stubWith(),
                    ApiEmulatorCapturedRequest::stubWith(),
                ),
                3,
            ],
        ];
    }

    #[DataProvider('provider_count')]
    public function testItProvidesCountOfRequests(ApiEmulatorCapturedRequestCollection $subject, int $expect): void
    {
        $this->assertSame($expect, count($subject), 'Countable natively');
    }

    public function testItsRequestListCannotBeModified(): void
    {
        $subject = new ApiEmulatorCapturedRequestCollection();
        $this->expectException(Error::class);
        $this->expectExceptionMessage('readonly');
        $subject->requests[] = ApiEmulatorCapturedRequest::stubWith();
    }

    /**
     * @return array<string, array{ApiEmulatorCapturedRequestCollection, int, ApiEmulatorCapturedRequest}>
     */
    public static function provider_nth_request(): array
    {
        $rq1 = ApiEmulatorCapturedRequest::stubWith();
        $rq2 = ApiEmulatorCapturedRequest::stubWith();
        $rq3 = ApiEmulatorCapturedRequest::stubWith();

        return [
            'first' => [
                new ApiEmulatorCapturedRequestCollection($rq1, $rq2, $rq3),
                1,
                $rq1,
            ],
            'third' => [
                new ApiEmulatorCapturedRequestCollection($rq1, $rq2, $rq3),
                3,
                $rq3,
            ],
        ];
    }

    #[DataProvider('provider_nth_request')]
    public function testItCanProvideNthRequest(ApiEmulatorCapturedRequestCollection $subject, int $n, ApiEmulatorCapturedRequest $expect): void
    {
        $this->assertSame($expect, $subject->nthRequest($n));
    }

    public function testItThrowsForNthRequestThatDoesNotExist(): void
    {
        $subject = new ApiEmulatorCapturedRequestCollection(
            ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/a-get'),
            ApiEmulatorCapturedRequest::stubWith(method: 'POST', uri: 'http://emulator:90/b-get'),
            ApiEmulatorCapturedRequest::stubWith(method: 'GET', uri: 'http://emulator:90/c-get'),
        );
        $this->expectException(ApiEmulatorAssertionFailedException::class);
        $this->expectExceptionMessage(
            <<<TEXT
            There was no matching emulator request at position 4 - got:
             - GET http://emulator:90/a-get
             - POST http://emulator:90/b-get
             - GET http://emulator:90/c-get
            TEXT,
        );
        $subject->nthRequest(4);
    }

    private function testAssertionMethod(Closure $callable, bool|string $expect_exception): void
    {
        try {
            $callable();
            $this->assertFalse($expect_exception, 'No exception was thrown');
        } catch (ApiEmulatorAssertionFailedException $e) {
            $this->assertSame($expect_exception, $e->getMessage(), 'Expected exception was thrown');
        }
    }
}
