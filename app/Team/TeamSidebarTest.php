<?php

declare(strict_types=1);

use App\Team\TeamSidebar;

it('gives the default sidebar when nothing usable was saved', function (mixed $saved): void {
    expect(TeamSidebar::resolve($saved))->toBe(TeamSidebar::default());
})->with([
    'nothing' => [null],
    'not a list of sections' => [['sections' => 'nope']],
]);

it('keeps the saved order, dropping keys that no longer exist and repeats', function (): void {
    $saved = [
        'sections' => [
            ['type' => 'block', 'key' => 'objects'],
            ['type' => 'links', 'title' => '  Sales  ', 'items' => ['customers', 'invoices', 'gone', 'customers', 'favorites']],
            ['type' => 'block', 'key' => 'customers'],
            ['type' => 'links', 'title' => '', 'items' => ['tickets', 'home']],
        ],
        'hidden' => [],
    ];

    $sections = TeamSidebar::resolve($saved)['sections'];

    expect(array_slice($sections, 0, 3))->toBe([
        ['type' => 'block', 'key' => 'objects'],
        ['type' => 'links', 'title' => 'Sales', 'items' => ['customers', 'invoices']],
        ['type' => 'links', 'title' => null, 'items' => ['tickets', 'home', 'inbox', 'my-tickets']],
    ]);
});

it('puts back what was neither placed nor hidden where the default has it', function (): void {
    $saved = [
        'sections' => [
            ['type' => 'links', 'title' => null, 'items' => ['home']],
            ['type' => 'links', 'title' => 'CRM', 'items' => ['customers']],
        ],
        'hidden' => ['inbox', 'groups', 'unknown'],
    ];

    $sidebar = TeamSidebar::resolve($saved);

    expect($sidebar['hidden'])->toBe(['inbox', 'groups'])
        ->and($sidebar['sections'])->toBe([
            ['type' => 'links', 'title' => null, 'items' => ['home', 'my-tickets']],
            ['type' => 'links', 'title' => 'CRM', 'items' => ['customers', 'contacts', 'leads', 'deals', 'segments', 'broadcasts', 'sequences', 'services']],
            ['type' => 'block', 'key' => 'favorites'],
            ['type' => 'links', 'title' => 'Workspace', 'items' => ['overview', 'projects', 'tickets', 'calendar', 'timeline', 'knowledge-base', 'attendance', 'members']],
            ['type' => 'links', 'title' => 'Billing', 'items' => ['invoices', 'payments', 'bank-feeds']],
            ['type' => 'block', 'key' => 'recent-projects'],
            ['type' => 'block', 'key' => 'objects'],
        ]);
});
