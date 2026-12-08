<?php

declare(strict_types=1);

namespace App\Lead;

use App\Deal\Deal;

/**
 * What converting a lead makes: a company (new, existing or none), a
 * contact (new, existing or none) and a deal, whose status, amount,
 * currency and expected close are already in `$deal`.
 */
final readonly class LeadConversion
{
    public function __construct(
        public LeadConversionChoiceEnum $company,
        public LeadConversionChoiceEnum $contact,
        public Deal $deal,
        public ?string $customerId = null,
        public ?string $customerName = null,
        public ?string $contactId = null,
    ) {}
}
