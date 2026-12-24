<?php

declare(strict_types=1);

use App\EmailScore\EmailScoreQuery;

it('takes a score to be at least, or none, and nothing else', function (mixed $asked, ?string $taken): void {
    expect(EmailScoreQuery::accepts($asked))->toBe($taken);
})->with([
    'a score' => ['10', '10'],
    'a score with noughts in front' => ['007', '7'],
    'none' => ['none', 'none'],
    'the highest' => ['100000', '100000'],
    'too high' => ['100001', null],
    'nought' => ['0', null],
    'below nought' => ['-5', null],
    'not a whole number' => ['2.5', null],
    'words' => ['hot', null],
    'a list' => [['10'], null],
    'nothing' => [null, null],
]);
