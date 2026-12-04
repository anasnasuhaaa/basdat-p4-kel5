<?php

declare(strict_types=1);

namespace Farmtech\Core;

use DateTimeImmutable;

final class DateRange
{
    private function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly string $period,
        public readonly bool $invalid,
    ) {
    }

    public static function resolve(
        string $period,
        string $from = '',
        string $to = '',
        int $maximumDays = 90,
        ?string $today = null,
        ?string $latestRecord = null,
    ): self {
        $today ??= date('Y-m-d');
        if ($period === 'recent' && $latestRecord !== null) {
            return new self(self::shift($latestRecord, -6), $latestRecord, 'recent', false);
        }
        if ($period === '7') {
            return new self(self::shift($today, -6), $today, '7', false);
        }
        if ($period === 'custom' && Validator::date($from) && Validator::date($to)
            && $from <= $to && $to <= $today && $from >= self::shift($to, 1 - $maximumDays)) {
            return new self($from, $to, 'custom', false);
        }
        return new self(self::shift($today, -29), $today, '30', $period === 'custom');
    }

    public function parameters(): array
    {
        return ['from' => $this->from, 'to' => $this->to];
    }

    public static function shift(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify(sprintf('%+d days', $days))->format('Y-m-d');
    }
}
