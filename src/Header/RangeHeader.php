<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Header;

use Psr\Http\Message\RequestInterface;
use Ramsey\Http\Range\Exception\NoRangeException;
use Ramsey\Http\Range\Exception\NotSatisfiableException;
use Ramsey\Http\Range\Range;
use Ramsey\Http\Range\Unit\AbstractUnit;
use Ramsey\Http\Range\Unit\UnitRangesCollection;

class RangeHeader implements HeaderInterace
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
        } catch (NoRangeException $e) {
            // No range deliver complete file
            return;
        }

        if (!$unit instanceof AbstractUnit) {
            try {
                $ranges = $unit->getRanges();
                $this->ranges = $ranges->count() > 0 ? $ranges : null;
            } catch (NotSatisfiableException $e) {
                $this->notSatisfiable = true;
            }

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
            }
        }

        if ($ranges->count() > 0) {
            $this->ranges = $ranges;
            $this->notSatisfiable = false;
        }
    }
}
