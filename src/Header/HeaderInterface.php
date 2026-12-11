<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Header;

interface HeaderInterface
{
    public function __construct(string $content);

    public function valid(): bool;

    public function get(): mixed;
}

// BC layer: the misspelled name is registered as soon as the interface is loaded,
// so "instanceof" checks and type declarations with the old name keep working.
// @todo Remove in the next major version together with HeaderInterace.php
if (!interface_exists(HeaderInterace::class, false)) {
    class_alias(HeaderInterface::class, HeaderInterace::class);
}
