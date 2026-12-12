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

    public function test_catalog_migration_fills_an_empty_installation(): void
    {
        HostelSetting::query()->delete();
        Course::query()->delete();
        $migration = require database_path('migrations/2026_12_12_000001_reconcile_public_courses.php');
        $migration->up();
        $migration->up();
        $this->assertSame(10, Course::count());
        $this->assertSame(1, HostelSetting::count());
        $this->assertNull(Course::where('slug', 'content-creation-video-shooting-editing')->firstOrFail()->start_date);
        $this->assertSame('2027-01-01', Course::where('slug', 'ielts-preparation')->firstOrFail()->start_date->format('Y-m-d'));
    }

    public function test_catalog_reconciliation_preserves_admin_edits_and_matches_name_or_slug(): void
    {
        $creator = Course::where('slug', 'content-creation-video-shooting-editing')->firstOrFail();
        $creator->update(['slug' => 'admin-created-creator', 'name' => '  '.strtoupper($creator->name).'  ', 'fee' => '12345.67', 'description' => 'Preserved outline']);
        $ielts = Course::where('slug', 'ielts-preparation')->firstOrFail();
        $ielts->update(['name' => 'Administrator IELTS title', 'is_active' => false]);
        Course::where('slug', 'online-english-2-months')->delete();
        $migration = require database_path('migrations/2026_12_12_000001_reconcile_public_courses.php');
        $migration->up();
        $migration->up();
        $this->seed();
        $this->assertSame(10, Course::count());
        $this->assertSame('12345.67', $creator->fresh()->fee);
        $this->assertSame('Preserved outline', $creator->fresh()->description);
        $this->assertSame('admin-created-creator', $creator->fresh()->slug);
        $this->assertSame('Administrator IELTS title', $ielts->fresh()->name);
        $this->assertFalse($ielts->fresh()->is_active);
        $this->assertSame(1, Course::where('slug', 'online-english-2-months')->count());
        $migration->down();
        $this->assertSame(10, Course::count());
    }
}
