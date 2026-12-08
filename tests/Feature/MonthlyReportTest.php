<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use App\Services\Geo;
use App\Services\MonthlyRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_recap_counts_working_days_alpha_and_percentage(): void
    {
        $this->travelTo('2026-12-08 12:00:00');
        $employee = Employee::factory()->create(['created_at' => '2026-12-01']);
        Holiday::factory()->create(['date' => '2026-12-25']);

        foreach (['2026-12-01' => ['hadir', 0], '2026-12-02' => ['terlambat', 20], '2026-12-03' => ['dinas_luar', 0], '2026-12-04' => ['izin', 0]] as $date => [$status, $late]) {
            Attendance::factory()->for($employee)->create(['date' => $date, 'status' => $status, 'late_minutes' => $late]);
        }

        $row = app(MonthlyRecap::class)->build(Carbon::parse('2026-12-01'))->sole();

        // December 2026 has 23 weekdays, one of them a holiday. The 7th is alpha; today is not yet.
        $this->assertSame(22, $row['effective_days']);
        $this->assertSame([1, 1, 20, 1, 1, 1], [$row['hadir'], $row['terlambat'], $row['late_minutes'], $row['dinas_luar'], $row['izin'], $row['alpha']]);
        $this->assertSame(60.0, $row['percentage']);
    }

    public function test_csv_export_neutralises_formulas_and_xls_keeps_the_nik_as_text(): void
    {
        Employee::factory()->create(['name' => '=HYPERLINK("x")', 'nik' => '3212000000000001']);
        $this->actingAs(User::factory()->create());

        $csv = $this->get(route('admin.reports.export', ['format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->get(route('admin.reports.export', ['format' => 'xls']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertSee('mso-number-format', false)
            ->assertSee('3212000000000001');
    }

    public function test_haversine_distance(): void
    {
        // One thousandth of a degree of latitude is about 111 meters.
        $this->assertSame(111, Geo::distanceInMeters(-6.3265, 108.32, -6.3275, 108.32));
    }
}
