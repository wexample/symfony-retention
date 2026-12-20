<?php

declare(strict_types=1);

namespace Wexample\SymfonyRetention\Tests\Unit;

use DateInterval;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyRetention\Helper\RetentionHelper;

class RetentionHelperTest extends TestCase
{
    public function testARetentionIsWrittenAsADurationOrForever(): void
    {
        $this->assertNull(RetentionHelper::parse('forever'));
        $this->assertSame(30, RetentionHelper::parse('P30D')->d);
        $this->assertSame(13, RetentionHelper::parse('P13M')->m);
    }

    public function testARetentionReadsInWords(): void
    {
        $this->assertSame('forever', RetentionHelper::describe(null));
        $this->assertSame('30 days', RetentionHelper::describe(new DateInterval('P30D')));
        $this->assertSame('1 day', RetentionHelper::describe(new DateInterval('P1D')));
        $this->assertSame('1 year 1 month', RetentionHelper::describe(new DateInterval('P1Y1M')));
        $this->assertSame('15 minutes', RetentionHelper::describe(new DateInterval('PT15M')));
    }
}
