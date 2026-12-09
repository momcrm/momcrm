<?php

declare(strict_types=1);

use App\Connector\PublicAddress;

afterEach(function (): void {
    PublicAddress::resolveUsing(null);
});

it('gives a public address back as the address to connect to', function (): void {
    expect(PublicAddress::of('203.0.113.10'))->toBe('203.0.113.10')
        ->and(PublicAddress::of('[2606:4700::1111]'))->toBe('2606:4700::1111');
});

it('refuses an address on this machine or a private network', function (string $address): void {
    expect(PublicAddress::of($address))->toBeNull();
})->with([
    'loopback' => '127.0.0.1',
    'a private network' => '10.0.0.5',
    'the cloud metadata address' => '169.254.169.254',
    'shared address space, as cloud and VPN networks use' => '100.64.0.1',
    'the benchmarking range' => '198.18.0.1',
    'IPv6 loopback' => '::1',
    'a private IPv4 address written as IPv6' => '64:ff9b::7f00:1',
    'nothing' => '',
]);

it('connects to the address it checked, so a name cannot lead somewhere else afterwards', function (): void {
    $lookups = 0;
    PublicAddress::resolveUsing(function (string $host) use (&$lookups): array {
        $lookups++;

        return ['2606:4700::1111', '203.0.113.10'];
    });

    expect(PublicAddress::of('mail.acme.test'))->toBe('203.0.113.10')
        ->and($lookups)->toBe(1);
});

it('refuses a name when any address it leads to is private', function (): void {
    PublicAddress::resolveUsing(fn (string $host): array => ['203.0.113.10', '10.0.0.5']);

    expect(PublicAddress::of('mail.acme.test'))->toBeNull();
});

it('refuses a name that leads nowhere', function (): void {
    PublicAddress::resolveUsing(fn (string $host): array => []);

    expect(PublicAddress::of('nowhere.acme.test'))->toBeNull();
});

it('gives the host back as typed when the installation allows private hosts', function (): void {
    config()->set('connectors.allow_private_hosts', true);

    expect(PublicAddress::of('mailpit'))->toBe('mailpit');
});

it('puts an IPv6 address in square brackets for a URL', function (): void {
    expect(PublicAddress::forUrl('2606:4700::1111'))->toBe('[2606:4700::1111]')
        ->and(PublicAddress::forUrl('203.0.113.10'))->toBe('203.0.113.10')
        ->and(PublicAddress::forUrl('mailpit'))->toBe('mailpit');
});
