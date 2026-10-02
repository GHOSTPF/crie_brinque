<?php

namespace App\Printers;

/**
 * Restringe as conexões a endereços da rede local, para a API não ser usada
 * como ponte para acessar outros servidores (SSRF).
 */
final class LocalNetwork
{
    public static function isValidHost(string $host): bool
    {
        return filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    public static function allows(string $host): bool
    {
        if (config('printers.allow_public_hosts')) {
            return self::isValidHost($host);
        }

        $host = strtolower(trim($host));

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPrivateIp($host);
        }

        if (! self::isValidHost($host)) {
            return false;
        }

        // mDNS (impressora.local) e nomes sem domínio da rede de casa.
        if ($host === 'localhost' || str_ends_with($host, '.local') || ! str_contains($host, '.')) {
            return true;
        }

        $resolved = gethostbyname($host);

        return $resolved !== $host && self::isPrivateIp($resolved);
    }

    private static function isPrivateIp(string $ip): bool
    {
        // Loopback e link-local não passam no NO_RES_RANGE, mas são locais.
        if (str_starts_with($ip, '127.') || $ip === '::1' || str_starts_with($ip, '169.254.') || str_starts_with($ip, 'fe80:')) {
            return true;
        }

        return filter_var($ip, FILTER_VALIDATE_IP) !== false
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false;
    }
}
