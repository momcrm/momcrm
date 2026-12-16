<?php

declare(strict_types=1);

namespace App\Customer\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Contact\Actions\CreateContact;
use App\Contact\Contact;
use App\Contact\ContactEloquentModel;
use App\Contact\Properties\CustomerId as ContactCustomerId;
use App\Contact\Properties\Email as ContactEmail;
use App\Contact\Properties\FirstName as ContactFirstName;
use App\Contact\Properties\IsPrimary as ContactIsPrimary;
use App\Contact\Properties\LastName as ContactLastName;
use App\Customer\Customer;
use App\Customer\CustomerStatusEnum;
use App\Customer\Import\CustomerImportFields;
use App\Customer\Import\CustomerImportNeedsColumns;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Location\Actions\CreateLocation;
use App\Location\Location;
use App\Shared\CurrencyEnum;
use App\Shared\Types;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Imports companies, and optionally one contact per row, from a spreadsheet
 * exported as CSV. Columns are matched by their heading. When a column can't
 * be placed, or there is no column for the company name, nothing is saved:
 * CustomerImportNeedsColumns says what to ask, and the file comes back with
 * the columns the person chose.
 *
 * Rows with the same company name become one company with several contacts.
 * A company the team already has, by name, isn't changed or duplicated: its
 * new contacts are added to it.
 *
 * The import is all or nothing: any invalid row is reported and nothing is saved.
 *
 * @phpstan-type Person array{first_name: string, last_name: ?string, email: ?string, mobile_phone: ?string, work_phone: ?string, position: ?string, receives_invoices: bool, custom_fields: array<string, mixed>}
 * @phpstan-type Group array{name: string, fields: array<string, string>, custom_fields: array<string, mixed>, contacts: list<Person>}
 * @phpstan-type Result array{customers: int, contacts: int, matched: int, matched_contacts: int}
 */
final readonly class ImportCustomersFromCsv
{
    public const int MAX_ROWS = 1000;

    /** The company's own fields, as kept by the first row of a company that gives them. */
    private const array COMPANY_FIELDS = ['email', 'phone', 'website', 'tax_id', 'tax_id_label', 'status', 'currency', 'days_to_pay', 'notes'];

    /** The fields of a company's address, which becomes its main location. */
    private const array ADDRESS_FIELDS = ['street_one', 'street_two', 'suburb', 'state', 'postcode', 'country'];

    /**
     * What a tax ID heading says the tax ID is called, when it says.
     *
     * @var array<string, string>
     */
    public const array TAX_ID_LABELS = [
        'abn' => 'ABN',
        'vat' => 'VAT',
        'vat number' => 'VAT',
        'vat no' => 'VAT',
        'gst number' => 'GST No.',
        'gst no' => 'GST No.',
        'nzbn' => 'NZBN',
        'uen' => 'UEN',
        'tin' => 'TIN',
        'ein' => 'EIN',
    ];

    /**
     * @param  list<string|null>|null  $columns  the field each column fills, by position ('' or null to skip it), when the person chose them
     */
    public function __construct(
        private string $path,
        private string $fileName,
        private string $teamId,
        private string $userId,
        private ?array $columns = null,
        private bool $canAddContacts = true,
    ) {}

    /**
     * @return Result
     *
     * @throws ValidationException
     * @throws CustomerImportNeedsColumns
     */
    public function __invoke(): array
    {
        $fields = CustomerImportFields::forTeam($this->teamId);
        [$headings, $rows] = $this->read();
        $columns = $this->columnsFor($headings, $rows, $fields);
        $grouped = $this->validateAndGroup($this->mapped($headings, $rows, $columns), $fields);

        if (! $this->canAddContacts && array_filter($grouped, fn (array $group): bool => $group['contacts'] !== []) !== []) {
            throw self::error(__("This file has contacts, and you aren't allowed to add contacts. Leave out the contact columns, or ask an admin."));
        }

        return DB::transaction(function () use ($grouped): array {
            $result = ['customers' => 0, 'contacts' => 0, 'matched' => 0, 'matched_contacts' => 0];

            foreach ($grouped as $group) {
                $existing = FindCustomer::byNameForTeam($group['name'], $this->teamId);

                if ($existing->getId()->isNull()) {
                    $result['contacts'] += $this->create($group);
                    $result['customers']++;
                } else {
                    $result['matched_contacts'] += $this->addContactsTo($existing, $group['contacts']);
                    $result['matched']++;
                }
            }

            RecordActivity::for(type: ActivityTypeEnum::CustomersImported, userId: $this->userId, teamId: $this->teamId, details: $result);

            return $result;
        });
    }

    /**
     * @param  list<string|null>|null  $columns
     * @return Result
     *
     * @throws ValidationException
     * @throws CustomerImportNeedsColumns
     */
    public static function fromFile(string $path, string $fileName, string $teamId, string $userId, ?array $columns = null, bool $canAddContacts = true): array
    {
        return new self($path, $fileName, $teamId, $userId, $columns, $canAddContacts)->handle();
    }

    /**
     * @return Result
     *
     * @throws ValidationException
     * @throws CustomerImportNeedsColumns
     */
    public function handle(): array
    {
        return $this->__invoke();
    }

    /**
     * @return Result
     *
     * @throws ValidationException
     * @throws CustomerImportNeedsColumns
     */
    public function execute(): array
    {
        return $this->__invoke();
    }

    /**
     * Creates a company the team doesn't have yet, with its address as its
     * main location and its contacts, the first of them its primary contact.
     *
     * @param  Group  $group
     */
    private function create(array $group): int
    {
        $fields = $group['fields'];

        $customer = CreateCustomer::fromCustomer(Customer::new()
            ->setTeamId($this->teamId)
            ->setName($group['name'])
            ->setTaxId($fields['tax_id'] ?? null)
            ->setTaxIdLabel(isset($fields['tax_id']) ? ($fields['tax_id_label'] ?? null) : null)
            ->setEmail($fields['email'] ?? null)
            ->setPhone($fields['phone'] ?? null)
            ->setWebsite($fields['website'] ?? null)
            ->setStatus($fields['status'] ?? CustomerStatusEnum::Active->value)
            ->setCurrency($fields['currency'] ?? CurrencyEnum::default()->value)
            ->setDaysToPay(isset($fields['days_to_pay']) ? (int) $fields['days_to_pay'] : null)
            ->setNotes($fields['notes'] ?? null)
            ->setCustomFields(CustomFieldValueRules::merge($this->teamId, CustomFieldTargetEnum::Customer, new CustomFieldValues(null), $group['custom_fields']))
            ->setIsSample(false));

        $address = array_intersect_key($fields, array_flip(self::ADDRESS_FIELDS));

        if ($address !== []) {
            CreateLocation::fromLocation(Location::new()
                ->setTeamId($this->teamId)
                ->setCustomerId($customer->getId()->toString())
                ->setName(__('Main office'))
                ->setStreetOne($address['street_one'] ?? null)
                ->setStreetTwo($address['street_two'] ?? null)
                ->setSuburb($address['suburb'] ?? null)
                ->setState($address['state'] ?? null)
                ->setPostcode($address['postcode'] ?? null)
                ->setCountry($address['country'] ?? null)
                ->setIsPrimary(true));
        }

        foreach ($group['contacts'] as $index => $person) {
            $this->createContact($customer->getId()->toString(), $person, isPrimary: $index === 0);
        }

        return count($group['contacts']);
    }

    /**
     * Adds contacts to a company the team already has, leaving the company
     * itself as it is. A contact it already has, by email or, without one,
     * by name, is skipped. The first one added becomes its primary contact
     * only if it has none.
     *
     * @param  list<Person>  $people
     */
    private function addContactsTo(Customer $customer, array $people): int
    {
        $customerId = $customer->getId()->toString();
        $existing = ContactEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->where(ContactCustomerId::getDatabaseTableColumnName(), $customerId)
            ->get([ContactFirstName::getDatabaseTableColumnName(), ContactLastName::getDatabaseTableColumnName(), ContactEmail::getDatabaseTableColumnName(), ContactIsPrimary::getDatabaseTableColumnName()]);

        $known = [];
        $hasPrimary = false;

        foreach ($existing as $contact) {
            $known[] = self::contactKey(
                Types::string($contact->getAttribute(ContactFirstName::getDatabaseTableColumnName())),
                Types::nullableString($contact->getAttribute(ContactLastName::getDatabaseTableColumnName())),
                Types::nullableString($contact->getAttribute(ContactEmail::getDatabaseTableColumnName())),
            );
            $hasPrimary = $hasPrimary || (bool) $contact->getAttribute(ContactIsPrimary::getDatabaseTableColumnName());
        }

        $added = 0;

        foreach ($people as $person) {
            $key = self::contactKey($person['first_name'], $person['last_name'], $person['email']);

            if (in_array($key, $known, true)) {
                continue;
            }

            $this->createContact($customerId, $person, isPrimary: ! $hasPrimary);
            $known[] = $key;
            $hasPrimary = true;
            $added++;
        }

        return $added;
    }

    /**
     * @param  Person  $person
     */
    private function createContact(string $customerId, array $person, bool $isPrimary): void
    {
        CreateContact::fromContact(Contact::new()
            ->setTeamId($this->teamId)
            ->setCustomerId($customerId)
            ->setFirstName($person['first_name'])
            ->setLastName($person['last_name'])
            ->setEmail($person['email'])
            ->setMobilePhone($person['mobile_phone'])
            ->setWorkPhone($person['work_phone'])
            ->setPosition($person['position'])
            ->setReceivesInvoices($person['receives_invoices'])
            ->setCustomFields(CustomFieldValueRules::merge($this->teamId, CustomFieldTargetEnum::Contact, new CustomFieldValues(null), $person['custom_fields']))
            ->setIsPrimary($isPrimary));
    }

    /**
     * How a contact is told apart from the company's others: by email, or by
     * name when it has none.
     */
    private static function contactKey(string $firstName, ?string $lastName, ?string $email): string
    {
        $email = mb_strtolower(trim($email ?? ''));

        return $email !== '' ? 'email:'.$email : 'name:'.mb_strtolower(trim($firstName.' '.($lastName ?? '')));
    }

    /**
     * The headings, and the data rows with their line number in the file.
     *
     * @return array{0: list<string>, 1: list<array{line: int, values: list<string>}>}
     *
     * @throws ValidationException
     */
    private function read(): array
    {
        $handle = fopen($this->path, 'r');

        if ($handle === false) {
            throw self::error(__("We couldn't read that file. Export it from your spreadsheet as CSV and try again."));
        }

        try {
            $header = fgetcsv($handle, escape: '');

            if ($header === false || $header === [null]) {
                throw self::error(__('That file is empty.'));
            }

            if (count($header) > CustomerImportFields::MAX_COLUMNS) {
                throw self::error(__('That file has more than :max columns. Remove the ones you don’t need and try again.', ['max' => CustomerImportFields::MAX_COLUMNS]));
            }

            $headings = array_map(fn (?string $heading): string => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $heading)), $header);
            $rows = [];
            $line = 1;

            while (($values = fgetcsv($handle, escape: '')) !== false) {
                $line++;

                if ($values === [null] || trim(implode('', array_map(strval(...), $values))) === '') {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw self::error(__('You can import up to :max rows at a time. Split the file and import each part.', ['max' => self::MAX_ROWS]));
                }

                $rows[] = ['line' => $line, 'values' => array_map(fn (?string $value): string => trim((string) $value), $values)];
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            throw self::error(__('That file has a heading row but no companies under it.'));
        }

        return [$headings, $rows];
    }

    /**
     * The field each column fills: the person's choice when they made one,
     * otherwise matched from the headings. Asks when there is no column for
     * the company name, or a column with something in it matches nothing.
     *
     * @param  list<string>  $headings
     * @param  list<array{line: int, values: list<string>}>  $rows
     * @return list<string>
     *
     * @throws ValidationException
     * @throws CustomerImportNeedsColumns
     */
    private function columnsFor(array $headings, array $rows, CustomerImportFields $fields): array
    {
        if ($this->columns !== null) {
            return $this->chosenColumns($headings, $fields);
        }

        $guess = $fields->guess($headings);
        $unplaced = array_filter(array_keys($headings), fn (int $index): bool => $guess[$index] === '' && self::columnHasValues($index, $headings, $rows));

        // A plain Email column beside contacts' names, with no contact email,
        // is most likely the contact's: ask, with that picked.
        $emailIndex = array_search('email', $guess, true);
        $isContactsEmail = $emailIndex !== false
            && ! in_array('contact_email', $guess, true)
            && array_intersect(['contact_name', 'contact_first_name'], $guess) !== [];

        if ($isContactsEmail) {
            $guess[$emailIndex] = 'contact_email';
        }

        if (! in_array('name', $guess, true) || $unplaced !== [] || $isContactsEmail) {
            throw new CustomerImportNeedsColumns(
                fileName: $this->fileName,
                headings: $headings,
                rows: array_map(
                    fn (array $row): array => array_map(fn (int $index): string => $row['values'][$index] ?? '', array_keys($headings)),
                    array_slice($rows, 0, CustomerImportNeedsColumns::PREVIEW_ROWS),
                ),
                guess: $guess,
                fields: $fields->options(),
            );
        }

        return $guess;
    }

    /**
     * @param  list<string>  $headings
     * @return list<string>
     *
     * @throws ValidationException
     */
    private function chosenColumns(array $headings, CustomerImportFields $fields): array
    {
        $columns = array_map(fn (?string $field): string => (string) $field, $this->columns ?? []);

        if (count($columns) !== count($headings)) {
            throw ValidationException::withMessages(['columns' => __('Those columns are for a different file. Choose the file again.')]);
        }

        $chosen = array_values(array_filter($columns, fn (string $field): bool => $field !== ''));

        foreach ($chosen as $field) {
            if (! $fields->has($field)) {
                throw ValidationException::withMessages(['columns' => __('Choose what each column holds from the list.')]);
            }
        }

        if (count($chosen) !== count(array_unique($chosen))) {
            throw ValidationException::withMessages(['columns' => __('Each field can come from one column only.')]);
        }

        if (! in_array('name', $chosen, true)) {
            throw ValidationException::withMessages(['columns' => __('Choose the column that holds the company name.')]);
        }

        return $columns;
    }

    /**
     * @param  list<string>  $headings
     * @param  list<array{line: int, values: list<string>}>  $rows
     */
    private static function columnHasValues(int $index, array $headings, array $rows): bool
    {
        if ($headings[$index] !== '') {
            return true;
        }

        foreach ($rows as $row) {
            if (($row['values'][$index] ?? '') !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Each row keyed by the field its columns fill, without empty values. A
     * column headed ABN or VAT says what its tax IDs are called.
     *
     * @param  list<string>  $headings
     * @param  list<array{line: int, values: list<string>}>  $rows
     * @param  list<string>  $columns
     * @return list<array{line: int, values: array<string, string>}>
     */
    private function mapped(array $headings, array $rows, array $columns): array
    {
        $taxIdColumn = array_search('tax_id', $columns, true);
        $labelFromHeading = $taxIdColumn === false ? null : (self::TAX_ID_LABELS[CustomerImportFields::normalise($headings[$taxIdColumn])] ?? null);

        return array_map(function (array $row) use ($columns, $labelFromHeading): array {
            $values = [];

            foreach ($columns as $index => $field) {
                $value = $row['values'][$index] ?? '';

                if ($field !== '' && $value !== '') {
                    $values[$field] = $value;
                }
            }

            if ($labelFromHeading !== null && isset($values['tax_id']) && ! isset($values['tax_id_label'])) {
                $values['tax_id_label'] = $labelFromHeading;
            }

            return ['line' => $row['line'], 'values' => $values];
        }, $rows);
    }

    /**
     * Checks every row and groups them by company name. The company's fields
     * come from the first of its rows that gives each one.
     *
     * @param  list<array{line: int, values: array<string, string>}>  $rows
     * @return array<string, Group>
     *
     * @throws ValidationException
     */
    private function validateAndGroup(array $rows, CustomerImportFields $fields): array
    {
        $errors = [];
        $grouped = [];

        foreach ($rows as $row) {
            $line = $row['line'];

            try {
                $values = $this->cleaned($row['values'], $line);
                $customFields = $this->customValues($values, $fields, CustomerImportFields::COMPANY_FIELD, $line);
                $contact = $this->contactFrom($values, $fields, $line);
            } catch (ValidationException $exception) {
                $errors[] = $exception->validator->errors()->first();

                continue;
            }

            $key = mb_strtolower($values['name']);
            $grouped[$key] ??= ['name' => $values['name'], 'fields' => [], 'custom_fields' => [], 'contacts' => []];
            $grouped[$key]['fields'] += array_intersect_key($values, array_flip([...self::COMPANY_FIELDS, ...self::ADDRESS_FIELDS]));
            $grouped[$key]['custom_fields'] += $customFields;

            if ($contact !== null) {
                $grouped[$key]['contacts'][] = $contact;
            }
        }

        if ($errors !== []) {
            $shown = array_slice($errors, 0, 5);
            $more = count($errors) - count($shown);

            throw self::error(implode(' ', $shown).($more > 0 ? ' '.__('And :count more.', ['count' => $more]) : ''));
        }

        return $grouped;
    }

    /**
     * A row's built-in values checked, and put in the form they are kept in.
     *
     * @param  array<string, string>  $values
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    private function cleaned(array $values, int $line): array
    {
        // A website written without https://, such as acme.com, gets it.
        if (isset($values['website']) && ! preg_match('#^https?://#i', $values['website']) && preg_match('/^[^\s\/]+\.[^\s]+$/', $values['website'])) {
            $values['website'] = 'https://'.$values['website'];
        }

        if (isset($values['status'])) {
            $status = CustomerStatusEnum::tryFrom(mb_strtolower($values['status']));
            $values['status'] = ($status ?? throw self::rowError(__('Row :line: the status should be Active or Inactive.', ['line' => $line])))->value;
        }

        if (isset($values['currency'])) {
            $currency = CurrencyEnum::tryFrom(mb_strtoupper($values['currency']));
            $values['currency'] = ($currency ?? throw self::rowError(__('Row :line: :value isn’t a currency we use. Use a code such as :example.', ['line' => $line, 'value' => $values['currency'], 'example' => CurrencyEnum::default()->value])))->value;
        }

        if (isset($values['days_to_pay'])) {
            // "30", "Net 30" and "30 days" all mean 30.
            $values['days_to_pay'] = preg_match('/^\D*?(\d{1,3})\D*$/', $values['days_to_pay'], $digits) === 1 && (int) $digits[1] <= 365
                ? $digits[1]
                : throw self::rowError(__('Row :line: days to pay should be a number of days, up to 365.', ['line' => $line]));
        }

        $validator = Validator::make($values, [
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'tax_id_label' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'street_one' => ['nullable', 'string', 'max:255'],
            'street_two' => ['nullable', 'string', 'max:255'],
            'suburb' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:50'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_first_name' => ['nullable', 'string', 'max:255'],
            'contact_last_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_work_phone' => ['nullable', 'string', 'max:50'],
            'contact_position' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => __('Row :line has no company name.', ['line' => $line]),
            'email.email' => __("Row :line: :value isn't a valid email address.", ['line' => $line, 'value' => $values['email'] ?? '']),
            'contact_email.email' => __("Row :line: :value isn't a valid email address.", ['line' => $line, 'value' => $values['contact_email'] ?? '']),
            'website.url' => __('Row :line: the website should start with https://.', ['line' => $line]),
            '*.max' => __('Row :line has a value that is too long.', ['line' => $line]),
        ]);

        if ($validator->fails()) {
            throw self::rowError((string) $validator->errors()->first());
        }

        /** @var array<string, string> $values */
        return $values;
    }

    /**
     * The custom field values a row gives, for companies or contacts, in the
     * form they are kept in: an option's id for a select, true for a ticked
     * checkbox.
     *
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function customValues(array $values, CustomerImportFields $fields, string $prefix, int $line): array
    {
        $custom = [];

        foreach ($values as $key => $value) {
            if (! str_starts_with($key, $prefix)) {
                continue;
            }

            $field = $fields->customField($key);

            if ($field !== null) {
                $custom[$field->getId()->toString()] = self::customValue($field, $value, $line);
            }
        }

        return $custom;
    }

    /**
     * @throws ValidationException
     */
    private static function customValue(CustomField $field, string $value, int $line): mixed
    {
        $name = $field->getName()->toString();
        $invalid = fn (string $message): ValidationException => self::rowError(__('Row :line: :field :message', ['line' => $line, 'field' => $name, 'message' => $message]));
        $options = $field->getOptions()->toOptions();
        $option = function (string $label) use ($options, $invalid): string {
            foreach ($options as $option) {
                if (mb_strtolower($option['name']) === mb_strtolower(trim($label))) {
                    return $option['id'];
                }
            }

            throw $invalid(__('has no option :value.', ['value' => trim($label)]));
        };

        return match ($field->getType()->toEnum()) {
            CustomFieldTypeEnum::Text => mb_strlen($value) <= 1000 ? $value : throw $invalid(__('is longer than 1,000 characters.')),
            CustomFieldTypeEnum::Number => is_numeric(str_replace(',', '', $value)) ? str_replace(',', '', $value) : throw $invalid(__('should be a number.')),
            CustomFieldTypeEnum::Date => self::date($value) ?? throw $invalid(__('should be a date written as 2026-12-31.')),
            CustomFieldTypeEnum::Checkbox => self::yesOrNo($value) ?? throw $invalid(__('should be yes or no.')),
            CustomFieldTypeEnum::Select => $option($value),
            CustomFieldTypeEnum::MultiSelect => array_values(array_unique(array_map($option, array_filter(preg_split('/[,;]/', $value) ?: [], fn (string $part): bool => trim($part) !== '')))),
            CustomFieldTypeEnum::Relation => null,
        };
    }

    private static function date(string $value): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        return $date instanceof CarbonImmutable && $date->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * Yes, true, 1 or x as true; no, false, 0 or nothing as false; null for
     * anything else.
     */
    private static function yesOrNo(string $value): ?bool
    {
        return match (mb_strtolower(trim($value))) {
            'yes', 'y', 'true', '1', 'x', '✓' => true,
            'no', 'n', 'false', '0', '' => false,
            default => null,
        };
    }

    /**
     * The contact a row gives, if it names one.
     *
     * @param  array<string, string>  $values
     * @return Person|null
     *
     * @throws ValidationException
     */
    private function contactFrom(array $values, CustomerImportFields $fields, int $line): ?array
    {
        $first = $values['contact_first_name'] ?? '';
        $last = $values['contact_last_name'] ?? '';

        if ($first === '' && ($values['contact_name'] ?? '') !== '') {
            [$first, $last] = array_pad(explode(' ', $values['contact_name'], 2), 2, '');
        }

        if ($first === '') {
            return null;
        }

        $receivesInvoices = isset($values['contact_receives_invoices']) ? self::yesOrNo($values['contact_receives_invoices']) : false;

        if ($receivesInvoices === null) {
            throw self::rowError(__('Row :line: whether the contact gets invoices should be yes or no.', ['line' => $line]));
        }

        return [
            'first_name' => $first,
            'last_name' => $last !== '' ? $last : null,
            'email' => $values['contact_email'] ?? null,
            'mobile_phone' => $values['contact_phone'] ?? null,
            'work_phone' => $values['contact_work_phone'] ?? null,
            'position' => $values['contact_position'] ?? null,
            'receives_invoices' => $receivesInvoices,
            'custom_fields' => $this->customValues($values, $fields, CustomerImportFields::CONTACT_FIELD, $line),
        ];
    }

    private static function rowError(string $message): ValidationException
    {
        return ValidationException::withMessages(['row' => $message]);
    }

    private static function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['file' => $message]);
    }
}
