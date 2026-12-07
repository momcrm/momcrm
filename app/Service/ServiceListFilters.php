<?php

declare(strict_types=1);

namespace App\Service;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What a services list is narrowed by, read from the query string: a search,
 * a lifecycle, a rate, a company and whether it renews by itself. With no
 * lifecycle, archived services are left out. Values that make no sense are
 * ignored.
 */
final readonly class ServiceListFilters
{
    public function __construct(
        public ?string $search = null,
        public ?ServiceLifecycleEnum $lifecycle = null,
        public ?string $rateId = null,
        public ?string $customerId = null,
        public ?bool $autoRenew = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            search: $request->string('search')->trim()->toString() ?: null,
            lifecycle: ServiceLifecycleEnum::tryFrom($request->string('status')->toString()),
            rateId: self::uuid($request->string('rate')->toString()),
            customerId: self::uuid($request->string('customer')->toString()),
            autoRenew: match ($request->string('auto_renew')->toString()) {
                '1' => true,
                '0' => false,
                default => null,
            },
        );
    }

    /**
     * The same filters, narrowed to one company's services.
     */
    public function forCustomer(string $customerId): self
    {
        return new self($this->search, $this->lifecycle, $this->rateId, $customerId, $this->autoRenew);
    }

    /**
     * @return array{search: ?string, status: ?string, rate: ?string, customer: ?string, auto_renew: ?string}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'status' => $this->lifecycle?->value,
            'rate' => $this->rateId,
            'customer' => $this->customerId,
            'auto_renew' => $this->autoRenew === null ? null : ($this->autoRenew ? '1' : '0'),
        ];
    }

    private static function uuid(string $value): ?string
    {
        return Str::isUuid($value) ? $value : null;
    }
}
