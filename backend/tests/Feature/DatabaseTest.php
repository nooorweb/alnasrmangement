<?php
namespace Tests\Feature;
use App\Models\Course;
use App\Models\HostelSetting;
use App\Services\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;
    public function test_seeds_match_published_prices_without_inventing_unknowns(): void
    {
        $this->seed();
        $this->seed();
        $this->assertSame(10, Course::count());
        $ielts = Course::where('slug', 'ielts-preparation')->firstOrFail();
        $this->assertSame('25000.00', $ielts->fee);
        $this->assertSame('2027-01-01', $ielts->start_date->format('Y-m-d'));
        $this->assertSame('both', $ielts->mode);
        $this->assertSame('0.00', $ielts->admission_fee);
        $creator = Course::where('slug', 'content-creation-video-shooting-editing')->firstOrFail();
        $this->assertSame('10000.00', $creator->fee);
        $this->assertNull($creator->seats);
        $this->assertNull($creator->start_date);
        $this->assertSame('23000.00', Money::decimal(Money::cents(HostelSetting::first()->food_fee) + Money::cents(HostelSetting::first()->rent_fee) + Money::cents(HostelSetting::first()->course->fee)));
        $this->assertNull(Course::where('slug', 'female-english')->first()->fee);
    }
    public function test_money_preserves_cents_without_float_rounding(): void
    {
        $this->assertSame('10000.01', Money::decimal(Money::cents('9999.99') + Money::cents('0.02')));
        $this->assertSame(12345, Money::cents(123.45));
        $this->expectException(\InvalidArgumentException::class);
        Money::cents('1.001');
    }
}
