<?php

declare(strict_types=1);

use App\Release\UpdateMethodEnum;
use App\Release\UpdateProgress;

it('is over once this copy is the release it was updating to', function (): void {
    UpdateProgress::start(UpdateMethodEnum::Railway, '0.4.0');

    expect(UpdateProgress::present('0.3.0'))->not->toBeNull()
        ->and(UpdateProgress::present('0.4.0'))->toBeNull();
});

it('says when a host is taking too long', function (): void {
    $this->freezeTime();
    UpdateProgress::start(UpdateMethodEnum::Railway, '0.4.0');

    $this->travel(29)->minutes();
    expect(UpdateProgress::present('0.3.0'))->is_slow->toBeFalse()
        ->and(UpdateProgress::isRunning('0.3.0'))->toBeTrue();

    $this->travel(2)->minutes();
    expect(UpdateProgress::present('0.3.0'))->is_slow->toBeTrue()
        ->and(UpdateProgress::isRunning('0.3.0'))->toBeFalse();
});

it('keeps why an update failed, with the end of the output', function (): void {
    UpdateProgress::start(UpdateMethodEnum::Git, '0.4.0');
    UpdateProgress::step('Building the front end');
    UpdateProgress::fail('"Building the front end" failed, so the update stopped there.', str_repeat('x', 5000)."\nnpm ERR! missing script\n");

    expect(UpdateProgress::present('0.3.0'))
        ->status->toBe('failed')
        ->step->toBe('Building the front end')
        ->output->toEndWith('npm ERR! missing script')
        ->and(mb_strlen((string) UpdateProgress::present('0.3.0')['output']))->toBe(4000)
        ->and(UpdateProgress::isRunning('0.3.0'))->toBeFalse();
});
