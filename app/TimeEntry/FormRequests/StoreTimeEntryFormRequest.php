<?php

declare(strict_types=1);

namespace App\TimeEntry\FormRequests;

use App\Charge\Actions\CreateCharge;
use App\Charge\Charge;
use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Product\Actions\FindProduct;
use App\Product\Product;
use App\Shared\Table;
use App\Ticket\Actions\FindTicket;
use App\Ticket\Exceptions\CouldNotFindTicket;
use App\Ticket\Ticket;
use App\TimeEntry\Actions\CreateTimeEntry;
use App\TimeEntry\Properties\Billable;
use App\TimeEntry\Properties\Minutes;
use App\TimeEntry\Properties\Note;
use App\TimeEntry\Properties\WorkedOn;
use App\TimeEntry\TimeEntry;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Logs time spent on a ticket. Billable time is charged to the ticket's
 * company at an hourly price, typed or taken from one of the team's products,
 * and waits for their next invoice.
 */
final class StoreTimeEntryFormRequest extends FormRequest
{
    public const string PRODUCT = 'product_id';

    public const string HOURLY_PRICE = 'hourly_price';

    public const string HOURLY_PRICE_IN_CENTS = 'hourly_price_in_cents';

    public Ticket $ticket;

    public function __construct()
    {
        parent::__construct();

        $this->ticket = Ticket::new();
    }

    /**
     * @throws CouldNotFindTicket
     */
    public function authorize(): Response
    {
        $this->ticket = FindTicket::byIdForTeam((string) $this->route('ticket'), $this->user()?->current_team_id);

        if ($this->ticket->isNull()) {
            throw CouldNotFindTicket::notFound();
        }

        return Gate::authorize('update', $this->ticket);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Minutes::getNameForValidation() => Minutes::getValidationRulesForCreate($this),
            WorkedOn::getNameForValidation() => WorkedOn::getValidationRulesForCreate($this),
            Note::getNameForValidation() => Note::getValidationRulesForCreate($this),
            Billable::getNameForValidation() => Billable::getValidationRulesForCreate($this),
            self::PRODUCT => ['nullable', 'uuid', Rule::exists(Table::Products->value, 'id')->where('team_id', $this->teamId())],
            self::HOURLY_PRICE_IN_CENTS => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    /**
     * Billable time needs a company to bill, the right to charge companies,
     * and a price.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->boolean(Billable::getNameForValidation())) {
                return;
            }

            if ($this->customer()->isNull()) {
                $validator->errors()->add(Billable::getNameForValidation(), __('Choose the ticket\'s company before billing time to it.'));
            } elseif (! Gate::allows('create', Charge::class)) {
                $validator->errors()->add(Billable::getNameForValidation(), __('You can\'t charge companies, so log this time as not billable.'));
            } elseif ($this->hourlyPriceInCents() === null) {
                $validator->errors()->add(self::HOURLY_PRICE, __('Give an hourly price, or choose a product priced in :currency.', ['currency' => $this->customer()->getCurrency()->toEnum()->value]));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Minutes::getNameForValidation().'.required' => __('Say how long it took.'),
            Minutes::getNameForValidation().'.min' => __('Say how long it took.'),
            Minutes::getNameForValidation().'.max' => __('Log at most a day at a time.'),
            self::HOURLY_PRICE_IN_CENTS.'.integer' => __('Give an hourly price.'),
            self::HOURLY_PRICE_IN_CENTS.'.min' => __('A price can\'t be negative.'),
            self::PRODUCT.'.exists' => __('Choose one of your products.'),
        ];
    }

    public function process(): RedirectResponse
    {
        $this->save();

        $minutes = $this->integer(Minutes::getNameForValidation());

        Inertia::flash('toast', ['type' => 'success', 'message' => $this->boolean(Billable::getNameForValidation())
            ? __(':time logged. It goes on :company\'s next invoice.', ['time' => Minutes::format($minutes), 'company' => $this->customer()->getName()->toString()])
            : __(':time logged.', ['time' => Minutes::format($minutes)])]);

        return back();
    }

    /**
     * Saves it without answering the browser, which is all an AI app needs.
     */
    public function save(): TimeEntry
    {
        $minutes = $this->integer(Minutes::getNameForValidation());
        $billable = $this->boolean(Billable::getNameForValidation());

        return DB::transaction(function () use ($minutes, $billable): TimeEntry {
            $charge = $billable ? $this->charge($minutes) : Charge::new();

            return CreateTimeEntry::fromTimeEntry(
                TimeEntry::new()
                    ->setTeamId($this->teamId())
                    ->setTicketId($this->ticket->getId()->toString())
                    ->setUserId($this->user()?->getAuthIdentifier())
                    ->setWorkedOn($this->string(WorkedOn::getNameForValidation())->toString())
                    ->setMinutes($minutes)
                    ->setNote($this->filled(Note::getNameForValidation()) ? $this->string(Note::getNameForValidation())->trim()->toString() : null)
                    ->setBillable($billable)
                    ->setChargeId($charge->getId()->toNullableString()),
            );
        });
    }

    protected function prepareForValidation(): void
    {
        $price = $this->input(self::HOURLY_PRICE);

        $this->merge([
            WorkedOn::getNameForValidation() => $this->input(WorkedOn::getNameForValidation()) ?: now()->toDateString(),
            Billable::getNameForValidation() => $this->boolean(Billable::getNameForValidation()),
            self::HOURLY_PRICE_IN_CENTS => match (true) {
                is_numeric($price) => (int) round(((float) $price) * 100),
                $price === null || $price === '' => null,
                default => $price,
            },
        ]);
    }

    /**
     * The charge that bills the time: one line for the whole time, priced
     * at the hourly price for the minutes worked.
     */
    private function charge(int $minutes): Charge
    {
        $customer = $this->customer();
        $product = $this->product();
        $note = $this->string(Note::getNameForValidation())->trim()->toString();
        $description = __(':item: :time on #:number', [
            'item' => $product->isNull() ? __('Time') : $product->getName()->toString(),
            'time' => Minutes::format($minutes),
            'number' => $this->ticket->getNumber()->toInteger(),
        ]);

        return CreateCharge::fromCharge(
            Charge::new()
                ->setTeamId($this->teamId())
                ->setCustomerId($customer->getId()->toString())
                ->setProductId($product->getId()->toNullableString())
                ->setDescription(Str::limit($note === '' ? $description : "{$description}, {$note}", 255))
                ->setQuantity(1)
                ->setUnitPriceInCents((int) round((int) $this->hourlyPriceInCents() * $minutes / 60))
                ->setCurrency($customer->getCurrency()->toEnum()->value)
                ->setChargedOn($this->string(WorkedOn::getNameForValidation())->toString()),
        );
    }

    /**
     * The price typed, or else the product's price in the company's currency.
     */
    private function hourlyPriceInCents(): ?int
    {
        $typed = $this->input(self::HOURLY_PRICE_IN_CENTS);

        if (is_int($typed)) {
            return $typed;
        }

        $product = $this->product();

        return $product->isNull() ? null : $product->priceIn($this->customer()->getCurrency()->toEnum())?->priceInCents;
    }

    private function customer(): Customer
    {
        return FindCustomer::byIdForTeam($this->ticket->getCustomerId()->toNullableString(), $this->teamId());
    }

    private function product(): Product
    {
        $id = $this->input(self::PRODUCT);

        return FindProduct::byIdForTeam(is_string($id) && $id !== '' ? $id : null, $this->teamId());
    }

    private function teamId(): string
    {
        return (string) $this->user()?->current_team_id;
    }
}
