<?php

declare(strict_types=1);

namespace App\Customer\Import;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;

/**
 * What a column of an imported CSV can fill: a company's own fields, its
 * address, a contact's fields, and the team's custom fields for companies
 * and contacts. Columns are matched to them by heading, and the person picks
 * the rest when a heading isn't one we know.
 *
 * A custom field is keyed "company_field:{id}" or "contact_field:{id}". Fields
 * that link to other records are left out: a spreadsheet can't name them.
 */
final readonly class CustomerImportFields
{
    public const string COMPANY_FIELD = 'company_field:';

    public const string CONTACT_FIELD = 'contact_field:';

    /** The most columns a file may have. */
    public const int MAX_COLUMNS = 100;

    /**
     * Each built-in field, its label, the group it is listed under, and the
     * headings that match it, compared after lowercasing and making anything
     * that is not a letter or digit a single space.
     *
     * @var array<string, array{label: string, group: string, headings: list<string>}>
     */
    public const array BUILT_IN = [
        'name' => ['label' => 'Company name', 'group' => 'Company', 'headings' => ['name', 'customer', 'customer name', 'company', 'company name', 'business', 'business name', 'organisation', 'organization', 'client', 'client name', 'account', 'account name']],
        'email' => ['label' => 'Email', 'group' => 'Company', 'headings' => ['email', 'e mail', 'customer email', 'company email', 'email address']],
        'phone' => ['label' => 'Phone', 'group' => 'Company', 'headings' => ['phone', 'customer phone', 'company phone', 'telephone', 'phone number', 'main phone']],
        'website' => ['label' => 'Website', 'group' => 'Company', 'headings' => ['website', 'web', 'url', 'web site', 'domain']],
        'tax_id' => ['label' => 'Tax ID', 'group' => 'Company', 'headings' => ['tax id', 'tax number', 'tax no', 'abn', 'vat', 'vat number', 'vat no', 'gst number', 'gst no', 'nzbn', 'uen', 'tin', 'ein', 'business number']],
        'tax_id_label' => ['label' => 'Tax ID label', 'group' => 'Company', 'headings' => ['tax id label', 'tax id type']],
        'status' => ['label' => 'Status (Active or Inactive)', 'group' => 'Company', 'headings' => ['status', 'company status', 'customer status']],
        'currency' => ['label' => 'Currency', 'group' => 'Company', 'headings' => ['currency', 'currency code']],
        'days_to_pay' => ['label' => 'Days to pay', 'group' => 'Company', 'headings' => ['days to pay', 'payment terms', 'terms', 'payment days']],
        'notes' => ['label' => 'Notes', 'group' => 'Company', 'headings' => ['notes', 'note', 'comments', 'comment']],
        'street_one' => ['label' => 'Street', 'group' => 'Address', 'headings' => ['address', 'street', 'street address', 'address 1', 'address line 1', 'street 1', 'address1']],
        'street_two' => ['label' => 'Street, second line', 'group' => 'Address', 'headings' => ['address 2', 'address line 2', 'street 2', 'address2']],
        'suburb' => ['label' => 'Suburb or city', 'group' => 'Address', 'headings' => ['suburb', 'city', 'town', 'locality']],
        'state' => ['label' => 'State', 'group' => 'Address', 'headings' => ['state', 'region', 'province', 'county']],
        'postcode' => ['label' => 'Postcode', 'group' => 'Address', 'headings' => ['postcode', 'post code', 'postal code', 'zip', 'zip code', 'zipcode']],
        'country' => ['label' => 'Country', 'group' => 'Address', 'headings' => ['country']],
        'contact_name' => ['label' => 'Contact name', 'group' => 'Contact', 'headings' => ['contact', 'contact name', 'contact person']],
        'contact_first_name' => ['label' => 'Contact first name', 'group' => 'Contact', 'headings' => ['first name', 'contact first name', 'firstname', 'given name']],
        'contact_last_name' => ['label' => 'Contact last name', 'group' => 'Contact', 'headings' => ['last name', 'contact last name', 'lastname', 'surname', 'family name']],
        'contact_email' => ['label' => 'Contact email', 'group' => 'Contact', 'headings' => ['contact email', 'contact email address']],
        'contact_phone' => ['label' => 'Contact mobile', 'group' => 'Contact', 'headings' => ['contact phone', 'mobile', 'contact mobile', 'mobile phone', 'cell', 'cell phone']],
        'contact_work_phone' => ['label' => 'Contact work phone', 'group' => 'Contact', 'headings' => ['work phone', 'contact work phone', 'direct phone', 'office phone', 'direct line']],
        'contact_position' => ['label' => 'Contact position', 'group' => 'Contact', 'headings' => ['position', 'job title', 'title', 'role', 'contact position', 'contact title', 'contact role']],
        'contact_receives_invoices' => ['label' => 'Contact gets invoices (yes or no)', 'group' => 'Contact', 'headings' => ['gets invoices', 'receives invoices', 'billing contact', 'invoice contact', 'accounts contact']],
    ];

    /**
     * @param  array<string, CustomField>  $companyFields  keyed by field id
     * @param  array<string, CustomField>  $contactFields  keyed by field id
     */
    public function __construct(
        private array $companyFields,
        private array $contactFields,
    ) {}

    public static function forTeam(string $teamId): self
    {
        return new self(
            self::importable(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Customer)),
            self::importable(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact)),
        );
    }

    /**
     * Every field a column can fill, in the order a picker lists them.
     *
     * @return list<array{key: string, label: string, group: string}>
     */
    public function options(): array
    {
        $options = [];

        foreach (self::BUILT_IN as $key => $field) {
            $options[] = ['key' => $key, 'label' => $field['label'], 'group' => $field['group']];
        }

        foreach ($this->companyFields as $id => $field) {
            $options[] = ['key' => self::COMPANY_FIELD.$id, 'label' => $field->getName()->toString(), 'group' => 'Company'];
        }

        foreach ($this->contactFields as $id => $field) {
            $options[] = ['key' => self::CONTACT_FIELD.$id, 'label' => __('Contact :field', ['field' => $field->getName()->toString()]), 'group' => 'Contact'];
        }

        return $options;
    }

    public function has(string $key): bool
    {
        return isset(self::BUILT_IN[$key]) || $this->customField($key) !== null;
    }

    /**
     * The custom field a key names, if it is one of the team's.
     */
    public function customField(string $key): ?CustomField
    {
        if (str_starts_with($key, self::COMPANY_FIELD)) {
            return $this->companyFields[substr($key, strlen(self::COMPANY_FIELD))] ?? null;
        }

        if (str_starts_with($key, self::CONTACT_FIELD)) {
            return $this->contactFields[substr($key, strlen(self::CONTACT_FIELD))] ?? null;
        }

        return null;
    }

    /**
     * The field each heading matches, or '' for none. A field is matched once,
     * by the first heading for it. A custom field matches its own name; a
     * contact's custom field also matches "Contact" and its name.
     *
     * @param  list<string>  $headings
     * @return list<string>
     */
    public function guess(array $headings): array
    {
        $taken = [];
        $guess = [];

        foreach ($headings as $heading) {
            $normalised = self::normalise($heading);
            $match = '';

            foreach ($this->candidates() as $key => $names) {
                if (! isset($taken[$key]) && $normalised !== '' && in_array($normalised, $names, true)) {
                    $match = $key;
                    $taken[$key] = true;

                    break;
                }
            }

            $guess[] = $match;
        }

        return $guess;
    }

    /**
     * A heading lowercased, with anything but letters and digits made a
     * single space.
     */
    public static function normalise(?string $heading): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower(preg_replace('/^\xEF\xBB\xBF/', '', (string) $heading) ?? '')));
    }

    /**
     * The headings that match each field: the built-in ones first, so a
     * custom field named Email doesn't take the company's email column.
     *
     * @return array<string, list<string>>
     */
    private function candidates(): array
    {
        $candidates = array_map(fn (array $field): array => $field['headings'], self::BUILT_IN);

        foreach ($this->companyFields as $id => $field) {
            $candidates[self::COMPANY_FIELD.$id] = [self::normalise($field->getName()->toString())];
        }

        foreach ($this->contactFields as $id => $field) {
            $name = self::normalise($field->getName()->toString());
            $candidates[self::CONTACT_FIELD.$id] = ['contact '.$name, $name];
        }

        return $candidates;
    }

    /**
     * @param  iterable<CustomField>  $fields
     * @return array<string, CustomField>
     */
    private static function importable(iterable $fields): array
    {
        $importable = [];

        foreach ($fields as $field) {
            if ($field->getType()->toEnum() !== CustomFieldTypeEnum::Relation) {
                $importable[$field->getId()->toString()] = $field;
            }
        }

        return $importable;
    }
}
