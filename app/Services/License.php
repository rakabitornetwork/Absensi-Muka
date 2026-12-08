<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Trial limit and paid activation.
 *
 * An activation code is the vendor's Ed25519 signature over this installation's request code.
 * Only the public key ships with the application, so codes cannot be produced from it.
 * The public key is deliberately not configurable.
 */
class License
{
    public const TRIAL_EMPLOYEE_LIMIT = 3;

    private const PUBLIC_KEY = 'AS1mYCr5ymgKgBzlzy1tQ16IIq+FN0QG3eZ2DluiRIc=';

    public function __construct(private string $publicKey = self::PUBLIC_KEY) {}

    /**
     * Identifies this installation, its domain and the agency it was bought for.
     * Letter case, spacing and punctuation in the agency name are ignored.
     */
    public function requestCode(): string
    {
        $installationId = Setting::query()->firstOrCreate(['key' => 'installation_id'], ['value' => (string) Str::uuid()])->value;
        $host = Str::lower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        $agency = self::normalize(Setting::values()['agency_name']);

        return implode('-', str_split(strtoupper(substr(hash('sha256', "{$installationId}|{$host}|{$agency}"), 0, 16)), 4));
    }

    /**
     * A code bound to the placeholder name would be lost as soon as the real name is entered.
     */
    public function hasAgencyName(): bool
    {
        $agency = self::normalize(Setting::values()['agency_name']);

        return $agency !== '' && $agency !== self::normalize(Setting::DEFAULTS['agency_name']);
    }

    /**
     * A code is stored but no longer matches: the agency name or domain has changed since.
     */
    public function isOutdated(): bool
    {
        return Setting::query()->where('key', 'license_code')->exists() && ! $this->isActivated();
    }

    public function isActivated(): bool
    {
        $code = Setting::query()->where('key', 'license_code')->value('value');

        return $code !== null && $this->verifies($code);
    }

    /**
     * Store the code if it is genuine for this installation.
     */
    public function activate(string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if (! $this->hasAgencyName() || ! $this->verifies($code)) {
            return false;
        }

        Setting::query()->updateOrCreate(['key' => 'license_code'], ['value' => $code]);

        return true;
    }

    public function canAddEmployee(): bool
    {
        return Employee::query()->count() < self::TRIAL_EMPLOYEE_LIMIT || $this->isActivated();
    }

    private static function normalize(?string $name): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $name));
    }

    private function verifies(string $code): bool
    {
        $signature = base64_decode(strtr($code, '-_', '+/'), true);

        return $signature !== false
            && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES
            && sodium_crypto_sign_verify_detached($signature, "absensi-muka|unlimited|{$this->requestCode()}", base64_decode($this->publicKey));
    }
}
