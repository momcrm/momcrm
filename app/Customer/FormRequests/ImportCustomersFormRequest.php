<?php

declare(strict_types=1);

namespace App\Customer\FormRequests;

use App\Contact\Contact;
use App\Customer\Actions\ImportCustomersFromCsv;
use App\Customer\Customer;
use App\Customer\Import\CustomerImportFields;
use App\Customer\Import\CustomerImportNeedsColumns;
use App\Onboarding\Actions\CompleteOnboarding;
use App\User\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Uploads a CSV of companies and their contacts. When a column can't be
 * placed from its heading, nothing is saved and the page is sent what it
 * needs to ask (flashed as `customerColumns`); the file comes back with
 * `columns`, the field each column fills.
 */
final class ImportCustomersFormRequest extends FormRequest
{
    public const int MAX_KILOBYTES = 1024;

    public function authorize(): Response
    {
        return Gate::authorize('import', Customer::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:'.self::MAX_KILOBYTES],
            'columns' => ['nullable', 'array', 'max:'.CustomerImportFields::MAX_COLUMNS],
            'columns.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('Choose a CSV file to import.'),
            'file.mimes' => __('Export your spreadsheet as CSV, then choose that file.'),
            'file.max' => __('That file is over 1 MB. Split it and import each part.'),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(string $redirectRoute, bool $completesOnboarding = false): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');
        $columns = $this->input('columns');

        try {
            $result = ImportCustomersFromCsv::fromFile(
                path: (string) $file->getRealPath(),
                fileName: $file->getClientOriginalName(),
                teamId: (string) $this->user()?->current_team_id,
                userId: (string) $this->user()?->id,
                columns: is_array($columns) ? array_values(array_map(fn (mixed $field): ?string => is_string($field) ? $field : null, $columns)) : null,
                canAddContacts: Gate::allows('create', Contact::class),
            );
        } catch (CustomerImportNeedsColumns $exception) {
            Inertia::flash('customerColumns', $exception->toArray());

            return back();
        }

        if ($completesOnboarding) {
            CompleteOnboarding::fromUser(User::fromEloquentModel($this->user()));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => self::summary($result)]);

        return to_route($redirectRoute);
    }

    /**
     * What the import did, in a sentence or two.
     *
     * @param  array{customers: int, contacts: int, matched: int, matched_contacts: int}  $result
     */
    private static function summary(array $result): string
    {
        $parts = [];

        if ($result['customers'] > 0) {
            $parts[] = trans_choice('{1} Imported 1 company.|[2,*] Imported :count companies.', $result['customers']);

            if ($result['contacts'] > 0) {
                $parts[] = trans_choice('{1} 1 contact came with them.|[2,*] :count contacts came with them.', $result['contacts']);
            }
        }

        if ($result['matched'] > 0) {
            $parts[] = $result['matched_contacts'] > 0
                ? trans_choice('{1} Added 1 contact|[2,*] Added :count contacts', $result['matched_contacts']).' '.trans_choice('{1} to a company you already had.|[2,*] to :count companies you already had.', $result['matched'])
                : trans_choice('{1} 1 company was already here, so it was left as it is.|[2,*] :count companies were already here, so they were left as they are.', $result['matched']);
        }

        return implode(' ', $parts);
    }
}
