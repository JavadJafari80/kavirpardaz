<?php

namespace Packages\Education\Tests\Unit;

use Packages\Education\Models\Course;
use Packages\Education\Services\EducationPriceService;
use Tests\TestCase;

class EducationPriceTest extends TestCase
{
    public function test_sale_window_controls_the_charged_amount(): void
    {
        $course = new Course([
            'price' => '100.00',
            'sale_price' => '70.00',
            'sale_starts_at' => now()->subDay(),
            'sale_ends_at' => now()->addDay(),
            'is_free' => false,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $prices = new EducationPriceService();
        $this->assertSame('70.00', $prices->current($course));

        $course->sale_ends_at = now()->subMinute();
        $this->assertSame('100.00', $prices->current($course));

        $course->is_free = true;
        $this->assertSame('0.00', $prices->current($course));
    }
}
