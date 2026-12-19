<?php

namespace Extension\ApiEmulatorExtension;

use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorCapturedRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApiEmulatorRequestTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function provideMatchesRootRelativeUri(): iterable
    {
        yield 'path matches' => [
            'https://api-emulator:9000/path/to/thing.html',
            '/path/to/thing.html',
            true,
        ];

        yield 'path does not match' => [
            'https://api-emulator:9000/path/to/thing.html',
            '/path/to/other.html',
            false,
        ];

        yield 'query matches' => [
            'https://api-emulator:9000/path/to/thing.html?foo=bar',
            '/path/to/thing.html?foo=bar',
            true,
        ];

        yield 'query does not match' => [
            'https://api-emulator:9000/path/to/thing.html?foo=bar',
            '/path/to/thing.html?foo=baz',
            false,
        ];

        yield 'query is not present on actual uri' => [
            'https://api-emulator:9000/path/to/thing.html',
            '/path/to/thing.html?foo=bar',
            false,
        ];

        yield 'query is not present on test uri' => [
            'https://api-emulator:9000/path/to/thing.html?foo=bar',
            '/path/to/thing.html',
            false,
        ];

        yield 'both queries are absent' => [
            'https://api-emulator:9000/path/to/thing.html',
            '/path/to/thing.html',
            true,
        ];

        yield 'empty query differs from absent query' => [
            'https://api-emulator:9000/path/to/thing.html?',
            '/path/to/thing.html',
            false,
        ];

        yield 'query order is significant' => [
            'https://api-emulator:9000/path/to/thing.html?first=1&second=2',
            '/path/to/thing.html?second=2&first=1',
            false,
        ];

        yield 'query encoding is significant' => [
            'https://api-emulator:9000/path/to/thing.html?value=a%20b',
            '/path/to/thing.html?value=a+b',
            false,
        ];

        yield 'missing actual path is root' => [
            'https://api-emulator:9000',
            '/',
            true,
        ];

        yield 'missing actual path with query matches root query' => [
            'https://api-emulator:9000?foo=bar',
            '/?foo=bar',
            true,
        ];

        yield 'missing actual path with query does not match root query' => [
            'https://api-emulator:9000?foo=bar',
            '/?foo=baz',
            false,
        ];
    }

    #[DataProvider('provideMatchesRootRelativeUri')]
    public function testMatchesRootRelativeUri(string $requestUri, string $test, bool $expected): void
    {
        $rq = ApiEmulatorCapturedRequest::stubWith(uri: $requestUri);
        $this->assertSame($expected, $rq->matchesRootRelativeUri($test));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideNonRootRelativeUris(): iterable
    {
        yield 'empty uri' => [''];
        yield 'relative uri' => ['path/to/thing.html'];
        yield 'absolute uri' => ['https://api-emulator/path/to/thing.html'];
        yield 'network-path reference' => ['//api-emulator/path/to/thing.html'];
    }

    #[DataProvider('provideNonRootRelativeUris')]
    public function testMatchesRootRelativeUriThrowsForNonRootRelativeUri(string $uri): void
    {
        $rq = ApiEmulatorCapturedRequest::stubWith();
        $this->expectException(InvalidArgumentException::class);

        $rq->matchesRootRelativeUri($uri);
    }

    public function testMatchesRootRelativeUriThrowsWhenCapturedUriCannotBeParsed(): void
    {
        $rq = ApiEmulatorCapturedRequest::stubWith(uri: 'https://api-emulator:bad/path');
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Could not parse captured URI');

        $rq->matchesRootRelativeUri('/path');
    }
}
