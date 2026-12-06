<?php

namespace Tests\Unit;

use App\Support\Sizes;
use PHPUnit\Framework\TestCase;

class SizesTest extends TestCase
{
    public function test_numeric_sizes_sort_before_letters_and_by_number(): void
    {
        $this->assertSame(
            ['2', '4', '10', '14', 'L', 'S'],
            Sizes::sort(['S', '10', 'L', '2', '14', '4'])
        );
    }

    public function test_letter_sizes_are_not_treated_as_numbers(): void
    {
        $this->assertFalse(Sizes::isNumeric('S'));
        $this->assertFalse(Sizes::isNumeric('XL'));
        $this->assertTrue(Sizes::isNumeric('8'));
    }
}
