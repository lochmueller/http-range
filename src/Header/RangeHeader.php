<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Header;

use Psr\Http\Message\RequestInterface;
use Ramsey\Http\Range\Exception\InvalidRangeSetException;
use Ramsey\Http\Range\Exception\InvalidRangeUnitException;
use Ramsey\Http\Range\Exception\NoRangeException;
use Ramsey\Http\Range\Exception\NotSatisfiableException;
use Ramsey\Http\Range\Exception\ParseException;
use Ramsey\Http\Range\Range;
use Ramsey\Http\Range\Unit\BytesUnit;
use Ramsey\Http\Range\Unit\UnitRangesCollection;

class RangeHeader implements HeaderInterface
{
    public const NAME = 'Range';

    protected RequestInterface $request;

    protected int $totalSize;

    protected bool $parsed = false;

    protected ?UnitRangesCollection $ranges = null;

    protected bool $notSatisfiable = false;

    public function __construct(protected string $content) {}

    public function setRequestAndTotalSize(RequestInterface $request, int $totalSize): void
    {
        $this->request = $request;
        $this->totalSize = $totalSize;
        $this->parsed = false;
    }

    public function valid(): bool
    {
        return null !== $this->getRanges();
    }

    /**
     * True, if the header contains a range set, but none of the ranges can be satisfied
     * for the current representation (RFC 9110, section 15.5.17 - 416 Range Not Satisfiable).
     */
    public function notSatisfiable(): bool
    {
        $this->parse();

        return $this->notSatisfiable;
    }

    public function get(): string
    {
        return $this->content;
    }

    public function getRanges(): ?UnitRangesCollection
    {
        $this->parse();

        return $this->ranges;
    }

    protected function parse(): void
    {
        if ($this->parsed) {
            return;
        }
        $this->parsed = true;
        $this->ranges = null;
        $this->notSatisfiable = false;

        try {
            $unit = (new Range($this->request, $this->totalSize))->getUnit();
        } catch (NoRangeException|InvalidRangeUnitException|InvalidRangeSetException $e) {
            // No (usable) range header: deliver complete file
            return;
        }

        // RFC 9110, section 14.2: An origin server MUST ignore a Range header field that contains a range unit
        // it does not understand. Only "bytes" are supported here, so the complete representation is delivered.
        if (!$unit instanceof BytesUnit) {
            return;
        }

        // RFC 9110, section 14.1.1: A range set is satisfiable, if at least one range is satisfiable.
        // Unsatisfiable ranges are ignored, if other ranges can be delivered.
        $ranges = $unit->newCollection();
        foreach (explode(',', $unit->getRangeSet()) as $range) {
            try {
                $ranges[] = $unit->newRange($range, $this->totalSize);
            } catch (NotSatisfiableException $e) {
                $this->notSatisfiable = true;
            } catch (ParseException $e) {
                // RFC 9110, section 14.2: A server MAY ignore the Range header field.
                // An invalid range set is ignored completely and the complete file is delivered.
                $this->notSatisfiable = false;

                return;
            }
        }

        if ($ranges->count() > 0) {
            $this->ranges = $ranges;
            $this->notSatisfiable = false;
        }
    }
}
