<?php

declare(strict_types=1);

namespace App\Auth\Controllers;

use App\Auth\ConfirmationMethods;
use App\Auth\ConfirmationPurposeEnum;
use App\Auth\RecentConfirmation;
use App\User\UserEloquentModel;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tells a page whether to ask someone to confirm it's them before it goes on,
 * the ways they can, and how long it lasts.
 */
final class ShowConfirmationStatusController
{
    public function __invoke(Request $request, #[CurrentUser] UserEloquentModel $user): JsonResponse
    {
        $purpose = $request->enum('purpose', ConfirmationPurposeEnum::class) ?? ConfirmationPurposeEnum::Account;

        return new JsonResponse([
            'confirmed' => RecentConfirmation::has($request, $purpose),
            'duration' => RecentConfirmation::duration($request, $purpose),
            'methods' => ConfirmationMethods::for($user)->toArray(),
            'email' => $user->email,
        ]);
    }
}
