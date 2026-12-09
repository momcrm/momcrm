<?php

declare(strict_types=1);

namespace App\EmailCode\Factories;

use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\EmailCodeRequester;
use App\EmailCode\Properties\Attempts;
use App\EmailCode\Properties\CodeHash;
use App\EmailCode\Properties\ConsumedAt;
use App\EmailCode\Properties\Email;
use App\EmailCode\Properties\ExpiresAt;
use App\EmailCode\Properties\Purpose;
use App\EmailCode\Properties\Requester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailCodeEloquentModel>
 */
final class EmailCodeFactory extends Factory
{
    /**
     * The token of the browser this factory's codes were asked for by. A test
     * types a code in that browser by putting the token in its session under
     * EmailCodeRequester::SESSION_KEY.
     */
    public const string BROWSER = 'test-browser';

    protected $model = EmailCodeEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            Email::getDatabaseTableColumnName() => fake()->safeEmail(),
            Purpose::getDatabaseTableColumnName() => EmailCodePurposeEnum::SignIn->value,
            Requester::getDatabaseTableColumnName() => EmailCodeRequester::named(self::BROWSER),
            CodeHash::getDatabaseTableColumnName() => hash('sha256', '123456'),
            Attempts::getDatabaseTableColumnName() => 0,
            ExpiresAt::getDatabaseTableColumnName() => now()->addMinutes(10),
            ConsumedAt::getDatabaseTableColumnName() => null,
        ];
    }
}
