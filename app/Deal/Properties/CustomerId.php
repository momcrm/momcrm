<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use App\Shared\Abstracts\AbstractUuid;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The company the deal is with.
 */
final class CustomerId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'customer_id';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'uuid'];
    }
}
