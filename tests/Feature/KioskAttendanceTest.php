<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KioskAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private int $captures = 0;

    private const OFFICE = ['latitude' => -6.3265, 'longitude' => 108.32];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        // Tuesday.
        $this->travelTo('2026-12-08 07:25:00');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function clock(string $type = 'in', array $overrides = []): TestResponse
    {
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagejpeg($image);

        $challenge = $this->postJson(route('kiosk.challenge'))->json();
        // Every capture differs slightly from the previous one, as with a real camera.
        $noise = ++$this->captures * 0.0001;

        return $this->postJson(route('kiosk.store'), [
            'type' => $type,
            'descriptor' => array_fill(0, 128, 0.11 + $noise),
            'accuracy' => 10,
            'challenge' => $challenge['token'],
            'front_yaw' => 0.0,
            'turn_yaw' => $challenge['direction'] === 'left' ? 0.3 : -0.3,
            'turn_descriptor' => array_fill(0, 128, 0.12 + $noise),
            'photo' => 'data:image/jpeg;base64,'.base64_encode(ob_get_clean()),
            ...self::OFFICE,
            ...$overrides,
        ]);
    }

    public function test_page_is_public_and_does_not_expose_face_data(): void
    {
        Employee::factory()->withFace(0.123456)->create(['name' => 'Rahasia']);

        $this->get('/')->assertOk()->assertDontSee('0.123456')->assertDontSee('Rahasia');
    }

    public function test_identify_returns_the_matching_employee_without_sensitive_fields(): void
    {
        Employee::factory()->withFace(0.1)->create(['name' => 'Siti Aminah']);

        $this->postJson(route('kiosk.identify'), ['descriptor' => array_fill(0, 128, 0.1)])
            ->assertOk()
            ->assertJson(['matched' => true, 'name' => 'Siti Aminah'])
            ->assertJsonMissingPath('nik')
            ->assertJsonMissingPath('face_descriptor');
    }

    public function test_clock_in_on_time_stores_attendance_and_snapshot(): void
    {
        $employee = Employee::factory()->withFace()->create();

        $this->clock()->assertOk();

        $attendance = Attendance::query()->sole();
        $this->assertSame($employee->id, $attendance->employee_id);
        $this->assertSame(AttendanceStatus::Hadir, $attendance->status);
        $this->assertSame(0, $attendance->clock_in_distance_meters);
        $this->assertStringStartsWith('attendances/2026-12-08/', $attendance->clock_in_photo);
        Storage::disk('local')->assertExists($attendance->clock_in_photo);
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function arrivals(): array
    {
        return [
            'last tolerated minute' => ['2026-12-08 07:45:59', 'hadir', 0],
            'one past tolerance' => ['2026-12-08 07:46:00', 'terlambat', 16],
            'friday uses friday hours' => ['2026-12-11 08:00:00', 'terlambat', 30],
        ];
    }

    #[DataProvider('arrivals')]
    public function test_lateness_follows_the_schedule(string $time, string $status, int $lateMinutes): void
    {
        $this->travelTo($time);
        Employee::factory()->withFace()->create();

        $this->clock()->assertOk();

        $this->assertDatabaseHas('attendances', ['status' => $status, 'late_minutes' => $lateMinutes]);
    }

    public function test_clock_out_records_early_leave_against_friday_hours(): void
    {
        Employee::factory()->withFace()->create();
        $this->travelTo('2026-12-11 07:20:00');
        $this->clock()->assertOk();

        $this->travelTo('2026-12-11 16:00:00');
        $this->clock('out')->assertOk();

        $this->assertDatabaseHas('attendances', ['early_leave_minutes' => 30]);
    }

    public function test_duplicate_clock_in_and_clock_out_without_clock_in_are_rejected(): void
    {
        Employee::factory()->withFace()->create();

        $this->clock('out')->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->clock()->assertOk();
        $this->clock()->assertUnprocessable()->assertJsonValidationErrors('attendance');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_unknown_or_inactive_faces_are_rejected(): void
    {
        Employee::factory()->withFace(0.9)->create();
        Employee::factory()->withFace(0.1)->create(['is_active' => false]);

        $this->clock()->assertUnprocessable();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_outside_the_radius_is_rejected_unless_gps_lock_is_disabled(): void
    {
        Employee::factory()->withFace()->create();
        $far = ['latitude' => -6.4];

        $this->clock('in', $far)->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->clock('in', ['latitude' => null, 'longitude' => null])->assertUnprocessable();

        Setting::query()->create(['key' => 'max_radius_meters', 'value' => '0']);
        $this->clock('in', $far)->assertOk();
    }

    public function test_dinas_luar_may_clock_in_from_anywhere_and_is_never_late(): void
    {
        $this->travelTo('2026-12-08 10:00:00');
        $employee = Employee::factory()->withFace()->create();
        Attendance::factory()->for($employee)->create(['status' => AttendanceStatus::DinasLuar]);

        $this->clock('in', ['latitude' => -6.9])->assertOk();

        $this->assertDatabaseHas('attendances', ['status' => 'dinas_luar', 'late_minutes' => 0]);
    }

    public function test_employee_on_leave_cannot_clock_in(): void
    {
        $employee = Employee::factory()->withFace()->create();
        Attendance::factory()->for($employee)->create(['status' => AttendanceStatus::Sakit]);

        $this->clock()->assertUnprocessable();
    }

    public function test_holidays_and_weekends_are_closed(): void
    {
        Employee::factory()->withFace()->create();
        Holiday::factory()->create(['date' => '2026-12-08']);

        $this->clock()->assertUnprocessable();

        $this->travelTo('2026-12-12 07:00:00');
        $this->clock()->assertUnprocessable();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_a_photo_that_is_not_a_jpeg_is_rejected(): void
    {
        Employee::factory()->withFace()->create();

        $this->clock('in', ['photo' => 'data:image/jpeg;base64,'.base64_encode('<?php echo 1;')])->assertUnprocessable();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
