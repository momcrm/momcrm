<?php

declare(strict_types=1);

namespace App\LeadForm;

use App\Shared\Traits\Enum;

/**
 * What a lead form can ask for. All but the message are the lead's own
 * fields; the message becomes the lead's first comment.
 */
enum LeadFormFieldEnum: string
{
    use Enum;

    case FirstName = 'first_name';
    case LastName = 'last_name';
    case Email = 'email';
    case Phone = 'phone';
    case Organization = 'organization';
    case Website = 'website';
    case Message = 'message';

    public function label(): string
    {
        return match ($this) {
            self::FirstName => __('First name'),
            self::LastName => __('Last name'),
            self::Email => __('Email'),
            self::Phone => __('Phone'),
            self::Organization => __('Organisation'),
            self::Website => __('Website'),
            self::Message => __('Message'),
        };
    }

    /**
     * What a new form asks for, with whether each must be filled in.
     *
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        return [
            self::FirstName->value => true,
            self::LastName->value => false,
            self::Email->value => true,
            self::Phone->value => false,
            self::Organization->value => false,
            self::Message->value => false,
        ];
    }

    /**
     * Each field as the settings page offers it.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_values(array_map(fn (self $field): array => ['value' => $field->value, 'label' => $field->label()], self::cases()));
    }
}
