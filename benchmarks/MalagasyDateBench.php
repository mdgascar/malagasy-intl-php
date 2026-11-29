<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Benchmarks;

use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;

final class MalagasyDateBench
{
    private const string SAMPLE_DATE = '2026-11-23';

    public function benchFormatFull(): string
    {
        return MalagasyDate::fromString(self::SAMPLE_DATE)->format(DateStyle::Full);
    }
}
