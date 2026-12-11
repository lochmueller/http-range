<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Header;

class LastModifiedHeader implements HeaderInterface
{
    public const NAME = 'Last-Modified';

    public function __construct(protected string $content) {}

    public function valid(): bool
    {
        return $this->get() instanceof \DateTime;
    }

    public function get(): ?\DateTime
    {
        $dateTime = \DateTime::createFromFormat(\DateTimeInterface::RFC2822, $this->content);

        return false === $dateTime ? null : $dateTime;
    }
}
