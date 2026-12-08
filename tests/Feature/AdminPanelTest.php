<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkSchedule;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_admin_can_log_in_and_wrong_password_cannot(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('login.store'), ['email' => 'amon@teslatech.my.id', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => 'amon@teslatech.my.id', 'password' => 'gantengmax'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_copyright_footer_appears_on_public_and_admin_pages(): void
    {
        Setting::query()->create(['key' => 'agency_name', 'value' => 'DINAS PENDIDIKAN']);

        foreach (['/', route('login')] as $page) {
            $this->get($page)
                ->assertSeeText('DINAS PENDIDIKAN.')
                ->assertSeeText('Teslatech Media Data')
                ->assertSee('href="https://cv.teslatech.my.id"', false);
        }

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSeeText('Teslatech Media Data');
    }

    public function test_uploaded_logo_is_used_as_favicon_and_in_the_sidebar(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.dashboard'))->assertDontSee('rel="icon"', false)->assertDontSee('alt="Logo"', false);

        Setting::query()->create(['key' => 'agency_logo', 'value' => 'logos/pemda.png']);

        $this->get(route('admin.dashboard'))
            ->assertSee('<link rel="icon" href="'.asset('storage/logos/pemda.png').'">', false)
            ->assertSee('alt="Logo"', false);
    }

    public function test_guests_are_redirected_and_registration_does_not_exist(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->post(route('admin.employees.store'))->assertRedirect(route('login'));
        $this->get('/register')->assertNotFound();
    }

    public function test_every_admin_page_renders_with_data(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $employee = Employee::factory()->withFace()->create(['division_id' => Division::query()->value('id')]);
        Attendance::factory()->for($employee)->create(['clock_in' => now(), 'clock_in_photo' => 'a.jpg']);
        Holiday::factory()->create(['date' => now()->startOfYear()]);
        $schedule = WorkSchedule::query()->sole();
        $this->actingAs(User::query()->sole());

        $pages = [
            route('admin.dashboard'),
            route('admin.employees.index', ['q' => $employee->name]),
            route('admin.employees.create'),
            route('admin.employees.edit', $employee),
            route('admin.employees.face.edit', $employee),
            route('admin.divisions.index'),
            route('admin.schedules.index'),
            route('admin.schedules.create'),
            route('admin.schedules.edit', $schedule),
            route('admin.holidays.index'),
            route('admin.attendances.index', ['status' => 'hadir', 'division_id' => $employee->division_id]),
            route('admin.reports.index'),
            route('admin.reports.print'),
            route('admin.settings.edit'),
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSee('validation.')->assertDontSee('@vite');
        }
    }

    public function test_employee_nik_must_be_16_unique_digits(): void
    {
        $existing = Employee::factory()->create();
        $this->actingAs(User::factory()->create());
        $data = ['name' => 'Budi', 'gender' => 'L', 'position' => 'Pramu Bakti', 'employment_type' => 'THL'];

        $this->post(route('admin.employees.store'), [...$data, 'nik' => '123'])->assertSessionHasErrors('nik');
        $this->post(route('admin.employees.store'), [...$data, 'nik' => $existing->nik])->assertSessionHasErrors('nik');

        $this->post(route('admin.employees.store'), [...$data, 'nik' => '3212000000000001', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employees', ['nik' => '3212000000000001', 'is_active' => true]);
    }

    public function test_face_enrollment_requires_exactly_128_values(): void
    {
        $employee = Employee::factory()->create();
        $this->actingAs(User::factory()->create());
        $url = route('admin.employees.face.update', $employee);

        $this->put($url, ['descriptor' => json_encode([0.1, 0.2])])->assertSessionHasErrors('descriptor');
        $this->put($url, ['descriptor' => json_encode(array_fill(0, 128, 0.25))])->assertSessionHasNoErrors();

        $this->assertSame(array_fill(0, 128, 0.25), $employee->refresh()->face_descriptor);
    }

    public function test_manual_status_covers_working_days_only_and_shares_one_attachment(): void
    {
        Storage::fake('local');
        $employee = Employee::factory()->create();
        Holiday::factory()->create(['date' => '2026-12-14']);
        $this->actingAs(User::factory()->create());

        // Friday to Tuesday: skips the weekend and Monday's holiday.
        $this->post(route('admin.attendances.store'), [
            'employee_id' => $employee->id,
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-15',
            'status' => 'sakit',
            'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $records = Attendance::query()->orderBy('date')->get();
        $this->assertSame(['2026-12-11', '2026-12-15'], $records->map(fn (Attendance $record) => $record->date->toDateString())->all());
        $path = $records[0]->attachment_path;

        $this->delete(route('admin.attendances.destroy', $records[0]));
        Storage::disk('local')->assertExists($path);

        $this->delete(route('admin.attendances.destroy', $records[1]));
        Storage::disk('local')->assertMissing($path);
    }

    public function test_manual_entry_cannot_set_a_clocked_status(): void
    {
        $employee = Employee::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.attendances.store'), [
            'employee_id' => $employee->id, 'date_from' => '2026-12-08', 'date_to' => '2026-12-08', 'status' => 'hadir',
        ])->assertSessionHasErrors('status');
    }

    public function test_settings_update_stores_values_and_logo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->put(route('admin.settings.update'), [
            ...Setting::DEFAULTS,
            'agency_name' => 'DINAS PENDIDIKAN',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('DINAS PENDIDIKAN', Setting::values()['agency_name']);
        Storage::disk('public')->assertExists(Setting::values()['agency_logo']);
    }
}
