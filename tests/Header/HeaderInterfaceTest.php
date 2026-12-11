<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Tests\Header;

use Lochmueller\HttpRange\Header\ETagHeader;
use Lochmueller\HttpRange\Header\HeaderInterace;
use Lochmueller\HttpRange\Header\HeaderInterface;
use Lochmueller\HttpRange\Tests\AbstractUnitTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

class HeaderInterfaceTest extends AbstractUnitTest
{
    public function testHeaderImplementsInterface(): void
    {
        self::assertInstanceOf(HeaderInterface::class, new ETagHeader('"abc"'));
    }

    #[IgnoreDeprecations]
    public function testDeprecatedMisspelledInterfaceIsAliasOfHeaderInterface(): void
    {
        self::assertTrue(interface_exists(HeaderInterace::class));
        self::assertInstanceOf(HeaderInterace::class, new ETagHeader('"abc"'));
        self::assertSame(HeaderInterface::class, (new \ReflectionClass(HeaderInterace::class))->getName());
    }
}
