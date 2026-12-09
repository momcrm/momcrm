<?php

declare(strict_types=1);

use App\EmailCode\Actions\CreateEmailCode;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeCheckEnum;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\EmailCodeRequester;
use App\EmailCode\Notifications\EmailCodeNotification;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Notification;

it('makes only the latest emailed code work', function (): void {
    Notification::fake();
    $codes = [];

    CreateEmailCode::send('sam@acme.test', EmailCodePurposeEnum::SignIn, emailCodeBrowserName());
    CreateEmailCode::send('sam@acme.test', EmailCodePurposeEnum::SignIn, emailCodeBrowserName());
    Notification::assertSentOnDemand(EmailCodeNotification::class, function (EmailCodeNotification $notification) use (&$codes): bool {
        $codes[] = $notification->code;

        return true;
    });

    [$first, $latest] = $codes;
    if ($first !== $latest) {
        expect(VerifyEmailCode::check('sam@acme.test', EmailCodePurposeEnum::SignIn, $first, emailCodeBrowserName()))->toBe(EmailCodeCheckEnum::Invalid);
    }
    expect(VerifyEmailCode::check('sam@acme.test', EmailCodePurposeEnum::SignIn, $latest, emailCodeBrowserName()))->toBe(EmailCodeCheckEnum::Valid);
});

it("leaves a code another browser asked for working, so a stranger can't take it away", function (): void {
    Notification::fake();
    $code = EmailCodeEloquentModel::factory()->create(['email' => 'sam@acme.test', 'code_hash' => VerifyEmailCode::hash('123456')]);

    CreateEmailCode::send('sam@acme.test', EmailCodePurposeEnum::SignIn, EmailCodeRequester::named('a-strangers-browser'));

    expect($code->fresh()->consumed_at)->toBeNull()
        ->and(VerifyEmailCode::check('sam@acme.test', EmailCodePurposeEnum::SignIn, '123456', emailCodeBrowserName()))->toBe(EmailCodeCheckEnum::Valid);
});

it('stops sending an address codes after ten in an hour, whoever asks', function (): void {
    Notification::fake();

    foreach (range(1, CreateEmailCode::MAX_PER_HOUR) as $attempt) {
        CreateEmailCode::send('sam@acme.test', EmailCodePurposeEnum::SignIn, EmailCodeRequester::named("browser-{$attempt}"));
    }

    expect(fn () => CreateEmailCode::send('Sam@Acme.test', EmailCodePurposeEnum::Confirm, emailCodeBrowserName()))
        ->toThrow(ThrottleRequestsException::class, 'Too many codes were sent to this address.');

    Notification::assertSentOnDemandTimes(EmailCodeNotification::class, CreateEmailCode::MAX_PER_HOUR);

    $this->travel(61)->minutes();
    CreateEmailCode::send('sam@acme.test', EmailCodePurposeEnum::SignIn, emailCodeBrowserName());

    Notification::assertSentOnDemandTimes(EmailCodeNotification::class, CreateEmailCode::MAX_PER_HOUR + 1);
});
