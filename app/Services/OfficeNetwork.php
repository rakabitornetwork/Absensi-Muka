<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\IpUtils;

class OfficeNetwork
{
    /**
     * Addresses or CIDR ranges separated by commas, spaces or new lines.
     *
     * @return list<string>
     */
    public static function parse(?string $list): array
    {
        return preg_split('/[\s,;]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * An empty list means the network lock is off.
     */
    public static function allows(?string $list, ?string $ip): bool
    {
        $allowed = self::parse($list);

        return $allowed === [] || ($ip !== null && IpUtils::checkIp($ip, $allowed));
    }
}
