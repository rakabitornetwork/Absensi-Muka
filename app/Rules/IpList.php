<?php

namespace App\Rules;

use App\Services\OfficeNetwork;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IpList implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (OfficeNetwork::parse((string) $value) as $entry) {
            [$address, $bits] = array_pad(explode('/', $entry, 2), 2, null);
            $maximum = str_contains($address, ':') ? 128 : 32;

            // A /0 prefix would silently allow the whole internet.
            if (! filter_var($address, FILTER_VALIDATE_IP) || ($bits !== null && (! ctype_digit($bits) || $bits < 1 || $bits > $maximum))) {
                $fail("Alamat IP \"{$entry}\" tidak valid.");
            }
        }
    }
}
