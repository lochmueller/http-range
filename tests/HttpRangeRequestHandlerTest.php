<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Tests;

use Lochmueller\HttpRange\HttpRangeRequestHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;

class HttpRangeRequestHandlerTest extends AbstractUnitTest
{
    public function testHeadRequestWithValidRange(): void
    {
        $request = new ServerRequest('HEAD', '/');

        $handler = new HttpRangeRequestHandler($this->getFixtureImage(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertTrue($response->hasHeader('Content-Length'));
        static::assertTrue($response->hasHeader('Accept-Ranges'));
    }

    public function testGetRequestWithoutRangeInformation(): void
    {
        $request = new ServerRequest('GET', '/');

        $handler = new HttpRangeRequestHandler($this->getFixtureImage(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(200, $response->getStatusCode());
        static::assertTrue($response->hasHeader('Accept-Ranges'));
    }

    public function testGetRequestWithRangeInformation(): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => 'bytes=0-199',
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureImage(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(206, $response->getStatusCode());
        static::assertTrue($response->hasHeader('Accept-Ranges'));
        static::assertTrue($response->hasHeader('Content-Length'));
        static::assertEquals(200, $response->getHeaderLine('Content-Length'));
    }

    public function testGetRequestWithMultiRangeInformation(): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => 'bytes=0-9,15-19',
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureText(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(206, $response->getStatusCode());
        static::assertTrue($response->hasHeader('Accept-Ranges'));
        static::assertTrue($response->hasHeader('Content-Length'));
        static::assertEquals(109, $response->getHeaderLine('Content-Length'));
    }

    public function testGetRequestWithNotSatisfiableRange(): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => 'bytes=500-600',
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureText(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(416, $response->getStatusCode());
        static::assertEquals('bytes */109', $response->getHeaderLine('Content-Range'));
        static::assertEquals('0', $response->getHeaderLine('Content-Length'));
        static::assertEquals('', (string) $response->getBody());
    }

    public function testGetRequestWithRangeStartingAtSize(): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => 'bytes=109-',
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureText(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(416, $response->getStatusCode());
        static::assertEquals('bytes */109', $response->getHeaderLine('Content-Range'));
    }

    public function testGetRequestWithPartlySatisfiableMultiRange(): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => 'bytes=500-600,0-9',
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureText(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(206, $response->getStatusCode());
        static::assertEquals('bytes 0-9/109', $response->getHeaderLine('Content-Range'));
        static::assertEquals('10', $response->getHeaderLine('Content-Length'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidRangeHeaderProvider(): iterable
    {
        yield 'no number' => ['bytes=abc'];
        yield 'end before start' => ['bytes=5-2'];
        yield 'one invalid range in set' => ['bytes=0-9,abc'];
        yield 'empty range in set' => ['bytes=0-9,,15-19'];
        yield 'only dash' => ['bytes=-'];
        yield 'missing range set' => ['bytes='];
        yield 'missing unit' => ['=0-9'];
        yield 'unknown unit' => ['items=0-1'];
        yield 'no unit separator' => ['0-9'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidRangeHeaderProvider')]
    public function testGetRequestWithInvalidRangeHeaderDeliversCompleteFile(string $rangeHeader): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => $rangeHeader,
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureText(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(200, $response->getStatusCode());
        static::assertFalse($response->hasHeader('Content-Range'));
        static::assertEquals('109', $response->getHeaderLine('Content-Length'));
        static::assertEquals(109, \strlen((string) $response->getBody()));
    }

    public function testGetRequestWithSingleRangeStartInformation(): void
    {
        $request = new ServerRequest('GET', '/', [
            'Range' => 'bytes=2000-',
        ]);

        $handler = new HttpRangeRequestHandler($this->getFixtureImage(), new Psr17Factory());

        $response = $handler->handle($request);

        static::assertEquals(206, $response->getStatusCode());
        static::assertTrue($response->hasHeader('Accept-Ranges'));
        static::assertTrue($response->hasHeader('Content-Length'));
        static::assertEquals(9092, $response->getHeaderLine('Content-Length'));
    }
}
