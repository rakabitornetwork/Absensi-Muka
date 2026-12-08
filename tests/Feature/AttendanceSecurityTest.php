<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendanceSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-12-08 07:25:00');
        $this->employee = Employee::factory()->withFace()->create();
    }

    private function setting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  array{token: string, direction: string}|null  $challenge
     */
    private function clockIn(array $overrides = [], ?array $challenge = null): TestResponse
    {
        $challenge ??= $this->postJson(route('kiosk.challenge'))->json();
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagejpeg($image);

        return $this->postJson(route('kiosk.store'), [
            'type' => 'in',
            'descriptor' => array_fill(0, 128, 0.11),
            'turn_descriptor' => array_fill(0, 128, 0.12),
            'photo' => 'data:image/jpeg;base64,'.base64_encode(ob_get_clean()),
            'latitude' => -6.3265,
            'longitude' => 108.32,
            'accuracy' => 10,
            'challenge' => $challenge['token'],
            'front_yaw' => 0.02,
            'turn_yaw' => $challenge['direction'] === 'left' ? 0.3 : -0.3,
            ...$overrides,
        ]);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function fakedCaptures(): array
    {
        return [
            'no challenge' => [['challenge' => null]],
            'forged token' => [['challenge' => 'palsu']],
            'head never turned' => [['turn_yaw' => 0.02]],
            'not facing ahead first' => [['front_yaw' => 0.4]],
            'turned frame is another face' => [['turn_descriptor' => array_fill(0, 128, 0.9)]],
            'turned frame copies the first' => [['turn_descriptor' => array_fill(0, 128, 0.11)]],
            'enrolled descriptor sent back' => [['descriptor' => array_fill(0, 128, 0.1)]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('fakedCaptures')]
    public function test_faked_captures_are_refused(array $overrides): void
    {
        $this->clockIn($overrides)->assertUnprocessable();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_turning_the_wrong_way_is_refused_and_a_challenge_works_once(): void
    {
        $challenge = $this->postJson(route('kiosk.challenge'))->json();
        $wrongWay = $challenge['direction'] === 'left' ? -0.3 : 0.3;

        $this->clockIn(['turn_yaw' => $wrongWay], $challenge)->assertUnprocessable();
        $this->clockIn([], $challenge)->assertUnprocessable();
        $this->clockIn()->assertOk();
    }

    public function test_an_expired_challenge_is_refused(): void
    {
        $challenge = $this->postJson(route('kiosk.challenge'))->json();
        $this->travel(91)->seconds();

        $this->clockIn([], $challenge)->assertUnprocessable();
    }

    public function test_liveness_can_be_switched_off(): void
    {
        $this->setting('liveness_enabled', '0');

        $this->clockIn(['challenge' => null, 'turn_yaw' => null, 'turn_descriptor' => null])->assertOk();
    }

    public function test_a_previously_submitted_descriptor_is_refused(): void
    {
        $this->clockIn()->assertOk();
        $this->travelTo('2026-12-09 07:25:00');

        $this->clockIn()->assertUnprocessable();
        $this->clockIn(['descriptor' => array_fill(0, 128, 0.111)])->assertOk();
    }

    public function test_inaccurate_gps_is_refused(): void
    {
        $this->clockIn(['accuracy' => 500])->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->clockIn(['accuracy' => null])->assertUnprocessable();
        $this->clockIn(['accuracy' => 100])->assertOk();
    }

    public function test_office_network_lock(): void
    {
        $this->setting('office_ip_allowlist', "203.0.113.0/29\n198.51.100.7");

        $this->clockIn()->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->clockIn()->assertOk();
    }

    public function test_piket_device_lock_accepts_only_the_registered_browser(): void
    {
        $this->setting('require_registered_device', '1');
        [, $token] = Device::register('Tablet Piket');

        $this->clockIn()->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->withCredentials()->withCookie(Device::COOKIE, 'tebakan')->clockIn()->assertUnprocessable();
        $this->withCredentials()->withCookie(Device::COOKIE, $token)->clockIn()->assertOk();

        $this->assertNotNull(Device::query()->sole()->last_used_at);
    }

    public function test_dinas_luar_is_exempt_from_location_network_and_device_locks_but_not_liveness(): void
    {
        $this->setting('require_registered_device', '1');
        $this->setting('office_ip_allowlist', '198.51.100.7');
        Attendance::factory()->for($this->employee)->create(['status' => AttendanceStatus::DinasLuar]);

        $this->clockIn(['turn_yaw' => 0.0])->assertUnprocessable();
        $this->clockIn(['latitude' => -6.9, 'accuracy' => 900])->assertOk();
    }

    public function test_admin_registers_and_revokes_a_device(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.devices.store'), ['device_name' => 'Tablet Lobi'])->assertCookie(Device::COOKIE);
        $this->setting('require_registered_device', '1');
        $this->delete(route('admin.devices.destroy', Device::query()->sole()));

        $this->assertDatabaseCount('devices', 0);
        $this->assertSame('0', Setting::values()['require_registered_device']);
    }

    public function test_settings_refuse_unsafe_values(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put(route('admin.settings.update'), [...Setting::DEFAULTS, 'require_registered_device' => '1', 'office_ip_allowlist' => '0.0.0.0/0'])
            ->assertSessionHasErrors(['require_registered_device', 'office_ip_allowlist']);
    }
}
