<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use App\Services\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LicenseTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();

        $keyPair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = base64_encode(sodium_crypto_sign_publickey($keyPair));
        $this->app->bind(License::class, fn () => new License($publicKey));

        $this->actingAs(User::factory()->create());
        $this->nameAgency('DINAS PENDIDIKAN');
    }

    private function nameAgency(string $name): void
    {
        Setting::query()->updateOrCreate(['key' => 'agency_name'], ['value' => $name]);
    }

    private function codeFor(string $requestCode, ?string $secretKey = null): string
    {
        return sodium_bin2base64(
            sodium_crypto_sign_detached("absensi-muka|unlimited|{$requestCode}", $secretKey ?? $this->secretKey),
            SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING,
        );
    }

    private function addEmployee(string $nik): TestResponse
    {
        return $this->post(route('admin.employees.store'), [
            'nik' => $nik, 'name' => 'Pegawai', 'gender' => 'L', 'position' => 'THL', 'employment_type' => 'THL', 'is_active' => '1',
        ]);
    }

    public function test_the_trial_stops_at_three_employees_including_inactive_ones(): void
    {
        Employee::factory()->count(2)->create(['is_active' => false]);

        $this->addEmployee('3212000000000001')->assertSessionHasNoErrors();
        $this->addEmployee('3212000000000002')->assertRedirect(route('admin.license.show'))->assertSessionHasErrors('activation_code');
        $this->get(route('admin.employees.create'))->assertRedirect(route('admin.license.show'));

        $this->assertDatabaseCount('employees', 3);
    }

    public function test_a_genuine_code_unlocks_unlimited_employees(): void
    {
        Employee::factory()->count(3)->create();
        $code = $this->codeFor(app(License::class)->requestCode());

        // Pasted codes often carry line breaks.
        $this->post(route('admin.license.store'), ['activation_code' => chunk_split($code, 30)])->assertSessionHasNoErrors();

        $this->addEmployee('3212000000000001')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('employees', 4);
        $this->get(route('admin.license.show'))->assertSee('Versi penuh aktif');
    }

    public function test_forged_and_foreign_codes_are_refused(): void
    {
        $requestCode = app(License::class)->requestCode();
        $attacker = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());

        foreach (['asal-asalan', $this->codeFor($requestCode, $attacker), $this->codeFor('0000-0000-0000-0000')] as $code) {
            $this->post(route('admin.license.store'), ['activation_code' => $code])->assertSessionHasErrors('activation_code');
        }

        $this->assertDatabaseMissing('settings', ['key' => 'license_code']);
    }

    public function test_a_code_stops_working_when_the_domain_changes_or_the_database_is_edited(): void
    {
        config(['app.url' => 'https://absen.dinas-a.go.id']);
        $this->assertTrue(app(License::class)->activate($this->codeFor(app(License::class)->requestCode())));

        config(['app.url' => 'https://absen.dinas-b.go.id']);
        $this->assertFalse(app(License::class)->isActivated());

        Setting::query()->where('key', 'license_code')->update(['value' => 'aktif']);
        config(['app.url' => 'https://absen.dinas-a.go.id']);
        $this->assertFalse(app(License::class)->isActivated());
    }

    public function test_the_license_follows_the_agency_name_but_ignores_cosmetic_edits(): void
    {
        app(License::class)->activate($this->codeFor(app(License::class)->requestCode()));

        $this->nameAgency('  Dinas   Pendidikan. ');
        Setting::query()->updateOrCreate(['key' => 'agency_address'], ['value' => 'Jl. Baru']);
        $this->assertTrue(app(License::class)->isActivated());

        $this->nameAgency('DINAS KESEHATAN');
        $this->assertFalse(app(License::class)->isActivated());
        $this->get(route('admin.license.show'))->assertSee('tidak cocok lagi');

        $this->nameAgency('DINAS PENDIDIKAN');
        $this->assertTrue(app(License::class)->isActivated());
    }

    public function test_activation_waits_for_a_real_agency_name(): void
    {
        $this->nameAgency(Setting::DEFAULTS['agency_name']);
        $code = $this->codeFor(app(License::class)->requestCode());

        $this->get(route('admin.license.show'))->assertSee('Isi dulu')->assertDontSee('activation_code');
        $this->post(route('admin.license.store'), ['activation_code' => $code])->assertSessionHasErrors('activation_code');
    }

    public function test_settings_warn_that_a_licensed_name_should_not_change(): void
    {
        $this->get(route('admin.settings.edit'))->assertDontSee('akan menonaktifkan lisensi');

        app(License::class)->activate($this->codeFor(app(License::class)->requestCode()));

        $this->get(route('admin.settings.edit'))->assertSee('akan menonaktifkan lisensi');
    }
}
