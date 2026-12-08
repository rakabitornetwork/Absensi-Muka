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
     * Identifies this installation and its domain, so a code bought for one does not unlock another.
     */
    public function requestCode(): string
    {
        $installationId = Setting::query()->firstOrCreate(['key' => 'installation_id'], ['value' => (string) Str::uuid()])->value;
        $host = Str::lower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return implode('-', str_split(strtoupper(substr(hash('sha256', "{$installationId}|{$host}"), 0, 16)), 4));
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

        if (! $this->verifies($code)) {
            return false;
        }

        Setting::query()->updateOrCreate(['key' => 'license_code'], ['value' => $code]);

        return true;
    }

    public function canAddEmployee(): bool
    {
        return Employee::query()->count() < self::TRIAL_EMPLOYEE_LIMIT || $this->isActivated();
    }

    private function verifies(string $code): bool
    {
        $signature = base64_decode(strtr($code, '-_', '+/'), true);

        return $signature !== false
            && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES
            && sodium_crypto_sign_verify_detached($signature, "absensi-muka|unlimited|{$this->requestCode()}", base64_decode($this->publicKey));
    }
}
