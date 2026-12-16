import { Upload } from 'lucide-react';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { SubmitButton } from '@/components/submit-button';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { CustomerColumnsRequest, CustomerImportField } from '@/types';
import type { RouteDefinition } from '@/wayfinder';

type ImportForm = {
    file: File | null;
    /** The field each column fills, by position; '' to skip it. */
    columns: string[] | null;
};

/**
 * The fields a column can fill, grouped as the picker lists them.
 */
function groupFields(fields: CustomerImportField[]) {
    const groups = new Map<string, CustomerImportField[]>();

    for (const field of fields) {
        groups.set(field.group, [...(groups.get(field.group) ?? []), field]);
    }

    return [...groups.entries()];
}

/**
 * Says which column of a CSV holds what, from its first rows, when the
 * import couldn't place every column from its heading.
 */
function ColumnsStep({
    request,
    columns,
    onChange,
}: {
    request: CustomerColumnsRequest;
    columns: string[];
    onChange: (columns: string[]) => void;
}) {
    const groups = groupFields(request.fields);
    const sample = (index: number) =>
        request.rows.map((row) => row[index] ?? '').find(Boolean) ?? '';
    const pick = (index: number, field: string) =>
        onChange(
            columns.map((current, position) => {
                if (position === index) {
                    return field;
                }

                // A field comes from one column: the other loses it.
                return field !== '' && current === field ? '' : current;
            }),
        );

    return (
        <div className="space-y-4">
            <p className="text-sm text-muted-foreground">
                Check what each column of <strong>{request.file}</strong> holds.
                Columns set to <em>Don’t import</em> are left out. One column
                must be the company name.
            </p>

            <div className="overflow-x-auto rounded-md border">
                <table className="w-full text-xs">
                    <thead className="bg-muted/50">
                        <tr>
                            {request.headings.map((heading, index) => (
                                <th
                                    key={index}
                                    className="px-2 py-1.5 text-left font-medium whitespace-nowrap"
                                >
                                    {heading || `Column ${index + 1}`}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {request.rows.map((row, rowIndex) => (
                            <tr key={rowIndex} className="border-t">
                                {request.headings.map((_, index) => (
                                    <td
                                        key={index}
                                        className="max-w-48 truncate px-2 py-1.5 whitespace-nowrap text-muted-foreground"
                                    >
                                        {row[index] ?? ''}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="divide-y rounded-md border">
                {request.headings.map((heading, index) => (
                    <div
                        key={index}
                        className="grid items-center gap-2 px-3 py-2 sm:grid-cols-[1fr_16rem]"
                    >
                        <label
                            htmlFor={`column-${index}`}
                            className="min-w-0 text-sm"
                        >
                            <span className="font-medium">
                                {heading || `Column ${index + 1}`}
                            </span>
                            {sample(index) && (
                                <span className="block truncate text-xs text-muted-foreground">
                                    e.g. {sample(index)}
                                </span>
                            )}
                        </label>
                        <NativeSelect
                            id={`column-${index}`}
                            value={columns[index] ?? ''}
                            onChange={(event) =>
                                pick(index, event.target.value)
                            }
                        >
                            <option value="">Don’t import</option>
                            {groups.map(([group, fields]) => (
                                <optgroup key={group} label={group}>
                                    {fields.map((field) => (
                                        <option
                                            key={field.key}
                                            value={field.key}
                                        >
                                            {field.label}
                                        </option>
                                    ))}
                                </optgroup>
                            ))}
                        </NativeSelect>
                    </div>
                ))}
            </div>
        </div>
    );
}

/**
 * Picks a CSV of companies and uploads it. Columns are matched by heading;
 * when one can't be, the server sends back the file's first rows and asks
 * which column holds what before anything is saved.
 */
export default function CsvUpload({
    action,
    maxRows,
    submitLabel = 'Import a CSV',
}: {
    action: RouteDefinition<'post'>;
    maxRows: number;
    submitLabel?: string;
}) {
    const form = useForm<ImportForm>({ file: null, columns: null });
    const [request, setRequest] = useState<CustomerColumnsRequest | null>(null);
    const errors = form.errors as Record<string, string | undefined>;
    const columnsError =
        errors.columns ??
        Object.entries(errors).find(([key]) => key.startsWith('columns.'))?.[1];
    const startOver = () => {
        setRequest(null);
        form.reset();
        form.clearErrors();
    };
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            forceFormData: true,
            preserveScroll: true,
            onFlash: (flash) => {
                const asked = flash.customerColumns as
                    | CustomerColumnsRequest
                    | undefined;

                if (asked) {
                    setRequest(asked);
                    form.setData('columns', asked.guess);
                }
            },
        });
    };

    return (
        <form onSubmit={submit} className="space-y-4">
            {request && form.data.columns ? (
                <ColumnsStep
                    request={request}
                    columns={form.data.columns}
                    onChange={(columns) => form.setData('columns', columns)}
                />
            ) : (
                <>
                    <div className="grid gap-2">
                        <Input
                            type="file"
                            name="file"
                            accept=".csv,text/csv"
                            aria-label="CSV file"
                            onChange={(event) =>
                                form.setData(
                                    'file',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            required
                        />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        We match the columns from their headings, and ask about
                        any we can’t place. A company has a name, and can have
                        an email, phone, website, tax ID, status, currency, days
                        to pay, notes, an address and your own fields. Each row
                        can add a contact, with their name, email, phones,
                        position and whether they get invoices. Up to{' '}
                        {maxRows.toLocaleString()} rows; rows with the same
                        company name become one company, and a company you
                        already have gets the new contacts.
                    </p>
                </>
            )}

            <InputError message={errors.file} />
            <InputError message={columnsError} />
            {form.progress && (
                <progress
                    value={form.progress.percentage}
                    max="100"
                    className="w-full"
                />
            )}

            <div className="flex flex-wrap items-center gap-2">
                <SubmitButton
                    icon={Upload}
                    processing={form.processing}
                    data-test="import-csv-button"
                >
                    {request ? 'Import' : submitLabel}
                </SubmitButton>
                {request && (
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={startOver}
                        disabled={form.processing}
                    >
                        Choose another file
                    </Button>
                )}
            </div>
        </form>
    );
}
