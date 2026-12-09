<?php

declare(strict_types=1);

namespace App\Connector;

use Closure;
use Mom\Connectors\PublicHost;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * The address to connect to for a server someone typed in.
 *
 * Checking a name and then connecting to it looks the name up twice, and
 * whoever owns the name can answer differently the second time: a public
 * address for the check, then one inside this server's network for the
 * connection. So the name is looked up once here, every address it leads to
 * is checked, and the connection is made to the address that was checked.
 *
 * It also refuses ranges PublicHost lets through that are not the public
 * internet, such as the shared address space cloud and VPN networks use.
 */
final class PublicAddress
{
    /**
     * @var list<string>
     */
    private const array NOT_PUBLIC = [
        '0.0.0.0/8',
        '100.64.0.0/10',
        '192.0.0.0/24',
        '198.18.0.0/15',
        '224.0.0.0/4',
        '64:ff9b::/96',
        '64:ff9b:1::/48',
        '2001::/32',
        '2002::/16',
        'ff00::/8',
    ];

    /**
     * @var (Closure(string): list<string>)|null
     */
    private static ?Closure $resolver = null;

    /**
     * An address the host leads to, or null when the host may not be
     * connected to: it leads nowhere, or any of its addresses is on this
     * machine or a private network. An installation that allows private
     * hosts gets the host back as it was typed.
     */
    public static function of(string $host): ?string
    {
        $host = mb_trim($host, " \n\r\t\v\0[]");

        if ($host === '') {
            return null;
        }

        if (config('connectors.allow_private_hosts', false) === true) {
            return $host;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : self::resolve($host);

        foreach ($addresses as $address) {
            if (! PublicHost::allows($address) || IpUtils::checkIp($address, self::NOT_PUBLIC)) {
                return null;
            }
        }

        // An IPv4 address when there is one: not every server can reach IPv6.
        usort($addresses, fn (string $a, string $b): int => str_contains($a, ':') <=> str_contains($b, ':'));

        return $addresses[0] ?? null;
    }

    /**
     * The address as the host part of a URL: IPv6 goes in square brackets.
     */
    public static function forUrl(string $address): string
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? "[{$address}]" : $address;
    }

    /**
     * Looks names up with this instead of DNS, for tests. Null puts DNS back.
     *
     * @param  (Closure(string): list<string>)|null  $resolver
     */
    public static function resolveUsing(?Closure $resolver): void
    {
        self::$resolver = $resolver;
    }

    /**
     * @return list<string>
     */
    private static function resolve(string $host): array
    {
        if (self::$resolver !== null) {
            return (self::$resolver)($host);
        }

        $addresses = [];

        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }
}
