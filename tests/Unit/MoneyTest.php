<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_item_total_rounds_half_up(): void
    {
        $this->assertSame('150.00', Money::itemTotal('1.5', '100'));
        $this->assertSame('3.32', Money::itemTotal('0.33', '10.05'));   // 3.3165
        $this->assertSame('0.01', Money::itemTotal('0.01', '0.50'));    // 0.005 -> 0.01
        $this->assertSame('0.00', Money::itemTotal('0.01', '0.49'));    // 0.0049 -> 0.00
    }

    public function test_sum_equals_sum_of_rounded_items(): void
    {
        $this->assertSame('153.32', Money::sum(['150.00', '3.32']));
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::toCents('-1');
    }
}
