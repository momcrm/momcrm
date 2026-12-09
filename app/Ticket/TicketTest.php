<?php

declare(strict_types=1);

use App\Ticket\Ticket;

it('reads the ticket number from a search', function (string $search, ?int $number): void {
    expect(Ticket::numberIn($search))->toBe($number);
})->with([
    'bare number' => ['42', 42],
    'with the hash' => ['#42', 42],
    'with spaces around it' => [' 42 ', 42],
    'a word' => ['printer', null],
    'a number in a title' => ['printer 42', null],
    'nothing' => ['', null],
    'more digits than a number has' => ['99999999999999999999', null],
]);
